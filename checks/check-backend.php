<?php
declare(strict_types=1);

/**
 * 后端规范静态检查脚本（B01–B10）。
 *
 * 面向 webman 样板目录（backend-webman）编写：控制器白名单 + Validate::check、
 * 业务层 config('status.xxx') / config('<模块>.manipulate.xxx')、模型访问器、
 * sql_version/*.sql 的 DDL 规范。backend-thinkphp 不遵循同一套写法，不在本脚本目标范围内。
 *
 * 用法：
 *   php checks/check-backend.php <目录或文件>... [--changed]
 *   --changed 只扫 git 改动文件（git diff --name-only HEAD + git ls-files --others --exclude-standard）
 *   中的 .php 与 sql_version/*.sql；在非 git 目录运行会退出 2。
 *
 * 输出：每行 PASS|FAIL <规则ID> <文件>:<行号> <说明>，结尾 "N pass, M fail"；有 FAIL 退出 1。
 * 纯单文件 PHP，不依赖 composer。
 */

const SKIP_DIRS = ['.git', 'vendor', 'runtime', 'node_modules', '.claude'];

exit(main($argv));

function main(array $argv): int
{
    $args = array_slice($argv, 1);
    $changed = false;
    $paths = [];
    foreach ($args as $a) {
        if ($a === '--changed') {
            $changed = true;
            continue;
        }
        if ($a === '--help' || $a === '-h') {
            fwrite(STDOUT, "用法: php checks/check-backend.php <目录或文件>... [--changed]\n");
            return 0;
        }
        $paths[] = $a;
    }

    $entries = [];
    if ($changed) {
        $entries = collectChangedEntries($paths);
        if ($entries === null) {
            return 2;
        }
    } else {
        if (!$paths) {
            fwrite(STDERR, "用法: php checks/check-backend.php <目录或文件>... [--changed]\n");
            return 2;
        }
        foreach ($paths as $p) {
            $added = collectPathEntries($p);
            if ($added === null) {
                return 2;
            }
            $entries = array_merge($entries, $added);
        }
    }

    $unique = [];
    foreach ($entries as $e) {
        $unique[$e['abs']] = $e;
    }
    $entries = array_values($unique);
    usort($entries, fn($a, $b) => strcmp($a['display'], $b['display']));

    $checker = new BackendChecker($entries);
    return $checker->run();
}

function normalizeSlashes(string $path): string
{
    return str_replace('\\', '/', $path);
}

/**
 * 把绝对路径拆成 [项目根目录, 相对项目根的路径]。
 * 项目根目录 = app/ 或 sql_version/ 之前的目录。
 */
function splitProjectPath(string $absPath): array
{
    $norm = normalizeSlashes($absPath);
    foreach (['/app/', '/sql_version/'] as $marker) {
        $pos = strrpos($norm, $marker);
        if ($pos !== false) {
            return [substr($norm, 0, $pos), substr($norm, $pos + 1)];
        }
    }
    $dir = dirname($norm);
    return [$dir, basename($norm)];
}

function makeEntry(string $display, string $abs): array
{
    $abs = normalizeSlashes($abs);
    [$root, $rel] = splitProjectPath($abs);
    return ['display' => $display, 'abs' => $abs, 'root' => $root, 'rel' => $rel];
}

function scanDirFiles(string $dir): array
{
    $result = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            function (SplFileInfo $current): bool {
                if ($current->isDir()) {
                    return !in_array($current->getFilename(), SKIP_DIRS, true);
                }
                return true;
            }
        )
    );
    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $ext = strtolower($file->getExtension());
        if ($ext !== 'php' && $ext !== 'sql') {
            continue;
        }
        $result[] = normalizeSlashes($file->getPathname());
    }
    return $result;
}

function collectPathEntries(string $path): ?array
{
    $abs = realpath($path);
    if ($abs === false) {
        fwrite(STDERR, "路径不存在: {$path}\n");
        return null;
    }
    $abs = normalizeSlashes($abs);
    if (is_dir($abs)) {
        $displayBase = rtrim(normalizeSlashes($path), '/');
        $entries = [];
        foreach (scanDirFiles($abs) as $file) {
            $relFromArg = ltrim(substr($file, strlen($abs)), '/');
            $display = $displayBase . '/' . $relFromArg;
            $entries[] = makeEntry($display, $file);
        }
        return $entries;
    }
    if (is_file($abs)) {
        return [makeEntry(normalizeSlashes($path), $abs)];
    }
    fwrite(STDERR, "路径不存在: {$path}\n");
    return null;
}

function collectChangedEntries(array $paths): ?array
{
    $cwd = getcwd();
    $out = [];
    $code = 0;
    exec('git -C ' . escapeshellarg($cwd) . ' rev-parse --show-toplevel 2>&1', $out, $code);
    if ($code !== 0) {
        fwrite(STDERR, "--changed 只能在 git 仓库内使用\n");
        return null;
    }
    $gitRoot = normalizeSlashes(trim($out[count($out) - 1] ?? ''));
    if ($gitRoot === '') {
        fwrite(STDERR, "无法获取 git 仓库根目录\n");
        return null;
    }

    $diffOut = [];
    $diffCode = 0;
    exec('git -C ' . escapeshellarg($gitRoot) . ' -c core.quotepath=false diff --name-only HEAD 2>&1', $diffOut, $diffCode);
    if ($diffCode !== 0) {
        fwrite(STDERR, "git diff 失败: " . implode("\n", $diffOut) . "\n");
        return null;
    }
    $otherOut = [];
    $otherCode = 0;
    exec('git -C ' . escapeshellarg($gitRoot) . ' -c core.quotepath=false ls-files --others --exclude-standard 2>&1', $otherOut, $otherCode);
    if ($otherCode !== 0) {
        fwrite(STDERR, "git ls-files 失败\n");
        return null;
    }

    $changed = [];
    foreach (array_merge($diffOut, $otherOut) as $line) {
        $rel = trim(normalizeSlashes($line));
        if ($rel === '' || str_starts_with($rel, '.claude/')) {
            continue;
        }
        if (!preg_match('/\.php$/i', $rel) && !preg_match('#(^|/)sql_version/[^/]+\.sql$#i', $rel)) {
            continue;
        }
        $changed[$rel] = $gitRoot . '/' . $rel;
    }

    $filters = [];
    foreach ($paths as $p) {
        $r = realpath($p);
        if ($r !== false) {
            $filters[] = rtrim(normalizeSlashes($r), '/');
        }
    }

    $entries = [];
    foreach ($changed as $rel => $abs) {
        if (!is_file($abs)) {
            continue;
        }
        $absNorm = normalizeSlashes($abs);
        if ($filters) {
            $keep = false;
            foreach ($filters as $f) {
                if (strcasecmp($absNorm, $f) === 0 || stripos($absNorm, $f . '/') === 0) {
                    $keep = true;
                    break;
                }
            }
            if (!$keep) {
                continue;
            }
        }
        $entries[] = makeEntry($rel, $absNorm);
    }
    return $entries;
}

// ---------------------------------------------------------------------------
// Token 工具
// ---------------------------------------------------------------------------

function tokenize(string $code): array
{
    $raw = @token_get_all($code);
    $tokens = [];
    $line = 1;
    foreach ($raw as $t) {
        if (is_array($t)) {
            $tokens[] = ['id' => $t[0], 'text' => $t[1], 'line' => $t[2]];
            $line = $t[2] + substr_count($t[1], "\n");
        } else {
            $tokens[] = ['id' => $t, 'text' => $t, 'line' => $line];
        }
    }
    return $tokens;
}

function isTrivia(array $t): bool
{
    return in_array($t['id'], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
}

function nextSig(array $tokens, int $index, int $dir = 1): ?int
{
    $n = count($tokens);
    for ($j = $index + $dir; $j >= 0 && $j < $n; $j += $dir) {
        if (!isTrivia($tokens[$j])) {
            return $j;
        }
    }
    return null;
}

function isNameToken(array $t, string $name, bool $caseInsensitive = false): bool
{
    if (!in_array($t['id'], [T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED], true)) {
        return false;
    }
    $text = ltrim($t['text'], '\\');
    $parts = explode('\\', $text);
    $last = end($parts);
    return $caseInsensitive ? strcasecmp((string)$last, $name) === 0 : $last === $name;
}

function isIdentifierToken(array $t): bool
{
    if (isTrivia($t)) {
        return false;
    }
    return preg_match('/^[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*$/', $t['text']) === 1;
}

function stringLiteralValue(array $t): ?string
{
    if ($t['id'] !== T_CONSTANT_ENCAPSED_STRING) {
        return null;
    }
    $s = $t['text'];
    if (strlen($s) < 2) {
        return null;
    }
    $quote = $s[0];
    $inner = substr($s, 1, -1);
    if ($quote === "'") {
        return str_replace(["\\\\", "\\'"], ["\\", "'"], $inner);
    }
    return stripcslashes($inner);
}

function matchBracket(array $tokens, int $openIdx): ?int
{
    $open = $tokens[$openIdx]['id'];
    $closeMap = ['{' => '}', '(' => ')', '[' => ']'];
    if (!isset($closeMap[$open])) {
        return null;
    }
    $close = $closeMap[$open];
    $depth = 0;
    $n = count($tokens);
    for ($j = $openIdx; $j < $n; $j++) {
        $id = $tokens[$j]['id'];
        if ($id === $open) {
            $depth++;
        } elseif ($id === $close) {
            $depth--;
            if ($depth === 0) {
                return $j;
            }
        }
    }
    return null;
}

function sigTokens(array $tokens): array
{
    return array_values(array_filter($tokens, fn($t) => !isTrivia($t)));
}

function splitArgs(array $tokens, int $open, int $close): array
{
    $args = [];
    $cur = [];
    $depth = 0;
    $hasContent = false;
    for ($i = $open + 1; $i < $close; $i++) {
        $id = $tokens[$i]['id'];
        if ($id === '(' || $id === '[' || $id === '{') {
            $depth++;
        } elseif ($id === ')' || $id === ']' || $id === '}') {
            $depth--;
        }
        if ($id === ',' && $depth === 0) {
            $args[] = $cur;
            $cur = [];
            $hasContent = false;
            continue;
        }
        if (!isTrivia($tokens[$i])) {
            $hasContent = true;
        }
        $cur[] = $tokens[$i];
    }
    if ($hasContent) {
        $args[] = $cur;
    }
    return $args;
}

// ---------------------------------------------------------------------------
// 类 / 方法解析
// ---------------------------------------------------------------------------

function parseClasses(array $tokens): array
{
    $classes = [];
    $n = count($tokens);
    for ($i = 0; $i < $n; $i++) {
        if ($tokens[$i]['id'] !== T_CLASS) {
            continue;
        }
        $prev = nextSig($tokens, $i, -1);
        if ($prev !== null && in_array($tokens[$prev]['id'], [T_DOUBLE_COLON, T_NEW], true)) {
            continue;
        }
        $nameIdx = nextSig($tokens, $i, 1);
        if ($nameIdx === null || $tokens[$nameIdx]['id'] !== T_STRING) {
            continue;
        }
        $name = $tokens[$nameIdx]['text'];
        $line = $tokens[$i]['line'];
        $extends = null;
        $brace = null;
        for ($j = $nameIdx + 1; $j < $n; $j++) {
            $id = $tokens[$j]['id'];
            if ($id === '{') {
                $brace = $j;
                break;
            }
            if ($id === T_EXTENDS) {
                $e = nextSig($tokens, $j, 1);
                if ($e !== null) {
                    $extends = ltrim($tokens[$e]['text'], '\\');
                    $j = $e;
                }
            }
        }
        if ($brace === null) {
            continue;
        }
        $end = matchBracket($tokens, $brace);
        if ($end === null) {
            continue;
        }
        $classes[] = [
            'name' => $name,
            'line' => $line,
            'extends' => $extends,
            'bodyStart' => $brace,
            'bodyEnd' => $end,
            'methods' => parseMethods($tokens, $brace, $end),
        ];
        $i = $end;
    }
    return $classes;
}

function parseMethods(array $tokens, int $bodyStart, int $bodyEnd): array
{
    $methods = [];
    $i = $bodyStart + 1;
    $depth = 0;
    while ($i < $bodyEnd) {
        $id = $tokens[$i]['id'];
        if ($id === '{') {
            $depth++;
            $i++;
            continue;
        }
        if ($id === '}') {
            $depth--;
            $i++;
            continue;
        }
        if ($depth === 0 && $id === T_FUNCTION) {
            $visibility = 'public';
            $j = $i - 1;
            while ($j > $bodyStart) {
                $t = $tokens[$j];
                if (isTrivia($t)) {
                    $j--;
                    continue;
                }
                if (in_array($t['id'], [T_PUBLIC, T_PROTECTED, T_PRIVATE], true)) {
                    $visibility = strtolower($t['text']);
                    $j--;
                    continue;
                }
                if (in_array($t['id'], [T_STATIC, T_ABSTRACT, T_FINAL], true)) {
                    $j--;
                    continue;
                }
                break;
            }
            $nameIdx = nextSig($tokens, $i, 1);
            if ($nameIdx !== null && $tokens[$nameIdx]['text'] === '&') {
                $nameIdx = nextSig($tokens, $nameIdx, 1);
            }
            if ($nameIdx === null || !isIdentifierToken($tokens[$nameIdx])) {
                $i++;
                continue;
            }
            $name = $tokens[$nameIdx]['text'];
            $line = $tokens[$i]['line'];
            $pOpen = nextSig($tokens, $nameIdx, 1);
            if ($pOpen === null || $tokens[$pOpen]['id'] !== '(') {
                $i++;
                continue;
            }
            $pClose = matchBracket($tokens, $pOpen);
            if ($pClose === null) {
                break;
            }
            $k = nextSig($tokens, $pClose, 1);
            $bodyOpen = null;
            $bodyClose = null;
            $afterHeader = null;
            while ($k !== null && $k < $bodyEnd) {
                $kid = $tokens[$k]['id'];
                if ($kid === '{') {
                    $bodyOpen = $k;
                    $bodyClose = matchBracket($tokens, $k);
                    break;
                }
                if ($kid === ';') {
                    $afterHeader = $k;
                    break;
                }
                $k = nextSig($tokens, $k, 1);
            }
            $methods[] = [
                'name' => $name,
                'line' => $line,
                'visibility' => $visibility,
                'bodyStart' => $bodyOpen,
                'bodyEnd' => $bodyClose,
            ];
            if ($bodyClose !== null) {
                $i = $bodyClose + 1;
                continue;
            }
            $i = $afterHeader !== null ? $afterHeader + 1 : $i + 1;
            continue;
        }
        $i++;
    }
    return $methods;
}

function hasThisPropertyAssign(array $tokens, int $start, int $end, string $prop): bool
{
    for ($i = $start; $i <= $end; $i++) {
        if ($tokens[$i]['id'] !== T_VARIABLE || $tokens[$i]['text'] !== '$this') {
            continue;
        }
        $a = nextSig($tokens, $i, 1);
        if ($a === null || $tokens[$a]['id'] !== T_OBJECT_OPERATOR) {
            continue;
        }
        $b = nextSig($tokens, $a, 1);
        if ($b === null || $tokens[$b]['id'] !== T_STRING || $tokens[$b]['text'] !== $prop) {
            continue;
        }
        $c = nextSig($tokens, $b, 1);
        if ($c !== null && $tokens[$c]['id'] === '=') {
            return true;
        }
    }
    return false;
}

function methodBodyHasValidateCheck(array $tokens, int $start, int $end): bool
{
    for ($i = $start; $i <= $end; $i++) {
        if (!isNameToken($tokens[$i], 'Validate')) {
            continue;
        }
        $a = nextSig($tokens, $i, 1);
        if ($a === null || $tokens[$a]['id'] !== T_DOUBLE_COLON) {
            continue;
        }
        $b = nextSig($tokens, $a, 1);
        if ($b === null || $tokens[$b]['id'] !== T_STRING || $tokens[$b]['text'] !== 'check') {
            continue;
        }
        $c = nextSig($tokens, $b, 1);
        if ($c !== null && $tokens[$c]['id'] === '(') {
            return true;
        }
    }
    return false;
}

function classHasProperty(array $tokens, array $class, string $varName): bool
{
    $depth = 0;
    for ($i = $class['bodyStart'] + 1; $i < $class['bodyEnd']; $i++) {
        $id = $tokens[$i]['id'];
        if ($id === '{') {
            $depth++;
            continue;
        }
        if ($id === '}') {
            $depth--;
            continue;
        }
        if ($depth === 0 && $id === T_VARIABLE && $tokens[$i]['text'] === $varName) {
            return true;
        }
    }
    return false;
}

function classPropertyString(array $tokens, array $class, string $prop): ?string
{
    $depth = 0;
    for ($i = $class['bodyStart'] + 1; $i < $class['bodyEnd']; $i++) {
        $id = $tokens[$i]['id'];
        if ($id === '{') {
            $depth++;
            continue;
        }
        if ($id === '}') {
            $depth--;
            continue;
        }
        if ($depth !== 0) {
            continue;
        }
        if ($id === T_VARIABLE && $tokens[$i]['text'] === '$' . $prop) {
            $eq = nextSig($tokens, $i, 1);
            if ($eq !== null && $tokens[$eq]['id'] === '=') {
                $v = nextSig($tokens, $eq, 1);
                if ($v !== null && $tokens[$v]['id'] === T_CONSTANT_ENCAPSED_STRING) {
                    return stringLiteralValue($tokens[$v]);
                }
            }
        }
    }
    return null;
}

function snakeCase(string $name): string
{
    return strtolower(preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $name));
}

// ---------------------------------------------------------------------------
// PHP 数组字面量解析（静态读 config 文件，不执行被扫描的 PHP）
// ---------------------------------------------------------------------------

final class PhpLiteralParser
{
    private int $pos = 0;

    public function __construct(private array $tokens)
    {
    }

    public function parse(): mixed
    {
        $v = $this->parseExpr();
        if ($this->pos < count($this->tokens)) {
            throw new RuntimeException('unexpected trailing token');
        }
        return $v;
    }

    private function peek(): ?array
    {
        return $this->tokens[$this->pos] ?? null;
    }

    private function next(): array
    {
        $t = $this->tokens[$this->pos] ?? null;
        if ($t === null) {
            throw new RuntimeException('unexpected end');
        }
        $this->pos++;
        return $t;
    }

    private function expect(string $text): void
    {
        $t = $this->next();
        if ($t['text'] !== $text) {
            throw new RuntimeException('expected ' . $text);
        }
    }

    private function parseExpr(): mixed
    {
        $v = $this->parseTerm();
        while (($t = $this->peek()) !== null && $t['id'] === $t['text'] && in_array($t['text'], ['+', '-', '.'], true)) {
            $op = $t['text'];
            $this->pos++;
            $r = $this->parseTerm();
            if ($op === '+') {
                $v = $v + $r;
            } elseif ($op === '-') {
                $v = $v - $r;
            } else {
                $v = $v . $r;
            }
        }
        return $v;
    }

    private function parseTerm(): mixed
    {
        $v = $this->parseUnary();
        while (($t = $this->peek()) !== null && $t['id'] === $t['text'] && in_array($t['text'], ['*', '/'], true)) {
            $op = $t['text'];
            $this->pos++;
            $r = $this->parseUnary();
            if ($op === '*') {
                $v = $v * $r;
            } else {
                if ($r == 0) {
                    throw new RuntimeException('division by zero');
                }
                $v = $v / $r;
            }
        }
        return $v;
    }

    private function parseUnary(): mixed
    {
        $t = $this->peek();
        if ($t === null) {
            throw new RuntimeException('unexpected end');
        }
        if ($t['text'] === '-') {
            $this->pos++;
            return -$this->parseUnary();
        }
        if ($t['text'] === '+') {
            $this->pos++;
            return $this->parseUnary();
        }
        return $this->parseAtom();
    }

    private function parseAtom(): mixed
    {
        $t = $this->next();
        if ($t['id'] === T_LNUMBER) {
            $txt = $t['text'];
            if (stripos($txt, '0x') === 0) {
                return hexdec(substr($txt, 2));
            }
            return intval($txt);
        }
        if ($t['id'] === T_DNUMBER) {
            return (float)$t['text'];
        }
        if ($t['id'] === T_CONSTANT_ENCAPSED_STRING) {
            return stringLiteralValue($t);
        }
        if ($t['id'] === T_STRING) {
            $low = strtolower($t['text']);
            if ($low === 'true') {
                return true;
            }
            if ($low === 'false') {
                return false;
            }
            if ($low === 'null') {
                return null;
            }
            throw new RuntimeException('unsupported constant ' . $t['text']);
        }
        if ($t['id'] === T_ARRAY) {
            $this->expect('(');
            return $this->parseArray(')');
        }
        if ($t['text'] === '[') {
            return $this->parseArray(']');
        }
        if ($t['text'] === '(') {
            $v = $this->parseExpr();
            $this->expect(')');
            return $v;
        }
        throw new RuntimeException('unsupported token ' . $t['text']);
    }

    private function parseArray(string $close): array
    {
        $arr = [];
        while (true) {
            $t = $this->peek();
            if ($t === null) {
                throw new RuntimeException('unterminated array');
            }
            if ($t['text'] === $close) {
                $this->pos++;
                break;
            }
            $first = $this->parseExpr();
            $t2 = $this->peek();
            if ($t2 !== null && $t2['id'] === T_DOUBLE_ARROW) {
                $this->pos++;
                $val = $this->parseExpr();
                $arr[$first] = $val;
            } else {
                $arr[] = $first;
            }
            $t3 = $this->peek();
            if ($t3 !== null && $t3['id'] === ',') {
                $this->pos++;
                continue;
            }
            if ($t3 !== null && $t3['text'] === $close) {
                $this->pos++;
                break;
            }
            throw new RuntimeException('expected , or ' . $close);
        }
        return $arr;
    }
}

function arrayTokenSlice(array $tokens, int $startIdx): ?array
{
    if ($tokens[$startIdx]['id'] === T_ARRAY) {
        $open = nextSig($tokens, $startIdx, 1);
        if ($open === null || $tokens[$open]['id'] !== '(') {
            return null;
        }
        $sliceStart = $startIdx;
    } elseif ($tokens[$startIdx]['id'] === '[') {
        $open = $startIdx;
        $sliceStart = $startIdx;
    } else {
        return null;
    }
    $close = matchBracket($tokens, $open);
    if ($close === null) {
        return null;
    }
    $slice = [];
    for ($i = $sliceStart; $i <= $close; $i++) {
        if (!isTrivia($tokens[$i])) {
            $slice[] = $tokens[$i];
        }
    }
    return [$slice, $close];
}

function evalArrayTokens(array $slice): ?array
{
    try {
        $parser = new PhpLiteralParser($slice);
        $v = $parser->parse();
        return is_array($v) ? $v : null;
    } catch (Throwable $e) {
        return null;
    }
}

function dotPathExists(array $arr, string $path): bool
{
    $cur = $arr;
    foreach (explode('.', $path) as $seg) {
        if (!is_array($cur) || !array_key_exists($seg, $cur)) {
            return false;
        }
        $cur = $cur[$seg];
    }
    return true;
}

// ---------------------------------------------------------------------------
// SQL DDL 解析
// ---------------------------------------------------------------------------

function findSqlMatchingParen(string $s, int $open): int
{
    $depth = 0;
    $len = strlen($s);
    $inQuote = null;
    for ($i = $open; $i < $len; $i++) {
        $ch = $s[$i];
        if ($inQuote !== null) {
            if ($ch === '\\') {
                $i++;
                continue;
            }
            if ($ch === $inQuote) {
                $inQuote = null;
            }
            continue;
        }
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $inQuote = $ch;
            continue;
        }
        if ($ch === '(') {
            $depth++;
        } elseif ($ch === ')') {
            $depth--;
            if ($depth === 0) {
                return $i;
            }
        }
    }
    return -1;
}

function splitSqlItems(string $body): array
{
    $items = [];
    $start = 0;
    $depth = 0;
    $inQuote = null;
    $len = strlen($body);
    for ($i = 0; $i < $len; $i++) {
        $ch = $body[$i];
        if ($inQuote !== null) {
            if ($ch === '\\') {
                $i++;
                continue;
            }
            if ($ch === $inQuote) {
                $inQuote = null;
            }
            continue;
        }
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $inQuote = $ch;
            continue;
        }
        if ($ch === '(') {
            $depth++;
            continue;
        }
        if ($ch === ')') {
            $depth--;
            continue;
        }
        if ($ch === ',' && $depth === 0) {
            $items[] = ['text' => substr($body, $start, $i - $start), 'offset' => $start];
            $start = $i + 1;
        }
    }
    $items[] = ['text' => substr($body, $start), 'offset' => $start];
    return $items;
}

function parseSqlFile(string $path): array
{
    $content = @file_get_contents($path);
    if ($content === false) {
        return [];
    }
    $clean = preg_replace_callback('#/\*.*?\*/#s', fn($m) => str_repeat("\n", substr_count($m[0], "\n")), $content);
    $clean = preg_replace('/--[^\n]*/', '', $clean);

    $tables = [];
    if (!preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]+)`?\s*\(/i', $clean, $matches, PREG_OFFSET_CAPTURE)) {
        return [];
    }
    foreach ($matches[0] as $k => $whole) {
        $name = $matches[1][$k][0];
        $offset = $whole[1];
        $open = $offset + strlen($whole[0]) - 1;
        $close = findSqlMatchingParen($clean, $open);
        if ($close < 0) {
            continue;
        }
        $body = substr($clean, $open + 1, $close - $open - 1);
        $tableLine = substr_count(substr($clean, 0, $offset), "\n") + 1;
        $columns = [];
        $keys = [];
        foreach (splitSqlItems($body) as $item) {
            $text = trim($item['text']);
            if ($text === '') {
                continue;
            }
            $line = $tableLine + substr_count(substr($body, 0, $item['offset']), "\n");
            if (preg_match('/^PRIMARY\s+KEY\b/i', $text)) {
                continue;
            }
            if (preg_match('/^(?:CONSTRAINT|FOREIGN\s+KEY|FULLTEXT|SPATIAL|CHECK)\b/i', $text)) {
                continue;
            }
            if (preg_match('/^(?:UNIQUE\s+)?(?:KEY|INDEX)\b/i', $text)) {
                if (preg_match('/^(?:UNIQUE\s+)?(?:KEY|INDEX)\b\s*(?:`([^`]+)`|([A-Za-z0-9_]+))?\s*\(([^)]*)\)/i', $text, $km)) {
                    $keyName = null;
                    if (($km[1] ?? '') !== '') {
                        $keyName = $km[1];
                    } elseif (($km[2] ?? '') !== '') {
                        $keyName = $km[2];
                    }
                    $cols = [];
                    foreach (explode(',', $km[3]) as $c) {
                        $c = trim($c);
                        $c = preg_replace('/\s*\(\s*\d+\s*\)\s*$/', '', $c);
                        $c = preg_replace('/\s+(ASC|DESC)$/i', '', $c);
                        $c = trim((string)$c, " `\t\n\r");
                        if ($c !== '') {
                            $cols[] = strtolower($c);
                        }
                    }
                    $keys[] = ['name' => $keyName, 'columns' => $cols, 'line' => $line];
                }
                continue;
            }
            if (preg_match('/^`?([A-Za-z0-9_]+)`?\s+([A-Za-z]+)(?:\s*\(\s*([^)]*?)\s*\))?(.*)$/s', $text, $cm)) {
                $cname = strtolower($cm[1]);
                $columns[$cname] = [
                    'name' => $cname,
                    'type' => strtoupper($cm[2]),
                    'params' => isset($cm[3]) ? trim($cm[3]) : '',
                    'line' => $line,
                    'raw' => preg_replace('/\s+/', ' ', $text),
                ];
            }
        }
        $tables[] = ['name' => $name, 'line' => $tableLine, 'columns' => $columns, 'keys' => $keys];
    }
    return $tables;
}

// ---------------------------------------------------------------------------
// 检查器
// ---------------------------------------------------------------------------

final class BackendChecker
{
    private array $tokenCache = [];
    private array $classCache = [];
    private array $ddlCache = [];
    private array $configCache = [];
    private array $configUnparseable = [];
    private array $ruleFiles = [];

    public function __construct(private array $entries)
    {
    }

    public function run(): int
    {
        $rules = ['B01', 'B02', 'B03', 'B04', 'B05', 'B06', 'B07', 'B08', 'B09', 'B10'];
        $pass = 0;
        $fail = 0;
        foreach ($rules as $rule) {
            $this->ruleFiles[$rule] = [];
            $method = 'check' . $rule;
            $fails = $this->$method();
            usort($fails, fn($a, $b) => strcmp($a[0], $b[0]) ?: ($a[1] <=> $b[1]));
            if ($fails) {
                foreach ($fails as $f) {
                    echo "FAIL {$rule} {$f[0]}:{$f[1]} {$f[2]}\n";
                    $fail++;
                }
            } else {
                $files = $this->ruleFiles[$rule];
                $loc = $files ? $files[0] . ':1' : '-:0';
                echo "PASS {$rule} {$loc} 通过（检查 " . count($files) . " 个文件）\n";
                $pass++;
            }
        }
        echo "{$pass} pass, {$fail} fail\n";
        return $fail > 0 ? 1 : 0;
    }

    private function tokens(string $abs): array
    {
        if (!isset($this->tokenCache[$abs])) {
            $code = @file_get_contents($abs);
            $this->tokenCache[$abs] = $code === false ? [] : tokenize($code);
        }
        return $this->tokenCache[$abs];
    }

    private function classes(string $abs): array
    {
        if (!isset($this->classCache[$abs])) {
            $this->classCache[$abs] = parseClasses($this->tokens($abs));
        }
        return $this->classCache[$abs];
    }

    private function entriesWithRel(string $regex): array
    {
        return array_values(array_filter($this->entries, fn($e) => preg_match($regex, $e['rel']) === 1));
    }

    // B01 控制器构造函数赋值 $this->validate，且每个 public 接口方法调用 Validate::check(
    private function checkB01(): array
    {
        $fails = [];
        foreach ($this->entriesWithRel('#^app/(?!common/)[^/]+/controller/.+\.php$#') as $e) {
            $this->ruleFiles['B01'][] = $e['display'];
            $classes = $this->classes($e['abs']);
            if (!$classes) {
                $fails[] = [$e['display'], 1, '控制器文件未定义类'];
                continue;
            }
            $tokens = $this->tokens($e['abs']);
            foreach ($classes as $class) {
                $ctor = null;
                foreach ($class['methods'] as $m) {
                    if (strtolower($m['name']) === '__construct') {
                        $ctor = $m;
                        break;
                    }
                }
                if ($ctor === null || $ctor['bodyStart'] === null) {
                    $fails[] = [$e['display'], $class['line'], "控制器 {$class['name']} 缺少构造函数给 \$this->validate 赋值"];
                } elseif (!hasThisPropertyAssign($tokens, $ctor['bodyStart'], $ctor['bodyEnd'], 'validate')) {
                    $fails[] = [$e['display'], $ctor['line'], "控制器 {$class['name']} 构造函数未给 \$this->validate 赋值"];
                }
                foreach ($class['methods'] as $m) {
                    if ($m['visibility'] !== 'public' || $m['bodyStart'] === null) {
                        continue;
                    }
                    if (str_starts_with($m['name'], '__')) {
                        continue;
                    }
                    if (!methodBodyHasValidateCheck($tokens, $m['bodyStart'], $m['bodyEnd'])) {
                        $fails[] = [$e['display'], $m['line'], "public 接口方法 {$m['name']} 未调用 Validate::check("];
                    }
                }
            }
        }
        return $fails;
    }

    // B02 控制器不得把 request()->post()/get()/all() 或 $request->post() 等直接作为实参传入
    private function checkB02(): array
    {
        $fails = [];
        $targets = ['post', 'get', 'all'];
        foreach ($this->entriesWithRel('#^app/(?!common/)[^/]+/controller/.+\.php$#') as $e) {
            $this->ruleFiles['B02'][] = $e['display'];
            $tokens = $this->tokens($e['abs']);
            $n = count($tokens);
            for ($i = 0; $i < $n; $i++) {
                $tok = $tokens[$i];
                $isRequestFn = isNameToken($tok, 'request');
                $isRequestVar = $tok['id'] === T_VARIABLE && $tok['text'] === '$request';
                if (!$isRequestFn && !$isRequestVar) {
                    continue;
                }
                $a = nextSig($tokens, $i, 1);
                if ($isRequestFn) {
                    if ($a === null || $tokens[$a]['id'] !== '(') {
                        continue;
                    }
                    $b = nextSig($tokens, $a, 1);
                    if ($b === null || $tokens[$b]['id'] !== ')') {
                        continue;
                    }
                    $c = nextSig($tokens, $b, 1);
                } else {
                    $c = $a;
                }
                if ($c === null || $tokens[$c]['id'] !== T_OBJECT_OPERATOR) {
                    continue;
                }
                $d = nextSig($tokens, $c, 1);
                if ($d === null || $tokens[$d]['id'] !== T_STRING || !in_array($tokens[$d]['text'], $targets, true)) {
                    continue;
                }
                $open = nextSig($tokens, $d, 1);
                if ($open === null || $tokens[$open]['id'] !== '(') {
                    continue;
                }
                $prev = nextSig($tokens, $i, -1);
                if ($prev !== null && in_array($tokens[$prev]['id'], ['(', ','], true)) {
                    // 作为 array_intersect_key 的第一个实参传入属于白名单安全写法，豁免
                    $allowed = false;
                    if ($tokens[$prev]['id'] === '(') {
                        $caller = nextSig($tokens, $prev, -1);
                        if ($caller !== null && isNameToken($tokens[$caller], 'array_intersect_key')) {
                            $allowed = true;
                        }
                    }
                    if (!$allowed) {
                        $receiver = $isRequestVar ? '$request' : 'request()';
                        $fails[] = [
                            $e['display'],
                            $tok['line'],
                            "不得把 {$receiver}->{$tokens[$d]['text']}() 直接作为实参传入，须先经 array_intersect_key 或局部变量",
                        ];
                    }
                }
            }
        }
        return $fails;
    }

    // B03 控制器不得出现 echo / print / var_dump / json_encode( / return json(
    private function checkB03(): array
    {
        $fails = [];
        foreach ($this->entriesWithRel('#^app/(?!common/)[^/]+/controller/.+\.php$#') as $e) {
            $this->ruleFiles['B03'][] = $e['display'];
            $tokens = $this->tokens($e['abs']);
            $n = count($tokens);
            for ($i = 0; $i < $n; $i++) {
                $tok = $tokens[$i];
                if ($tok['id'] === T_ECHO) {
                    $fails[] = [$e['display'], $tok['line'], '控制器不得使用 echo 输出'];
                    continue;
                }
                if ($tok['id'] === T_PRINT) {
                    $fails[] = [$e['display'], $tok['line'], '控制器不得使用 print 输出'];
                    continue;
                }
                if (isNameToken($tok, 'var_dump')) {
                    $next = nextSig($tokens, $i, 1);
                    if ($next !== null && $tokens[$next]['id'] === '(') {
                        $fails[] = [$e['display'], $tok['line'], '控制器不得使用 var_dump'];
                    }
                    continue;
                }
                if (isNameToken($tok, 'json_encode')) {
                    $next = nextSig($tokens, $i, 1);
                    if ($next !== null && $tokens[$next]['id'] === '(') {
                        $fails[] = [$e['display'], $tok['line'], '控制器不得直接 json_encode，返回用 Response::success/Response::error'];
                    }
                    continue;
                }
                if ($tok['id'] === T_RETURN) {
                    $a = nextSig($tokens, $i, 1);
                    if ($a !== null && isNameToken($tokens[$a], 'json')) {
                        $b = nextSig($tokens, $a, 1);
                        if ($b !== null && $tokens[$b]['id'] === '(') {
                            $fails[] = [$e['display'], $tok['line'], '控制器不得 return json(...)，返回用 Response::success/Response::error'];
                        }
                    }
                }
            }
        }
        return $fails;
    }

    // B04 throwExceptionMsg( 第二个参数必须是 config('status. 开头
    private function checkB04(): array
    {
        $fails = [];
        foreach ($this->entries as $e) {
            if (!str_starts_with($e['rel'], 'app/') || !str_ends_with($e['rel'], '.php')) {
                continue;
            }
            if (str_starts_with($e['rel'], 'app/common/')) {
                continue; // 公共基础设施层（Response/Validate）不属于业务代码
            }
            $this->ruleFiles['B04'][] = $e['display'];
            $tokens = $this->tokens($e['abs']);
            $n = count($tokens);
            for ($i = 0; $i < $n; $i++) {
                if (!isNameToken($tokens[$i], 'throwExceptionMsg')) {
                    continue;
                }
                $prev = nextSig($tokens, $i, -1);
                if ($prev !== null && in_array($tokens[$prev]['id'], [T_FUNCTION, '&'], true)) {
                    continue; // 函数定义
                }
                $open = nextSig($tokens, $i, 1);
                if ($open === null || $tokens[$open]['id'] !== '(') {
                    continue;
                }
                $close = matchBracket($tokens, $open);
                if ($close === null) {
                    continue;
                }
                $args = splitArgs($tokens, $open, $close);
                if (count($args) < 2) {
                    continue;
                }
                $arg2 = sigTokens($args[1]);
                $ok = false;
                if (count($arg2) >= 3
                    && isNameToken($arg2[0], 'config')
                    && $arg2[1]['id'] === '('
                    && $arg2[2]['id'] === T_CONSTANT_ENCAPSED_STRING) {
                    $val = stringLiteralValue($arg2[2]);
                    if ($val !== null && str_starts_with($val, 'status.')) {
                        $ok = true;
                    }
                }
                if (!$ok) {
                    $fails[] = [
                        $e['display'],
                        $tokens[$i]['line'],
                        "throwExceptionMsg 第二个参数必须是 config('status.xxx')，不得写死状态码",
                    ];
                }
            }
        }
        return $fails;
    }

    // B05 验证器 extends BaseValidate，且同时有 $rule 和 $scene
    private function checkB05(): array
    {
        $fails = [];
        foreach ($this->entriesWithRel('#^app/(?!common/)[^/]+/validate/.+\.php$#') as $e) {
            $this->ruleFiles['B05'][] = $e['display'];
            $classes = $this->classes($e['abs']);
            if (!$classes) {
                $fails[] = [$e['display'], 1, '验证器文件未定义类'];
                continue;
            }
            $tokens = $this->tokens($e['abs']);
            foreach ($classes as $class) {
                $ext = null;
                if ($class['extends'] !== null) {
                    $parts = explode('\\', $class['extends']);
                    $ext = end($parts);
                }
                if ($ext !== 'BaseValidate') {
                    $fails[] = [$e['display'], $class['line'], "验证器 {$class['name']} 必须 extends BaseValidate"];
                }
                $missing = [];
                if (!classHasProperty($tokens, $class, '$rule')) {
                    $missing[] = '$rule';
                }
                if (!classHasProperty($tokens, $class, '$scene')) {
                    $missing[] = '$scene';
                }
                if ($missing) {
                    $fails[] = [$e['display'], $class['line'], "验证器 {$class['name']} 缺少属性 " . implode('、', $missing)];
                }
            }
        }
        return $fails;
    }

    // B06 DDL 带 status/type/action_type 列的表，模型必须同时有 getXxxAttr 与 setXxxAttr
    private function checkB06(): array
    {
        $fails = [];
        foreach ($this->entriesWithRel('#^app/model/mysql/.+\.php$#') as $e) {
            $this->ruleFiles['B06'][] = $e['display'];
            $classes = $this->classes($e['abs']);
            if (!$classes) {
                $fails[] = [$e['display'], 1, '模型文件未定义类'];
                continue;
            }
            $tokens = $this->tokens($e['abs']);
            $class = $classes[0];
            $table = classPropertyString($tokens, $class, 'table');
            if ($table === null) {
                $table = snakeCase(pathinfo($e['abs'], PATHINFO_FILENAME));
            }
            $ddl = $this->ddlTables($e['root']);
            if (!isset($ddl[$table])) {
                continue;
            }
            $methodNames = [];
            foreach ($class['methods'] as $m) {
                $methodNames[strtolower($m['name'])] = true;
            }
            foreach (['status', 'type', 'action_type'] as $col) {
                if (!isset($ddl[$table]['columns'][$col])) {
                    continue;
                }
                $studly = str_replace(' ', '', ucwords(str_replace('_', ' ', $col)));
                $getter = 'get' . $studly . 'Attr';
                $setter = 'set' . $studly . 'Attr';
                $missing = [];
                if (!isset($methodNames[strtolower($getter)])) {
                    $missing[] = $getter;
                }
                if (!isset($methodNames[strtolower($setter)])) {
                    $missing[] = $setter;
                }
                if ($missing) {
                    $fails[] = [
                        $e['display'],
                        $class['line'],
                        "表 {$table} 有 {$col} 列，模型 {$class['name']} 缺少 " . implode('/', $missing),
                    ];
                }
            }
        }
        return $fails;
    }

    // B07 $table 以 _history 结尾的模型必须有 public function addHistory(
    private function checkB07(): array
    {
        $fails = [];
        foreach ($this->entriesWithRel('#^app/model/mysql/.+\.php$#') as $e) {
            $this->ruleFiles['B07'][] = $e['display'];
            $classes = $this->classes($e['abs']);
            if (!$classes) {
                continue;
            }
            $tokens = $this->tokens($e['abs']);
            $class = $classes[0];
            $table = classPropertyString($tokens, $class, 'table');
            if ($table === null) {
                $table = snakeCase(pathinfo($e['abs'], PATHINFO_FILENAME));
            }
            if (!str_ends_with($table, '_history')) {
                continue;
            }
            $found = null;
            foreach ($class['methods'] as $m) {
                if (strtolower($m['name']) === 'addhistory') {
                    $found = $m;
                    break;
                }
            }
            if ($found === null || $found['visibility'] !== 'public') {
                $fails[] = [
                    $e['display'],
                    $class['line'],
                    "历史模型 {$class['name']}（表 {$table}）必须定义 public function addHistory(",
                ];
            }
        }
        return $fails;
    }

    // B08 sql_version/*.sql DDL 规范
    private function checkB08(): array
    {
        $fails = [];
        $sqlEntries = $this->entriesWithRel('#^sql_version/[^/]+\.sql$#');
        $tablesByFile = [];
        $allTableNames = [];
        foreach ($sqlEntries as $e) {
            $this->ruleFiles['B08'][] = $e['display'];
            $tables = parseSqlFile($e['abs']);
            $tablesByFile[$e['display']] = $tables;
            foreach ($tables as $t) {
                $allTableNames[$t['name']] = true;
            }
        }
        foreach ($tablesByFile as $display => $tables) {
            foreach ($tables as $t) {
                $this->checkSqlTable($display, $t, $allTableNames, $fails);
            }
        }
        return $fails;
    }

    private function checkSqlTable(string $display, array $t, array $allTableNames, array &$fails): void
    {
        $name = $t['name'];
        $line = $t['line'];
        $columns = $t['columns'];

        // 表名：单数 snake_case
        if (!preg_match('/^[a-z][a-z0-9]*(_[a-z0-9]+)*$/', $name)) {
            $fails[] = [$display, $line, "表名 {$name} 须为单数 snake_case（不得 camelCase / 大写）"];
        } elseif (str_ends_with($name, 's') && !preg_match('/(ss|us|is)$/', $name)) {
            $fails[] = [$display, $line, "表名 {$name} 为复数（s 结尾），须用单数"];
        }

        // 时间列：非 _history 需 create_time + update_time DATETIME(4)；_history 只需 create_time DATETIME(4)
        $isHistory = str_ends_with($name, '_history');
        $requiredTimes = $isHistory ? ['create_time'] : ['create_time', 'update_time'];
        foreach ($requiredTimes as $timeCol) {
            if (!isset($columns[$timeCol])) {
                $fails[] = [$display, $line, "表 {$name} 缺时间列 {$timeCol} DATETIME(4)"];
                continue;
            }
            $c = $columns[$timeCol];
            if ($c['type'] !== 'DATETIME' || $c['params'] !== '4') {
                $actual = $c['type'] . ($c['params'] !== '' ? '(' . $c['params'] . ')' : '');
                $fails[] = [$display, $c['line'], "表 {$name} 时间列 {$timeCol} 类型须为 DATETIME(4)，实际 {$actual}"];
            }
        }

        $hasRaw = false;
        $hasKind = false;
        foreach ($columns as $col) {
            $cn = $col['name'];
            $type = $col['type'];
            $params = $col['params'];

            if ($cn === 'created_at' || $cn === 'updated_at') {
                $fails[] = [$display, $col['line'], "不得使用 {$cn}，统一用 create_time / update_time"];
            }
            if (in_array($cn, ['is_deleted', 'deleted', 'active'], true)) {
                $fails[] = [$display, $col['line'], "不得使用软删/激活列 {$cn}，软删用 remove_time"];
            }
            if ((str_ends_with($cn, '_time') || str_ends_with($cn, '_at')) && in_array($type, ['VARCHAR', 'INT'], true)) {
                $fails[] = [$display, $col['line'], "时间列 {$cn} 不得使用 {$type}，须为 DATETIME(4)"];
            }
            if (preg_match('/(price|amount|fee|money)/i', $cn) && in_array($type, ['DECIMAL', 'VARCHAR'], true)) {
                $fails[] = [$display, $col['line'], "金额列 {$cn} 不得使用 {$type}，用 INT 存分"];
            }
            if ($cn === 'permission_id' && $type === 'CHAR' && $params === '1') {
                $fails[] = [$display, $col['line'], '权限码列 permission_id 不得为 char(1)，用 VARCHAR 权限码'];
            }
            if (str_ends_with($cn, '_raw')) {
                $hasRaw = true;
            }
            if (str_ends_with($cn, '_kind')) {
                $hasKind = true;
            }
        }

        // 索引：*_id / shop_id / *_no / row_key 必须出现在某个 KEY/UNIQUE KEY 中
        $indexed = [];
        foreach ($t['keys'] as $k) {
            foreach ($k['columns'] as $kc) {
                $indexed[$kc] = true;
            }
            if ($k['name'] !== null && preg_match('/_legacy$/i', $k['name'])) {
                $fails[] = [$display, $k['line'], "索引名 {$k['name']} 不得以 _legacy 结尾"];
            }
        }
        foreach ($columns as $col) {
            $cn = $col['name'];
            $needIndex = (str_ends_with($cn, '_id') && $cn !== 'id')
                || str_ends_with($cn, '_no')
                || $cn === 'row_key';
            if ($needIndex && !isset($indexed[$cn])) {
                $fails[] = [$display, $col['line'], "列 {$cn} 未出现在任何 KEY/UNIQUE KEY 索引中"];
            }
        }

        // 同表同时有 *_raw、*_kind 列且有同前缀子表
        if ($hasRaw && $hasKind) {
            foreach (array_keys($allTableNames) as $other) {
                if ($other !== $name && str_starts_with((string)$other, $name . '_')) {
                    $fails[] = [$display, $line, "表 {$name} 同时有 *_raw / *_kind 列且有子表 {$other}，应拆子表存明细"];
                    break;
                }
            }
        }

        // 五个 value_* 列同在
        $five = ['value_text', 'value_int', 'value_float', 'value_bool', 'value_json'];
        $allFive = true;
        foreach ($five as $vcol) {
            if (!isset($columns[$vcol])) {
                $allFive = false;
                break;
            }
        }
        if ($allFive) {
            $fails[] = [$display, $line, "表 {$name} 同时存在 value_text/value_int/value_float/value_bool/value_json 五列"];
        }
    }

    // B09 app/ 下不得出现 CREATE TABLE；config('<模块>.manipulate.xxx') 键必须存在
    private function checkB09(): array
    {
        $fails = [];
        foreach ($this->entries as $e) {
            if (!str_starts_with($e['rel'], 'app/') || !str_ends_with($e['rel'], '.php')) {
                continue;
            }
            $this->ruleFiles['B09'][] = $e['display'];
            $tokens = $this->tokens($e['abs']);
            $n = count($tokens);
            for ($i = 0; $i < $n; $i++) {
                $tok = $tokens[$i];
                if (in_array($tok['id'], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML], true)) {
                    if (preg_match('/CREATE\s+TABLE/i', $tok['text'])) {
                        $fails[] = [$e['display'], $tok['line'], 'app/ 下业务代码不得出现 CREATE TABLE，建表语句放 sql_version/'];
                    }
                    continue;
                }
                if (!isNameToken($tok, 'config')) {
                    continue;
                }
                $prev = nextSig($tokens, $i, -1);
                if ($prev !== null && in_array($tokens[$prev]['id'], [T_FUNCTION, T_OBJECT_OPERATOR, T_DOUBLE_COLON], true)) {
                    continue;
                }
                $open = nextSig($tokens, $i, 1);
                if ($open === null || $tokens[$open]['id'] !== '(') {
                    continue;
                }
                $close = matchBracket($tokens, $open);
                if ($close === null) {
                    continue;
                }
                $args = splitArgs($tokens, $open, $close);
                if (!$args) {
                    continue;
                }
                $first = sigTokens($args[0]);
                if (!$first || $first[0]['id'] !== T_CONSTANT_ENCAPSED_STRING) {
                    continue;
                }
                $key = stringLiteralValue($first[0]);
                if ($key === null || !preg_match('/^([A-Za-z0-9_]+)\.manipulate\.(.+)$/', $key, $m)) {
                    continue;
                }
                $module = $m[1];
                $path = $m[2];
                $merged = $this->mergedManipulateConfig($e['root'], $module);
                if ($merged === null) {
                    continue; // 配置文件存在但静态解析失败，跳过避免误报
                }
                if (!dotPathExists($merged, $path)) {
                    $fails[] = [
                        $e['display'],
                        $tok['line'],
                        "config('{$key}') 引用的键在 config/{$module}/manipulate.php（合并 app/{$module}/config/manipulate.php 后）中不存在",
                    ];
                }
            }
        }
        return $fails;
    }

    // B10 app/ 下不得出现 max('id') / MAX(id) 取新 id
    private function checkB10(): array
    {
        $fails = [];
        foreach ($this->entries as $e) {
            if (!str_starts_with($e['rel'], 'app/') || !str_ends_with($e['rel'], '.php')) {
                continue;
            }
            $this->ruleFiles['B10'][] = $e['display'];
            $tokens = $this->tokens($e['abs']);
            $n = count($tokens);
            for ($i = 0; $i < $n; $i++) {
                $tok = $tokens[$i];
                if (in_array($tok['id'], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML], true)) {
                    if (preg_match('/\bMAX\s*\(\s*`?id`?\s*\)/i', $tok['text'])) {
                        $fails[] = [$e['display'], $tok['line'], '不得用 SQL 的 MAX(id) 取新 id，新 id 走自增主键或数据库生成'];
                    }
                    continue;
                }
                if (!in_array($tok['id'], [T_STRING, T_NAME_FULLY_QUALIFIED], true) || strcasecmp(ltrim($tok['text'], '\\'), 'max') !== 0) {
                    continue;
                }
                $open = nextSig($tokens, $i, 1);
                if ($open === null || $tokens[$open]['id'] !== '(') {
                    continue;
                }
                $arg = nextSig($tokens, $open, 1);
                if ($arg === null || $tokens[$arg]['id'] !== T_CONSTANT_ENCAPSED_STRING) {
                    continue;
                }
                if (stringLiteralValue($tokens[$arg]) !== 'id') {
                    continue;
                }
                $after = nextSig($tokens, $arg, 1);
                if ($after !== null && in_array($tokens[$after]['id'], [')', ','], true)) {
                    $fails[] = [$e['display'], $tok['line'], "不得用 max('id') 取新 id，新 id 走自增主键或数据库生成"];
                }
            }
        }
        return $fails;
    }

    private function ddlTables(string $root): array
    {
        if (isset($this->ddlCache[$root])) {
            return $this->ddlCache[$root];
        }
        $tables = [];
        $files = glob($root . '/sql_version/*.sql') ?: [];
        sort($files);
        foreach ($files as $file) {
            foreach (parseSqlFile(normalizeSlashes($file)) as $t) {
                $tables[$t['name']] = $t;
            }
        }
        return $this->ddlCache[$root] = $tables;
    }

    /**
     * 静态解析 config/<模块>/manipulate.php 并合并 app/<模块>/config/manipulate.php。
     * 返回 null 表示配置文件存在但解析失败（调用方跳过检查避免误报）。
     */
    private function mergedManipulateConfig(string $root, string $module): ?array
    {
        $cacheKey = $root . '|' . $module;
        if (isset($this->configCache[$cacheKey])) {
            return $this->configCache[$cacheKey];
        }
        if (isset($this->configUnparseable[$cacheKey])) {
            return null;
        }
        $basePath = $root . '/config/' . $module . '/manipulate.php';
        $overridePath = $root . '/app/' . $module . '/config/manipulate.php';

        $base = null;
        $baseExists = is_file($basePath);
        if ($baseExists) {
            $base = $this->parseConfigArray($basePath);
            if ($base === null) {
                $this->configUnparseable[$cacheKey] = true;
                return null;
            }
        }
        $override = null;
        if (is_file($overridePath)) {
            $override = $this->parseConfigArray($overridePath);
            if ($override === null) {
                $this->configUnparseable[$cacheKey] = true;
                return null;
            }
        }
        $merged = $base ?? [];
        if ($override !== null) {
            $merged = array_replace_recursive($merged, $override);
        }
        return $this->configCache[$cacheKey] = $merged;
    }

    private function parseConfigArray(string $path): ?array
    {
        $code = @file_get_contents($path);
        if ($code === false) {
            return null;
        }
        $tokens = tokenize($code);
        $n = count($tokens);
        $configVar = null;
        $returnArray = null;
        $returnConfigVar = false;
        $braceDepth = 0;
        for ($i = 0; $i < $n; $i++) {
            $id = $tokens[$i]['id'];
            if ($id === '{') {
                $braceDepth++;
                continue;
            }
            if ($id === '}') {
                $braceDepth = max(0, $braceDepth - 1);
                continue;
            }
            if ($braceDepth !== 0) {
                continue;
            }
            if ($id === T_VARIABLE && $tokens[$i]['text'] === '$config') {
                $eq = nextSig($tokens, $i, 1);
                if ($eq !== null && $tokens[$eq]['id'] === '=') {
                    $val = nextSig($tokens, $eq, 1);
                    if ($val !== null && in_array($tokens[$val]['id'], ['[', T_ARRAY], true)) {
                        $slice = arrayTokenSlice($tokens, $val);
                        if ($slice !== null) {
                            $res = evalArrayTokens($slice[0]);
                            if ($res !== null) {
                                $configVar = $res;
                                $i = $slice[1];
                            }
                        }
                    }
                }
                continue;
            }
            if ($id === T_RETURN) {
                $val = nextSig($tokens, $i, 1);
                if ($val !== null && in_array($tokens[$val]['id'], ['[', T_ARRAY], true)) {
                    $slice = arrayTokenSlice($tokens, $val);
                    if ($slice !== null) {
                        $res = evalArrayTokens($slice[0]);
                        if ($res !== null) {
                            $returnArray = $res;
                            $i = $slice[1];
                        }
                    }
                } elseif ($val !== null && $tokens[$val]['id'] === T_VARIABLE && $tokens[$val]['text'] === '$config') {
                    $returnConfigVar = true;
                }
            }
        }
        if ($returnArray !== null) {
            return $returnArray;
        }
        if ($returnConfigVar && $configVar !== null) {
            return $configVar;
        }
        return $configVar;
    }
}

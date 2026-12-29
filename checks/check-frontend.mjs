#!/usr/bin/env node
/**
 * 前端规范静态检查脚本（F01–F06）。
 *
 * 判定范围（与 Task 10 后端脚本同口径：按规则逐条输出 PASS/FAIL）：
 *   - F01/F02/F03/F04/F06：pages/**\/*.vue 与 components/**\/*.vue。
 *     F03/F04 计划原文写的是「页面里」，实现把 components 也纳入同一口径：
 *     uni-app 的模板片段/展示逻辑常下沉到组件，只扫 pages 容易漏；样板中两者均为 0 FAIL。
 *   - F05：pages/ 下 .vue 的文件名（只查 basename，不查目录名）。
 * 非 .vue 文件（如 common/api/api.js、common/models/*.js）不在扫描范围内：
 *   接口地址、状态常量、业务计算本来就允许写在那里。
 *
 * 规则：
 *   F01 页面/组件不得出现 uni.request（统一经 common/api/client.js 出口）。
 *   F02 页面/组件不得出现 /api/ 字符串字面量（接口地址只写在 common/api/api.js）；
 *       import/require/from '...' 行不算（跳过 ^\s*import\b、require(、from '...' 行）。
 *   F03 页面/组件 <script> 里不得对 status 变量做数字比较（=== 1 / !== 2 / == -1 等），
 *       必须用 common/api/status.js 导出的常量。
 *   F04 页面/组件 <script> 里不得出现业务计算（* 100、/ 100、* quantity、
 *       与金额变量同行的 .toFixed(），必须放 common/models/。
 *   F05 pages/ 下 .vue 文件名必须匹配 ^[a-z][a-z0-9-]*\.vue$（不允许大写、下划线）。
 *   F06 <style> 选择器与模板 class / :class 中，除框架类（diygw- 前缀、flex、row、col、
 *       center、between）外的新类名必须短横线小写 ^[a-z][a-z0-9-]*$。
 *
 * 用法：
 *   node checks/check-frontend.mjs <目录>... [--changed]
 *   --changed 只扫 git 改动文件（git diff --name-only HEAD + git ls-files --others --exclude-standard）
 *   中的 .vue；在非 git 目录运行会退出 2。
 *
 * 输出：每行 PASS|FAIL <规则ID> <文件>:<行号> <说明>，结尾 "N pass, M fail"；有 FAIL 退出 1。
 * 纯 Node 内置模块（fs/path/child_process），无第三方依赖。
 */

import fs from 'node:fs'
import path from 'node:path'
import { execFileSync } from 'node:child_process'

const RULES = ['F01', 'F02', 'F03', 'F04', 'F05', 'F06']
const SKIP_DIRS = new Set(['.git', 'node_modules', 'dist', 'unpackage', 'uni_modules', '.claude'])
const FRAMEWORK_CLASSES = new Set(['flex', 'row', 'col', 'center', 'between'])
const F05_NAME_RE = /^[a-z][a-z0-9-]*\.vue$/
const CLASS_NAME_RE = /^[a-z][a-z0-9-]*$/
const AMOUNT_WORD_RE = /\b(?:price|amount|money|fee|total|cost|pay|paid|discount|refund|balance|yuan|cent|sum)\w*\b|金额|价格|费用|总价|单价|余额/i

function toPosix(p) {
  return p.replace(/\\/g, '/')
}

function usage() {
  return '用法: node checks/check-frontend.mjs <目录>... [--changed]'
}

function main(argv) {
  const args = argv.slice(2)
  let changed = false
  const paths = []
  for (const a of args) {
    if (a === '--changed') {
      changed = true
      continue
    }
    if (a === '--help' || a === '-h') {
      process.stdout.write(usage() + '\n')
      return 0
    }
    paths.push(a)
  }

  let entries = []
  if (changed) {
    entries = collectChangedEntries(paths)
    if (entries === null) {
      return 2
    }
  } else {
    if (!paths.length) {
      process.stderr.write(usage() + '\n')
      return 2
    }
    for (const p of paths) {
      const added = collectPathEntries(p)
      if (added === null) {
        return 2
      }
      entries = entries.concat(added)
    }
  }

  const unique = new Map()
  for (const e of entries) unique.set(e.abs, e)
  entries = Array.from(unique.values())
  entries.sort((a, b) => (a.display < b.display ? -1 : a.display > b.display ? 1 : 0))

  return runChecker(entries)
}

/**
 * 把绝对路径拆成 [项目根目录, 相对项目根的路径]。
 * 项目根 = 最后一个 pages/ 或 components/ 之前的目录；找不到时返回 [dirname, basename]。
 */
function splitProjectPath(absPath) {
  const norm = toPosix(absPath)
  let pos = -1
  for (const marker of ['/pages/', '/components/']) {
    const idx = norm.lastIndexOf(marker)
    if (idx > pos) pos = idx
  }
  if (pos !== -1) {
    return [norm.slice(0, pos), norm.slice(pos + 1)]
  }
  const dir = path.posix.dirname(norm)
  return [dir, path.posix.basename(norm)]
}

function makeEntry(display, abs) {
  const absNorm = toPosix(abs)
  const [root, rel] = splitProjectPath(absNorm)
  return { display: toPosix(display), abs: absNorm, root, rel }
}

function collectPathEntries(p) {
  let abs
  try {
    abs = fs.realpathSync(p)
  } catch {
    process.stderr.write(`路径不存在: ${p}\n`)
    return null
  }
  abs = toPosix(abs)
  const stat = fs.statSync(abs)
  if (stat.isDirectory()) {
    const displayBase = toPosix(p).replace(/\/+$/, '')
    const entries = []
    for (const file of scanDirFiles(abs)) {
      const relFromArg = path.posix.relative(abs, file)
      entries.push(makeEntry(displayBase + '/' + relFromArg, file))
    }
    return entries
  }
  if (stat.isFile()) {
    return [makeEntry(toPosix(p), abs)]
  }
  process.stderr.write(`路径不存在: ${p}\n`)
  return null
}

function scanDirFiles(dir) {
  const result = []
  const stack = [dir]
  while (stack.length) {
    const current = stack.pop()
    let dirents
    try {
      dirents = fs.readdirSync(current, { withFileTypes: true })
    } catch {
      continue
    }
    for (const d of dirents) {
      const full = toPosix(path.posix.join(toPosix(current), d.name))
      if (d.isDirectory()) {
        if (!SKIP_DIRS.has(d.name)) stack.push(full)
      } else if (d.isFile() && d.name.toLowerCase().endsWith('.vue')) {
        result.push(full)
      }
    }
  }
  result.sort()
  return result
}

function collectChangedEntries(paths) {
  const cwd = process.cwd()
  let gitRoot
  try {
    gitRoot = toPosix(execFileSync('git', ['-C', cwd, 'rev-parse', '--show-toplevel'], { encoding: 'utf8' }).trim())
  } catch {
    process.stderr.write('--changed 只能在 git 仓库内使用\n')
    return null
  }
  if (!gitRoot) {
    process.stderr.write('无法获取 git 仓库根目录\n')
    return null
  }

  let diffOut
  let otherOut
  try {
    diffOut = execFileSync('git', ['-C', gitRoot, '-c', 'core.quotepath=false', 'diff', '--name-only', 'HEAD'], { encoding: 'utf8' })
    otherOut = execFileSync('git', ['-C', gitRoot, '-c', 'core.quotepath=false', 'ls-files', '--others', '--exclude-standard'], { encoding: 'utf8' })
  } catch {
    process.stderr.write('git diff / ls-files 失败\n')
    return null
  }

  const changed = new Map()
  for (const line of (diffOut + '\n' + otherOut).split(/\r?\n/)) {
    const rel = toPosix(line.trim())
    if (!rel || rel.startsWith('.claude/')) continue
    if (!rel.toLowerCase().endsWith('.vue')) continue
    changed.set(rel, gitRoot + '/' + rel)
  }

  const filters = []
  for (const p of paths) {
    try {
      filters.push(toPosix(fs.realpathSync(p)).replace(/\/+$/, ''))
    } catch {
      // 不存在的过滤目录忽略
    }
  }

  const entries = []
  for (const [rel, abs] of changed) {
    if (!fs.existsSync(abs) || !fs.statSync(abs).isFile()) continue
    if (filters.length) {
      const absNorm = toPosix(abs)
      const keep = filters.some((f) => absNorm.toLowerCase() === f.toLowerCase() || absNorm.toLowerCase().startsWith(f.toLowerCase() + '/'))
      if (!keep) continue
    }
    const e = makeEntry(rel, abs)
    if (!isPageOrComponent(e.rel)) continue
    entries.push(e)
  }
  return entries
}

function isPageOrComponent(rel) {
  return /\.vue$/i.test(rel) && (rel.startsWith('pages/') || rel.startsWith('components/'))
}

function isPage(rel) {
  return /\.vue$/i.test(rel) && rel.startsWith('pages/')
}

function lineNumberAt(content, offset) {
  let n = 1
  const limit = Math.min(offset, content.length)
  for (let i = 0; i < limit; i++) {
    if (content.charCodeAt(i) === 10) n++
  }
  return n
}

function isFullCommentLine(line) {
  const t = line.trim()
  return t.startsWith('//') || t.startsWith('/*') || t.startsWith('*')
}

function isImportLine(line) {
  return /^\s*import\b/.test(line)
    || /\brequire\s*\(/.test(line)
    || /\bfrom\s+['"]/.test(line)
}

function isFrameworkClass(name) {
  return name.startsWith('diygw-') || FRAMEWORK_CLASSES.has(name)
}

function loadFile(abs) {
  try {
    return fs.readFileSync(abs, 'utf8')
  } catch {
    return ''
  }
}

/**
 * 取出某个标签块（script/style）的逐行列表，带原始行号。
 */
function blockLines(content, tag) {
  const re = new RegExp(`<${tag}\\b[^>]*>([\\s\\S]*?)<\\/${tag}>`, 'gi')
  const result = []
  let m
  while ((m = re.exec(content)) !== null) {
    const body = m[1]
    const bodyStart = m.index + m[0].length - body.length
    const baseLine = lineNumberAt(content, bodyStart)
    const lines = body.split(/\r?\n/)
    for (let i = 0; i < lines.length; i++) {
      result.push({ line: lines[i], lineNo: baseLine + i })
    }
  }
  return result
}

// ---------------------------------------------------------------------------
// 规则实现
// ---------------------------------------------------------------------------

function checkF01(entries) {
  const files = entries.filter((e) => isPageOrComponent(e.rel))
  const fails = []
  for (const e of files) {
    const content = loadFile(e.abs)
    content.split(/\r?\n/).forEach((line, idx) => {
      if (/\buni\.request\b/.test(line)) {
        fails.push([e.display, idx + 1, '不得直接调用 uni.request，统一经 common/api/client.js 出口'])
      }
    })
  }
  return { files, fails }
}

function extractStringLiterals(line) {
  const values = []
  const re = /(['"`])((?:\\.|(?!\1)[^\\])*?)\1/g
  let m
  while ((m = re.exec(line)) !== null) {
    values.push(m[2])
  }
  return values
}

function checkF02(entries) {
  const files = entries.filter((e) => isPageOrComponent(e.rel))
  const fails = []
  for (const e of files) {
    const content = loadFile(e.abs)
    content.split(/\r?\n/).forEach((line, idx) => {
      if (isFullCommentLine(line)) return
      if (isImportLine(line)) return
      const hit = extractStringLiterals(line).some((s) => s.includes('/api/'))
      if (hit) {
        fails.push([e.display, idx + 1, '不得出现 /api/ 字符串字面量，接口地址只写在 common/api/api.js'])
      }
    })
  }
  return { files, fails }
}

function stripStringLiterals(line) {
  return line.replace(/(['"`])(?:\\.|(?!\1)[^\\])*?\1/g, "''")
}

function lastSegment(ident) {
  const parts = String(ident).split('.')
  return parts[parts.length - 1].trim()
}

function isStatusIdent(ident) {
  return /status$/i.test(lastSegment(ident))
}

function checkF03(entries) {
  const files = entries.filter((e) => isPageOrComponent(e.rel))
  const fails = []
  const leftRe = /([A-Za-z_$][\w$]*(?:\s*\.\s*[A-Za-z_$][\w$]*)*)\s*(===|!==|==|!=)\s*(-?\d+)\b/g
  const rightRe = /(?<![\w$])(-?\d+)\s*(===|!==|==|!=)\s*([A-Za-z_$][\w$]*(?:\s*\.\s*[A-Za-z_$][\w$]*)*)/g
  for (const e of files) {
    const content = loadFile(e.abs)
    for (const { line, lineNo } of blockLines(content, 'script')) {
      if (isFullCommentLine(line)) continue
      const cleaned = stripStringLiterals(line)
      let hit = null
      let m
      leftRe.lastIndex = 0
      while ((m = leftRe.exec(cleaned)) !== null) {
        if (isStatusIdent(m[1])) {
          hit = m[0].trim()
          break
        }
      }
      if (!hit) {
        rightRe.lastIndex = 0
        while ((m = rightRe.exec(cleaned)) !== null) {
          if (isStatusIdent(m[3])) {
            hit = m[0].trim()
            break
          }
        }
      }
      if (hit) {
        fails.push([e.display, lineNo, `不得对 status 做数字比较（${hit}），改用 common/api/status.js 导出的常量`])
      }
    }
  }
  return { files, fails }
}

function checkF04(entries) {
  const files = entries.filter((e) => isPageOrComponent(e.rel))
  const fails = []
  const hundredRe = /(?:\*|\/)\s*100\b/
  const quantityRe = /(?:\*\s*(?:[A-Za-z_$][\w$]*\s*\.\s*)*quantity\b|\bquantity\s*\*)/i
  const toFixedRe = /\.toFixed\s*\(/
  for (const e of files) {
    const content = loadFile(e.abs)
    for (const { line, lineNo } of blockLines(content, 'script')) {
      if (isFullCommentLine(line)) continue
      const cleaned = stripStringLiterals(line)
      const reasons = []
      const hm = cleaned.match(hundredRe)
      if (hm) reasons.push(`${hm[0]} 换算`)
      const qm = cleaned.match(quantityRe)
      if (qm) reasons.push(`${qm[0].trim()} 数量计算`)
      if (toFixedRe.test(cleaned) && AMOUNT_WORD_RE.test(cleaned)) reasons.push('.toFixed( 金额格式化')
      if (reasons.length) {
        fails.push([e.display, lineNo, `不得在页面做业务计算（${reasons.join('、')}），放 common/models/`])
      }
    }
  }
  return { files, fails }
}

function checkF05(entries) {
  const files = entries.filter((e) => isPage(e.rel))
  const fails = []
  for (const e of files) {
    const base = path.posix.basename(e.rel)
    if (!F05_NAME_RE.test(base)) {
      fails.push([e.display, 1, `页面文件名必须短横线小写（^[a-z][a-z0-9-]*\\.vue$），当前为 ${base}`])
    }
  }
  return { files, fails }
}

function checkF06(entries) {
  const files = entries.filter((e) => isPageOrComponent(e.rel))
  const fails = []
  const seen = new Set()
  const report = (e, lineNo, name, where) => {
    if (!name || isFrameworkClass(name)) return
    if (CLASS_NAME_RE.test(name)) return
    const key = `${e.display}:${lineNo}:${name}`
    if (seen.has(key)) return
    seen.add(key)
    fails.push([e.display, lineNo, `${where}类名 ${name} 必须短横线小写（禁止 camelCase / 下划线）`])
  }

  for (const e of files) {
    const content = loadFile(e.abs)
    const lower = content.toLowerCase()

    // 1) 模板：静态 class 与 :class / v-bind:class
    const tplOpen = content.match(/<template\b[^>]*>/i)
    const tplCloseIdx = lower.lastIndexOf('</template>')
    if (tplOpen && tplCloseIdx > tplOpen.index) {
      const start = tplOpen.index + tplOpen[0].length
      const tpl = content.slice(start, tplCloseIdx)
      const baseLine = lineNumberAt(content, start)

      const staticRe = /(?<![\w:.-])class\s*=\s*(?:"([^"]*)"|'([^']*)')/g
      let m
      while ((m = staticRe.exec(tpl)) !== null) {
        const value = m[1] !== undefined ? m[1] : m[2]
        if (value.includes('{{') || value.includes('}}')) continue
        const lineNo = baseLine + (tpl.slice(0, m.index).match(/\n/g) || []).length
        for (const name of value.split(/\s+/)) {
          if (name) report(e, lineNo, name, '模板')
        }
      }

      const dynRe = /(?::|v-bind:)class\s*=\s*"([^"]*)"/g
      while ((m = dynRe.exec(tpl)) !== null) {
        const value = m[1]
        const lineNo = baseLine + (tpl.slice(0, m.index).match(/\n/g) || []).length
        const names = new Set()
        // 对象字面量键：'{ fooBar: x }' 或 "{ 'foo-bar': x }"
        const keyRe = /(['"])([^'"]+)\1\s*:|[{,]\s*([A-Za-z_$][\w$]*)\s*:/g
        let km
        while ((km = keyRe.exec(value)) !== null) {
          const n = km[2] !== undefined ? km[2] : km[3]
          if (n && !/\s/.test(n)) names.add(n)
        }
        // 三元/数组里的字符串字面量：:class="a ? 'fooBar' : 'x-y'"
        const strRe = /(['"])([A-Za-z_][\w-]*)\1/g
        let sm
        while ((sm = strRe.exec(value)) !== null) names.add(sm[2])
        for (const n of names) report(e, lineNo, n, '模板 :class ')
      }
    }

    // 2) <style> 选择器里的 .className
    const styleBlocks = blockLines(content, 'style')
    let inBlockComment = false
    for (const { line, lineNo } of styleBlocks) {
      let text = line
      if (inBlockComment) {
        const endIdx = text.indexOf('*/')
        if (endIdx === -1) continue
        text = text.slice(endIdx + 2)
        inBlockComment = false
      }
      text = text.replace(/\/\*[\s\S]*?\*\//g, '')
      const openIdx = text.indexOf('/*')
      if (openIdx !== -1) {
        text = text.slice(0, openIdx)
        inBlockComment = true
      }
      const trimmed = text.trim()
      if (trimmed.startsWith('//') || trimmed.startsWith('@')) continue
      text = text.replace(/url\([^)]*\)/g, '')
      const clsRe = /\.([A-Za-z_][\w-]*)/g
      let cm
      while ((cm = clsRe.exec(text)) !== null) {
        report(e, lineNo, cm[1], '样式')
      }
    }
  }
  return { files, fails }
}

const CHECKERS = {
  F01: checkF01,
  F02: checkF02,
  F03: checkF03,
  F04: checkF04,
  F05: checkF05,
  F06: checkF06,
}

function runChecker(entries) {
  let pass = 0
  let fail = 0
  for (const rule of RULES) {
    const { files, fails } = CHECKERS[rule](entries)
    fails.sort((a, b) => (a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : a[1] - b[1]))
    if (fails.length) {
      for (const f of fails) {
        process.stdout.write(`FAIL ${rule} ${f[0]}:${f[1]} ${f[2]}\n`)
        fail++
      }
    } else {
      const loc = files.length ? `${files[0].display}:1` : '-:0'
      process.stdout.write(`PASS ${rule} ${loc} 通过（检查 ${files.length} 个文件）\n`)
      pass++
    }
  }
  process.stdout.write(`${pass} pass, ${fail} fail\n`)
  return fail > 0 ? 1 : 0
}

process.exitCode = main(process.argv)

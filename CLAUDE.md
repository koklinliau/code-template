# CLAUDE.md

## 这是什么仓库

`code-template` 是 AI 编码样板仓库：放能跑的最小样板、可执行的规范检查脚本和复审清单，供新项目开工、加新模块、修 AI 旧代码时照抄与核对。样板仓库只放示范代码与规范，不放任何真实业务项目代码。

## 目录

- `backend-webman/`：PHP webman + think-orm 后端样板，含公共层、示范模块 `notice` / `ticket`、SQLite 纯逻辑测试、`sql_version/` DDL、`docs/DB_SCHEMA-*.md`、`README.md`（写法规范与反面例子）。写后端代码前先读 `backend-webman/README.md`。
- `checks/`：后端/前端规范检查脚本、反面样例、`checks/REVIEW_CHECKLIST.md`（规则 ID 与人工复审项）。（`checks/` 由后续任务落地，落地后生效）根 README 由后续任务补全后以其为准。

## 改样板代码后的必跑命令

在仓库根目录执行：

```bash
# 1. 后端样板测试（在 backend-webman 下跑；必须全部 passed，0 failed）
cd backend-webman && php tests/run.php

# 2. 后端规范检查（回到仓库根目录；必须退出 0 且没有 FAIL 行；checks/ 由后续任务落地，落地后生效）
cd .. && php checks/check-backend.php backend-webman
```

任何一条不通过都不算完成。检查脚本用法（`checks/` 由后续任务落地，落地后生效）：

```bash
php checks/check-backend.php <目录或文件>... [--changed]
# --changed：只扫 git 改动文件（git diff --name-only HEAD + 未跟踪的 .php / sql_version/*.sql）
```

检查脚本自测（`checks/` 由后续任务落地，落地后生效；确认坏样例能命中 B01–B10、样板本身 0 FAIL）：

```bash
bash checks/test-check-backend.sh
# 通过时输出：check-backend self-test OK
```

规则说明、正面/反面判断和人工复审项见 `checks/REVIEW_CHECKLIST.md`；后端写法以 `backend-webman/README.md` 的 8 节为准。

## 样板码硬规则

- 路径、类名、配置键、状态码以 `backend-webman/README.md` 与真实代码为准，写文档前先 `grep` 核对，不凭印象写。
- 后端业务代码照 `backend-webman/README.md` 第 2–7 节写：控制器 `FIELDS_*` 白名单 + `Validate::check`、状态码走 `config('status.xxx')`、限额走 `config('<模块>.manipulate.xxx')`、业务层不拼响应 JSON、模型枚举/JSON 走访问器。
- 改表结构要同时改 `sql_version/vN_xxx.sql`、`docs/DB_SCHEMA-<模块>.md`、`tests/fixtures/schema.sqlite.sql` 并补测试。
- 不要在 `webman` 里用 `echo` / `exit` / `die` 输出响应；控制器只 `return Response::success(...)` 或抛 `throwExceptionMsg(...)`。
- 提交只包含本任务改动的文件；`.claude/`（含 `knowledge-graph.md`）由 hook 生成，永不提交（提交时排除，例如 `git add -A -- . ':!.claude'`）。

# code-template

AI 编码样板仓库：放能跑的最小样板、可执行的规范检查脚本和复审清单。新项目开工、给已有项目加新模块、修 AI 写歪的旧代码时，照这里的目录结构抄，写完用检查脚本和复审清单核对一遍。

本仓库只放示范代码与规范，不放任何真实业务项目代码。

## 目录说明

```
code-template/
├── backend-webman/       # PHP webman + think-orm 后端样板（能跑测试）
├── backend-thinkphp/     # 同一套写法的 ThinkPHP 8 对照样板（只做代码对照）
├── frontend-uniapp/      # uni-app（Vue 3）前端样板
├── checks/               # 规范检查脚本、反面样例、自测脚本、AI 复审清单
├── CLAUDE.md             # 给 AI 在本仓库内干活时的说明
└── README.md             # 本文件
```

### backend-webman/

能跑的最小 webman 后端样板，含：

- 公共层：`app/common/lib/`（`Response` 统一响应、`Validate` 校验入口、`Page` 分页归一化）、`app/common/validate/BaseValidate.php`（验证器基类）、`app/common/business/BaseBusiness.php`、`app/exception/Http.php`（业务异常渲染）、`app/functions.php`（`translate` / `multiLang` / `safeJsonEncode` / `throwExceptionMsg`）。
- 两个示范模块：公告 `notice`（增删改查 + 封面上传）和工单 `ticket`（状态机 + 历史记录 + 工厂）。
- 配置三件套：`config/status.php`（响应状态码）、`config/system.php`（枚举 int ↔ 词映射）、`config/<模块>/manipulate.php`（限额与分页默认值，`notice` 还示范了 `app/notice/config/manipulate.php` 覆盖并手动合并）。
- 数据库与文档：`sql_version/v1_init.sql`（版本化 DDL）、`docs/DB_SCHEMA-公告与工单.md`（表结构、索引、状态码与 config 对照）、`docs/SKU与权限.md`（SKU 与权限专章，见下文）。
- 测试：`tests/run.php` 逐个跑 `tests/*_test.php`，默认用 SQLite 夹具库，不连 MySQL、不启服务。
- `README.md`：目录表（每个文件放什么、不放什么）、新增模块照抄顺序、配置三件套逻辑、模型访问器 / 工厂 / 状态机写法、反面例子（错误 vs 正确）、本地运行与测试。**写后端代码前先读它。**

### backend-thinkphp/

把 `backend-webman` 的公告模块按 ThinkPHP 8 改写的对照版：同名类、同方法签名、同接口路径、同响应格式，只在框架适配处不同（请求/Session/上传对象、异常载体、路由写法、配置加载、模型目录）。

注意：这个目录没有在真实运行的 ThinkPHP 项目里启动或跑测试，只做了 `php -l` 语法检查和对照本机已有 ThinkPHP 8.1.4 项目的 vendor 源码确认；差异点列在 `backend-thinkphp/README.md` 第 4 节「待用户确认」。`checks/check-backend.php` 只适用于 webman 项目，**不要对 ThinkPHP 代码运行**（脚本按 webman 的 `config/<模块>/manipulate.php` 找配置，对 `backend-thinkphp` 硬跑会误报 B09）；ThinkPHP 项目按 `checks/REVIEW_CHECKLIST.md` 人工复核。

### frontend-uniapp/

uni-app（Vue 3）前端样板，公告列表 / 详情 / 新建编辑表单，对接 `backend-webman` 的 `notice` 模块：

- `pages/notice/`：三个页面，只做展示和事件转发。
- `components/notice-card.vue`：列表卡片组件，只收 props、发事件。
- `common/api/`：`client.js`（唯一 `uni.request` / `uni.uploadFile` 出口）、`api.js`（接口地址只写这里）、`status.js`（状态码常量）。
- `common/models/notice.js`：状态归一化/文案、提交字段白名单等纯函数。
- `common/data/`（mock 数据）、`common/i18n/`（文案）、旧公共层（原样拷贝的 `Auth.js` / `Session.js` / `Page.js` / `ServiceBase.js` 等，哪些继续用、哪些新代码不要用见 `frontend-uniapp/README.md`）。
- `README.md`：目录结构、新增页面照抄顺序、分层规则、后端核对结果、旧公共层来源。**写前端代码前先读它。**

注意：本样板没有在 HBuilderX / 真机上运行过，只做了静态核对；首次接入请用 HBuilderX 打开 `frontend-uniapp` 目录运行 H5 或 App 确认。

### checks/

- `check-backend.php`：后端规范检查脚本（规则 `B01`–`B10`），纯 PHP 单文件，无 composer 依赖。
- `check-frontend.mjs`：前端规范检查脚本（规则 `F01`–`F06`），纯 Node 内置模块，无第三方依赖。
- `fixtures/`：反面样例（`bad/`，每条规则至少命中一条 FAIL）和正面样例（`good/`，安全写法，必须 0 FAIL）。
- `test-check-backend.sh`、`test-check-frontend.sh`：检查脚本自测：坏样例必须命中对应规则并退出 1，正面样例和样板目录必须 0 FAIL 且退出 0，`--changed` 在非 git 目录必须退出 2。
- `REVIEW_CHECKLIST.md`：AI 复审清单，三张表（后端 `B01`–`B10`、数据库规范十条、前端 `F01`–`F06`）+ 人工复审项（权限判断不写死角色 id、SKU 组合不手拼字符串、业务层不拼响应 JSON、限额数字写死等）。

## 怎么跑测试与检查

以下命令在仓库根目录（`code-template/`）执行；需要本机有 PHP 和 Node。

```bash
# 1. 后端样板测试（先进入 backend-webman）
cd backend-webman && php tests/run.php && cd ..
# 输出最后一行：27 passed, 0 failed；退出码 0
# 当前 PHP 没启用 pdo_sqlite 时脚本会自动用 php -d extension=pdo_sqlite 重跑自身；仍不可用会直接报错退出

# 2. 后端规范检查（样板本身必须 0 FAIL）
php checks/check-backend.php backend-webman
# 输出 10 行 PASS + 最后一行：10 pass, 0 fail；退出码 0

# 3. 前端规范检查（样板本身必须 0 FAIL）
node checks/check-frontend.mjs frontend-uniapp
# 输出 6 行 PASS + 最后一行：6 pass, 0 fail；退出码 0

# 4. 检查脚本自测（确认坏样例真的能被抓出来、好样例不误报）
bash checks/test-check-backend.sh     # 最后一行：check-backend self-test OK
bash checks/test-check-frontend.sh    # 最后一行：check-frontend self-test OK
```

任何一条不通过都不算完成：后端测试必须全部 passed，检查脚本必须退出 0 且没有 FAIL 行。

## 检查脚本用法

两个脚本命令行形状一致：

```bash
php checks/check-backend.php <目录或文件>... [--changed]
node checks/check-frontend.mjs <目录>... [--changed]
```

- **指定目录或文件**：可以给一个或多个，只扫给定路径下的目标文件。后端脚本扫 `.php` 和 `sql_version/*.sql`，前端脚本扫 `.vue`（只看 `pages/`、`components/` 下的）。典型用法是只扫本次任务的模块目录：
  ```bash
  php checks/check-backend.php backend-webman/app/notice backend-webman/app/model/mysql/Notice backend-webman/sql_version
  node checks/check-frontend.mjs frontend-uniapp/pages/notice
  ```
- **`--changed`**：只扫 git 仓库里的改动文件（`git diff --name-only HEAD` 加未跟踪文件），可同时给目录或文件参数做过滤。适合 orderbook、RecenTours 这类旧代码很多的大项目——不要全仓扫，只扫本次改动：
  ```bash
  php checks/check-backend.php --changed
  php checks/check-backend.php backend-webman/app/notice --changed
  node checks/check-frontend.mjs --changed
  ```
  `--changed` 必须在 git 仓库内运行，**在非 git 目录运行会打印报错并退出 2**。
- **输出格式**：每行 `PASS|FAIL <规则ID> <文件>:<行号> <说明>`，最后一行 `N pass, M fail`。一条规则只要有 FAIL 就逐条列出，没有 FAIL 则输出一行 `PASS <规则ID> ... 通过（检查 N 个文件）`。
- **退出码**：`0` 全部通过；`1` 有 FAIL；`2` 用法错误（没给路径、路径不存在、或 `--changed` 不在 git 仓库里）。
- **自动跳过目录**：后端跳过 `.git` / `vendor` / `runtime` / `node_modules` / `.claude`；前端跳过 `.git` / `node_modules` / `dist` / `unpackage` / `uni_modules` / `.claude`。
- **不适用于 ThinkPHP**：后端脚本只适用于 webman 样板结构（`app/<模块>/controller`、`validate`、`business`、`model/mysql`、`sql_version/*.sql`）。ThinkPHP 项目不要运行它（配置加载方式不同，硬跑会误报 B09），按 `checks/REVIEW_CHECKLIST.md` 逐项人工复核；前端脚本对 webman / ThinkPHP 项目通用。

检查脚本能抓到的按规则 ID 看 `checks/REVIEW_CHECKLIST.md`；脚本抓不到的（权限写死角色 id、SKU 手拼字符串、业务层拼 JSON、限额数字写死、README 目录清单是否同步等）按该文件「人工复审项」逐条看代码。

## 三个场合怎么用

### 1. 新项目开工

1. 后端照 `backend-webman/` 的结构搭：公共层（`app/common/lib/`、`app/common/validate/BaseValidate.php`、`app/common/business/BaseBusiness.php`、`app/exception/Http.php`、`app/functions.php`）原样带走；配置三件套（`config/status.php`、`config/system.php`、`config/<模块>/app.php` + `manipulate.php`）照建；路由、控制器、验证器、业务、模型照 `notice` / `ticket` 抄；`tests/` 的纯逻辑测试脚手架一起带走；数据库从 `sql_version/v1_init.sql` 的写法开始。
2. 前端照 `frontend-uniapp/` 的分层搭：`common/api/`（`client.js` 出口 + `api.js` 地址集中 + `status.js` 常量）、`common/models/`（业务计算）、`common/data/`（mock）、`common/i18n/`，页面只做展示和事件转发。
3. 先读三个目录各自的 `README.md`；`checks/` 可以整个复制进新项目，或在原仓库按路径调用。**不要另起一套写法**。
4. 第一个模块写完：后端测试全过 + 检查脚本 `0 FAIL`，再按 `checks/REVIEW_CHECKLIST.md` 逐条复核。

ThinkPHP 项目请看 `backend-thinkphp/README.md` 的逐项对照，并确认第 4 节里尚未拍板的差异点。

### 2. 给已有项目加新模块

- 后端照 `backend-webman/README.md` 第 2 节「新增一个模块的照抄顺序」：DDL（`sql_version/vN_xxx.sql`）→ `docs/DB_SCHEMA-<模块>.md` → 枚举与配置（`config/system.php`、`config/<模块>/app.php`、`config/<模块>/manipulate.php`，需要覆盖时加 `app/<模块>/config/manipulate.php` 并在默认配置里手动合并）→ 路由（并加进 `config/route.php` 的 `$app_list`）→ 控制器（`FIELDS_*` 白名单 + `Validate::check`）→ 验证器 → 业务类 → 模型（访问器 / `addHistory`）→ 测试夹具与用例。
- 前端照 `frontend-uniapp/README.md` 的「新增页面照抄顺序」：`common/api/api.js` 加接口 → `common/models/<模块>.js` 加纯函数 → `common/i18n/zh-CN.js` 加文案 → `common/data/<模块>.js` 加 mock → `components/` 加组件 → `pages/` 加页面并注册 `pages.json`（文件名短横线小写）。
- 完成后跑检查脚本（只扫本次模块目录，旧项目别全仓扫）：
  ```bash
  php checks/check-backend.php <本次模块的 controller/validate/business/model 目录> <sql_version 目录>
  node checks/check-frontend.mjs <本次页面与组件目录>
  ```
  有 FAIL 不算完成；再按 `checks/REVIEW_CHECKLIST.md` 的人工复审项过一遍。

### 3. 修 AI 写歪的旧代码

1. 先用检查脚本圈出问题（大项目只扫本次要修的模块目录，或用 `--changed` 只扫改动文件）：
   ```bash
   php checks/check-backend.php <要修的模块目录>
   # 或只扫改动：php checks/check-backend.php --changed
   node checks/check-frontend.mjs <要修的页面目录>
   ```
2. 对着 `checks/REVIEW_CHECKLIST.md` 逐条看：脚本规则按 FAIL 行定位；人工复审项看代码（权限写死角色 id、SKU 手拼字符串、业务层拼 JSON、限额数字写死、README 目录清单）。
3. 照着 `backend-webman/README.md` 第 7 节「反面例子（错误 vs 正确）」和 `frontend-uniapp/README.md` 的分层规则改；数据库问题对照 `checks/REVIEW_CHECKLIST.md` 第二张表和 `backend-webman/docs/DB_SCHEMA-公告与工单.md`。
4. 改完再跑一遍检查脚本和对应测试，确认 0 FAIL、测试全过；不要为了消 FAIL 而绕过规则（比如把请求参数改个名躲 B02、把接口地址拆字符串躲 F02）。

## SKU 与权限专章

入口：`backend-webman/docs/SKU与权限.md`。

- 权限部分：MariaDB 三张表（`role` / `role_permission_relation` / `permission` 或简化版）作为权威数据、file / MariaDB / Redis 三种缓存层任选（默认直接查 MariaDB）、统一权限判断入口、菜单与按钮权限按 `parent_code` 组装树，以及与 orderbook 真实路径的对照和检查规则。
- SKU 部分：维度表 / 值表 / 组合明细表的表结构、模型访问器节选、业务层在事务内组装组合（不拼字符串当 key）、与 orderbook 真实路径的对照和检查规则。
- 文末有「静态规则 vs 人工复审」快速对照表。

数据库规范十条见 `checks/REVIEW_CHECKLIST.md` 第二张表；样板建表语句在 `backend-webman/sql_version/v1_init.sql`，表结构说明在 `backend-webman/docs/DB_SCHEMA-公告与工单.md`。

## 规则接入

本仓库的规范已接入全局规则与标准团队，接入文件清单：

- `C:\Users\koklin\.claude\CLAUDE.md`：新增「编码样板（新项目 / 新模块 / 修 AI 代码必读）」一节（触发条件、先读样板文件、照结构写、完成前跑检查脚本 0 FAIL、规范正文位置）；并修正共享规范索引里的份数与名称。
- `C:\Users\koklin\.claude\agents\标准团队\共享规范\编码样板规范.md`：规范正文（三个使用场合、各端必读文件清单、加一个模块的固定清单、检查命令与 `--changed`、复审清单入口）。
- 标准团队五个 agent 定义各加了编码样板条款：
  - `backend-architect_webman.md`：开工必读编码样板规范，完成前跑后端检查脚本 `php checks/check-backend.php` 并贴输出；前端检查脚本照常跑。
  - `backend-architect_thinkphp.md`：开工必读编码样板规范，完成前按 `checks/REVIEW_CHECKLIST.md` 人工复核（后端检查脚本只适配 webman，不要对 ThinkPHP 运行）；前端检查脚本照常跑。
  - `frontend-developer.md`：必读清单加编码样板规范，自查清单加前端检查脚本 0 FAIL。
  - `code-reviewer.md`：Blockers 加按规范与 `checks/REVIEW_CHECKLIST.md` 复核、对应检查脚本必须 0 FAIL。
  - `reality-checker.md`：三层验收与 READY 判决条件加编码样板复核与检查脚本 0 FAIL 取证。
- `C:\Users\koklin\.claude\skills\standard-team\SKILL.md`：共享规范索引表新增 `共享规范/编码样板规范.md` 一行。
- `backend-webman/docs/SKU与权限.md`：开头说明里的过时括注「脚本尚未落地」改为已落地说明，人工复审项指向 `checks/REVIEW_CHECKLIST.md`。

各项目自己的 `CLAUDE.md` 未改动。

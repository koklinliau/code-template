# frontend-uniapp

uni-app（Vue 3）前端样板：公告列表 / 详情 / 新建编辑表单，对接 `backend-webman` 的 `notice` 模块（接口前缀 `/notice/api/notice/`）。

> 说明：本样板**未在 HBuilderX / 真机上运行过**，只做了静态核对（grep 规则 + `node --check` 语法检查）。首次接入请用 HBuilderX 打开 `frontend-uniapp` 目录运行 H5 或 App 确认。

## 目录结构

```
frontend-uniapp/
├── pages.json / manifest.json / main.js / App.vue / package.json
├── siteinfo.js                  # 最小站点配置（旧 Session/ServiceBase 依赖的 appid/basePath）
├── pages/notice/
│   ├── list.vue                 # 公告列表：分页、关键词搜索、跳详情/新建
│   ├── detail.vue               # 公告详情：状态文案、编辑/删除（删除前 showModal 确认）
│   └── edit.vue                 # 新建/编辑表单：必填校验、选图上传封面
├── components/
│   └── notice-card.vue          # 列表卡片组件（只展示 + 发出 open-detail 事件）
├── common/
│   ├── api/
│   │   ├── client.js            # 唯一 uni.request / uni.uploadFile 出口（baseUrl、token、状态码、toast）
│   │   ├── api.js               # noticeApi：接口地址只写在这里
│   │   └── status.js            # CODE_* 与大写常量 NOTICE_STATUS / NOTICE_STATUS_TEXT
│   ├── service/
│   │   └── notice.js            # 页面统一入口：转发导出 noticeApi / NOTICE_STATUS（避免页面出现 /api/ 路径片段）
│   ├── models/
│   │   └── notice.js            # 状态归一化/文案、提交字段白名单、封面地址拼接
│   ├── data/
│   │   └── notice.js            # mock 数据（接口失败时回退预览用）
│   ├── i18n/
│   │   └── zh-CN.js             # 简体中文文案
│   ├── Auth.js                  # 旧公共层（原样拷贝）
│   ├── Session.js               # 旧公共层（原样拷贝）
│   ├── Page.js                  # 旧公共层（原样拷贝）
│   ├── ServiceBase.js           # 旧公共层（原样拷贝）
│   └── Validate.js / Login.js / Pay.js  # Page.js 的依赖，一并原样拷贝
```

## 新增页面照抄顺序

1. **`common/api/api.js`**：加接口函数（地址、method、参数名按后端控制器白名单）。需要上传就在 `client.js` 已有 `uploadFile` 基础上加函数。
2. **`common/models/<模块>.js`**：加纯函数（状态转文案、字段白名单、金额/数量/时间等计算）。页面的 `computed` 只调这里。
3. **`common/i18n/zh-CN.js`**：加页面文案。
4. **`common/data/<模块>.js`**：加 mock 数据（形状与后端返回一致）。
5. **`components/<组件名>.vue`**：只收 props、发 `$emit`，不发请求。
6. **`pages/<模块>/<页面>.vue`**：只做展示和事件转发；在 `pages.json` 注册页面（文件名短横线小写）。

## 分层规则（页面只做展示和事件转发）

- **请求只走 `api.js`**：页面/组件里不出现 `uni.request`、`uni.uploadFile`，也不出现 `/api/` 或 `/notice/api/` 这类接口路径字面量。页面从 `common/service/notice.js` 取 `noticeApi`（该文件只做转发导出，真正的实现在 `common/api/`），这样页面源码里连 import 路径都不会命中 `/api/` 片段。
- **业务计算只放 `models/`**：页面不写状态数字比较（用 `NOTICE_STATUS` 常量和 `isOnline()`）、不写金额/数量换算。
- **mock 数据在 `data/`**：`list.vue` / `detail.vue` 在接口 reject 时回退到 mock 便于无后端预览；接真实项目后删掉 `catch` 里的回退即可。
- **类名**：沿用 `diygw-*`、`flex`、`diygw-col-*` 等框架类；新类名一律短横线小写（如 `notice-card`、`notice-title`、`notice-actions`），不用下划线、不用 camelCase。

## client.js 与旧公共层的衔接

- **`Session.js`（保留并使用）**：`client.js` 用 `Session.getToken()` 取 token 写进 `Authorization` 头；未登录（`-1`）时调 `Session.clearUser()`。token 存储 key 为 `session_com_<siteinfo.appid>_user_session`，`siteinfo.js` 的 `appid` 要与旧项目保持一致，否则读不到旧登录态。
- **`Auth.js`（保留）**：权限判断工具（`Auth.auth()` / `Auth.role()`），样板页面未用到，旧页面可继续用。
- **`ServiceBase.js`（保留，不再用于新接口）**：老请求基类，默认 `application/x-www-form-urlencoded`、遇到 401 会 `reLaunch` 到 `getApp().globalData.homePage`、`setUrl` 拼接 `basePath + $$prefix + url`，与公告接口的 JSON 协议/错误提示不一致；新接口统一走 `client.js`。
- **`Page.js` / `Validate.js` / `Login.js` / `Pay.js`（保留，不再用于新页面）**：diygw 旧页面混入（弹窗/登录/支付/图片上传）。新页面用 Vue 3 Options API 自己写事件方法，不挂 `main.js` 全局混入。
- **`siteinfo.js`（新增，非拷贝）**：旧 `Session.js` / `ServiceBase.js` 都 `import __config from '../siteinfo'`，为了让原样拷贝的文件能编译，补了最小配置；`basePath` / `fileBasePath` 改成实际后端域名。

## 后端核对结果（backend-webman 真实代码）

| 项目 | 后端事实 | 前端处理 |
|---|---|---|
| 路由前缀 | `app/notice/route/notice.php`：`Route::group('/notice/api')` + `/notice/list`、`/detail`、`/create`、`/update`、`/delete`、`/upload-cover`，全部 POST | `api.js` 常量 `NOTICE_PREFIX = '/notice/api/notice'` |
| 响应形状 | `Response::success($msg, $data)` → `{ msg, status: 1, data }`；create 的 `data = { id }`；update/delete 的 `data = []` | `client.js` 成功时 resolve `body.data`，失败 toast 并 reject `{ status, msg, data }` |
| 状态码 | `config/status.php`：`success=1`、`error=0`、`not_login=-1`、`no_permission=-2`、`state_conflict=-10`、`system_error=-99`；公告模块目前只用 `0` / `1` | `status.js` 的 `CODE_SUCCESS/CODE_NOT_LOGIN/CODE_NO_PERMISSION/CODE_STATE_CONFLICT` 与后端一致（另加 `CODE_ERROR/CODE_SYSTEM_ERROR`） |
| 新增白名单 | `Notice::FIELDS_CREATE = ['title','content','status','sort']`，但 `NoticeService::create()` 忽略传入 status **固定写入 1（在线）**，`cover` 固定 `[]` | `buildCreatePayload` 保留白名单字段；新建页不提供状态选择（提示“新建默认在线”），保存后跳到编辑页 |
| 编辑白名单 | `Notice::FIELDS_UPDATE = ['id','title','content','status','sort']`；空值不更新 | `buildUpdatePayload` 只用白名单字段；状态用 picker 选 `NOTICE_STATUS` 常量 |
| 列表参数 | `FIELDS_LIST = ['page','page_size','status','keyword']`，`status` 校验规则 `in:1,2`（整数） | 列表接口只传 `page` / `page_size` / `keyword`；筛选若加状态必须传整数常量 |
| 详情/删除参数 | `id`（integer > 0） | `api.js` 里 `Number(id)` |
| **status 返回** | 模型访问器 `Notice::getStatusAttr()` 把 status 转成可读词 `online` / `offline`，`formatRow` 用 `$row->status` 覆盖，所以**列表/详情返回的 `status` 是字符串 `online`/`offline`** | `NOTICE_STATUS = { ONLINE: 1, OFFLINE: 2 }` 是写入/筛选枚举；`models/notice.js` 的 `normalizeStatus` 同时接受词和整数，`isOnline/formatNoticeStatus` 基于归一化结果 |
| 封面上传 | `$request->file('cover')` + 参数 `id`（必须已存在公告）；`config('notice.manipulate.cover')`：`max_count` 被 `app/notice/config/manipulate.php` 覆盖为 3、`max_size` 2MB、`allow_ext` jpg/jpeg/png/webp；返回 `{ cover: [文件名] }`，落盘 `public/uploads/notice/` | `uploadCover(id, filePath)` 用 `uploadFile` 字段名 `cover`、`formData: { id }`；新建页未保存前提示先保存；封面地址 `fileBasePath + /uploads/notice/<文件名>` |
| 校验文案 | 标题去空白非空、最长 100；content 必填；`sort` 整数 ≥ 0 | `edit.vue` 的 blur + 提交校验与必填星号、红框、红字提示 |

### 与任务书不一致 / 已补的事项

1. **`status` 返回类型**：任务书约定 `NOTICE_STATUS = { ONLINE: 1, OFFLINE: 2 }` 且 `formatNoticeList` 状态码转文案；但后端真实返回是字符串 `online` / `offline`（模型访问器所致）。前端保留任务书常量，同时在 `models/notice.js` 做词/整数双向归一化，两种形状都能正确显示和提交。
2. **拷贝的旧公共层多了依赖文件**：`Page.js` 顶部 `import Validate/Login/Pay`，`Session.js` / `ServiceBase.js` import `../siteinfo`；为保证原样拷贝的四个文件能解析，额外原样拷贝了 `common/Validate.js`、`common/Login.js`、`common/Pay.js`，并新写了最小 `siteinfo.js`。
3. **`uploadCover` 必须先有公告 id**：后端 `uploadCover` 先按 `id` 查公告，所以新建页不能在保存前上传封面；保存成功后自动跳转到 `edit?id=<新id>`，再选封面。

## 旧公共层来源

- 来源：`d:\backup\uniapp\ordering\new-webuser`，分支 `new-webuser`（HEAD `c721b31`）
- 原样拷贝（未改任何字节）：`common/Auth.js`、`common/Session.js`、`common/Page.js`、`common/ServiceBase.js`，以及 Page.js 的依赖 `common/Validate.js`、`common/Login.js`、`common/Pay.js`
- 保留但新代码不要再用：`Page.js`（旧页面混入）、`Validate.js`（旧表单校验）、`Login.js` / `Pay.js`（旧登录/支付）、`ServiceBase.js`（旧请求基类）
- 保留且新代码继续用：`Session.js`（token / 用户信息存储）、`Auth.js`（权限判断，按需）

## 子路径部署 / 域名配置

- H5 构建时 `client.js` 优先用 `import.meta.env.VITE_API_BASE`（可为 `/your-app` 这类子路径前缀；本地开发留空走代理）；
- 非 H5（App / 小程序）或未配置 `VITE_API_BASE` 时，用 `uni.setStorageSync('basePath', 'https://域名')`（与旧 `ServiceBase` 约定一致），否则回退 `siteinfo.basePath`；
- 封面图地址取自 `siteinfo.fileBasePath`，部署到子路径时按实际静态资源前缀填写。

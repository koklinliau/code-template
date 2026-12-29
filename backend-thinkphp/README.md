# backend-thinkphp 对照样板（ThinkPHP 8 版公告模块）

> **说明：本样板未在真实运行的 ThinkPHP 项目中启动/跑测试，只做了 `php -l` 语法检查；框架 API 行为对照本机已有 ThinkPHP 8.1.4 项目的 vendor 源码（`topthink/framework` 8.1.4、`topthink/think-validate` 3.0.7、`topthink/think-orm` 4.0.51，只读核对，未实际发请求）确认，**差异点仍待用户过目**（见文末「待用户确认」）。

本目录是 `backend-webman/` 中 Task 3 公告模块（`notice`）的 ThinkPHP 8 改写版：**同名类、同方法签名、同接口路径、同响应格式**，只在框架适配处不同。用来回答「同一套写法搬到 ThinkPHP 8 要改哪几行」。

---

## 1. 目录映射（webman → ThinkPHP 8）

| webman 路径 | ThinkPHP 8 路径 | 说明 |
|---|---|---|
| `app/notice/controller/Notice.php` | `app/notice/controller/Notice.php` | 同名同命名空间；`support\Request` → `think\Request` |
| `app/notice/validate/NoticeValidate.php` | `app/notice/validate/NoticeValidate.php` | 同名同命名空间，代码完全一样 |
| `app/notice/business/NoticeService.php` | `app/notice/business/NoticeService.php` | 只有模型 import 变了 |
| `app/model/mysql/Notice/Notice.php` | `app/model/Notice.php` | ThinkPHP 单应用默认模型目录是 `app/model/`，命名空间 `app\model` |
| `app/common/lib/Response.php` | `app/common/lib/Response.php` | 同名同命名空间；返回类型与 `json()` 用法不同 |
| `app/common/lib/Validate.php` | `app/common/lib/Validate.php` | 同名同命名空间，代码完全一样 |
| `app/common/lib/Page.php` | `app/common/lib/Page.php` | 同名同命名空间，代码完全一样 |
| `app/common/validate/BaseValidate.php` | `app/common/validate/BaseValidate.php` | 父类由 `yzh52521\validate\Validate` 改为 `think\Validate` |
| `app/common/business/BaseBusiness.php` | `app/common/business/BaseBusiness.php` | 同名同命名空间，代码完全一样 |
| `app/functions.php`（`config/autoload.php` 的 `files` 注册） | `app/common.php`（框架自动 include） | 全局函数文件名与加载方式不同 |
| `app/exception/Http.php`（异常渲染 `Http::render()`） | 不使用单独异常类；`app/common.php` 的 `throwExceptionMsg()` 直接抛 `think\exception\HttpResponseException` | 失败响应由框架 `think\exception\Handle::render()` 原样输出；如需统一处理 404/500，再建 `app/ExceptionHandle.php` 继承 `think\exception\Handle`（见 §2.3） |
| `app/notice/route/notice.php` + `config/route.php` 的 `$app_list` | `route/app.php` | ThinkPHP 自动加载 `route/*.php`，无需手工列模块 |
| `config/status.php` | `config/status.php` | 内容完全一样 |
| `config/system.php` | `config/system.php` | 内容完全一样 |
| `config/notice/manipulate.php` + `config/notice/app.php` + `app/notice/config/manipulate.php` | `config/notice.php` | ThinkPHP 是单文件配置：`return ['manipulate' => [...]]`，读取路径不变 |
| `public/uploads/notice/` | `public/uploads/notice/` | 一样（`public_path('uploads/notice')` 两边都有） |
| `tests/`（SQLite 纯逻辑测试） | 本样板未建 | 本次只做代码对照；测试待用户确认后再移植 |

---

## 2. 逐项对照：一样 / 不一样

### 2.1 总表

| 项 | webman 版 | ThinkPHP 8 版 | 结论 |
|---|---|---|---|
| 控制器 FIELDS_* 白名单 + `array_intersect_key` | 有 | 有 | **一样** |
| `Validate::check($data, $validate, 'scene')` 调用方式 | 有 | 有（包装类不变） | **一样** |
| 验证器 `$rule` / `$scene` 定义、`scene($name)->check($data)`、`getError()` | yzh52521 版 | think\Validate 版 | **基本一样**，细节见 §2.2 |
| 响应外壳 `{msg, status, data}`、`status=1` 成功 | `Response::success / error` | `Response::success / error` | **一样**（返回类型不同，见 §2.3） |
| 业务失败走 `throwExceptionMsg()` | 抛 `app\exception\Http` | 抛 `think\exception\HttpResponseException` | **不一样**（异常载体不同，见 §2.3） |
| 配置读取写法 `config('status.xxx')` / `config('system.notice.status')` / `config('notice.manipulate.xxx')` | 相同 | 相同 | **一样**（文件组织不同，见 §2.4） |
| 路由 URL 路径 `/notice/api/notice/list` 等 6 个 POST 接口 | 相同 | 相同 | **一样**（定义位置与写法不同，见 §2.5） |
| 全局函数 `translate` / `multiLang` / `safeJsonEncode` / `throwExceptionMsg` | `app/functions.php` | `app/common.php` | 函数名与签名**一样**，文件与加载方式**不一样** |
| 模型：`$table`、`getXxxAttr` / `setXxxAttr`、`getCoverAttr` / `setCoverAttr`、`$append`、`getRemovedAttr` | topthink/think-orm v4 | topthink/think-orm v4（同一个包） | **一样**（命名空间与目录不同，见 §2.7） |
| 模型 `__set` 覆盖（赋值后立刻读能拿到转换值） | 需要 | 同样需要 | **一样**（v4 源码 `set()` 赋值时不调修改器） |
| 业务层不拼响应、只返回数组/id 或抛错；控制器 `return Response::success(...)` | 有 | 有 | **一样** |
| Session 取 `shop_id` / `operator_id` | `$request->session()->get(...)` | `Session::get(...)`（需 SessionInit 中间件） | **不一样**（写法 + 中间件要求，见 §2.8） |
| 上传文件对象 | `Webman\Http\UploadFile` | `think\file\UploadedFile` | **不一样**（方法名 + 错误处理，见 §2.8） |
| 业务层读配置、事务、软删、`public_path()` | 有 | 有 | **一样** |
| 最低 PHP 版本 | composer 要求 `>=8.1` | 框架要求 `>=8.0` | **提醒**：`throwExceptionMsg(): never` 需 PHP 8.1+，若项目跑 PHP 8.0 要改成 `void` |

### 2.2 验证器基类：`think\Validate` vs `yzh52521\validate\Validate`

已对照 `vendor/topthink/think-validate/src/Validate.php` 与 `backend-webman/vendor/yzh52521/webman-validate/src/Validate.php` 源码：

| 点 | yzh52521 版（webman） | think\Validate（ThinkPHP 8） | 结论 |
|---|---|---|---|
| 属性 | `protected $rule`、`protected $scene`、`protected $message`、`protected $field` | 同名属性 | **一样** |
| 场景 | `$validate->scene('create')->check($data)`，`scene()` 返回 `$this` | 同名同用法，`scene()` 返回 `$this`（参数类型 `string\|array`）；场景方法名 `sceneXxx()` 也支持 | **一样** |
| 校验入口 | `check(array $data, array $rules = []): bool` | `check(array $data, array\|string $rules = []): bool` | **一样**（TP 第二参数还支持字符串分组） |
| 失败取错误 | `getError()` 返回首个错误字符串（批量时返回数组） | `getError(bool $withKey = false)` 返回首个错误字符串（批量时返回数组） | **一样**，注意 TP 的 `getError()` 多一个可选参数 |
| 自定义规则方法 | 类内同名方法，回调收到 `[$value, $rule, $data, $field, $title]` | 通过 `method_exists($this, Str::camel($type))` 找到类内方法，回调同样收到 5 个参数 | **一样**；`BaseValidate` 的 `string` / `exists`、`NoticeValidate` 的 `requireTitle` 直接沿用 |
| 内置规则默认文案 | `$typeMsg` 英文 / `resource/translations` 翻译 | 内置 `$typeMsg`（英文）与 `$typeMsgZh`（中文）；需要中文校验默认文案时在验证器里调用 `useZh()`，不会随应用 locale 自动切换；`{%key}` 走语言包 | **不一样（仅默认提示文案）**；业务自定义文案（如 `requireTitle` 的 `:attribute 不能为空`）不受影响 |
| 校验失败是否抛异常 | 默认 `check()` 返回 `false`，不抛 | `failException(true)` 时才抛 `think\exception\ValidateException`，默认 `false` 不抛 | **一样**（都不想依赖框架异常，统一由 `app\common\lib\Validate::check()` 调 `throwExceptionMsg()` 抛业务异常，保住 `{msg,status,data}`） |
| 字段缺失（非 require） | 跳过该字段 | 同样跳过（仅 `require*` / 已设值才校验） | **一样** |

`NoticeValidate` 与 `BaseValidate` 中自定义方法签名已按 ThinkPHP 风格写全 5 个参数（`$value, $rule, $data, $field, $title`）；PHP 虽然允许少收多余参数，但建议保持全签名，避免和框架后续版本不兼容。

### 2.3 返回值与异常

| 点 | webman 版 | ThinkPHP 8 版 |
|---|---|---|
| 成功返回 | `Response::success()` 返回 `\support\Response`（内部 `json()`） | `Response::success()` 返回 `\think\response\Json`（`json($data, 200, [], ['json_encode_param' => ...])`） |
| 失败返回（直接返回） | `Response::error()` 返回 `\support\Response` | `Response::error()` 返回 `\think\response\Json` |

> 失败响应 `data` 键：webman 版 `Response::error()` 本身空 `data` 时会省略 `data` 键，但业务失败走 `throwExceptionMsg()` → `Http::render()` 恒带 `data` 键（空数组时 `data: []`）；ThinkPHP 版 `Response::error()` 改为恒带 `data` 键，保证 `throwExceptionMsg()` 的失败响应与 webman 逐字段同构，直接调用 `Response::error()` 时比 webman 多一个 `data: []`。
| 业务失败抛错 | `throwExceptionMsg()` → `throw new app\exception\Http(json_encode([...]))`（异常 message 是 JSON 字符串） | `throwExceptionMsg()` → `throw new think\exception\HttpResponseException(Response::error(...))`（直接携带已构造的 Response 对象，不再序列化/解包 JSON 字符串） |
| 谁负责渲染 | `app\exception\Http::render()` 解包 message 并 `json()` 输出 | 框架内置 `think\exception\Handle::render()` 遇到 `HttpResponseException` 直接返回它带的 Response，且在 `$ignoreReport` 里，不会写错误日志 |
| 控制器返回方式 | `return Response::success(...)`（Workerman 响应对象） | `return Response::success(...)`（ThinkPHP Response 对象，框架自动输出） |
| `status` 缺省 | `config('status.error')`（`throwExceptionMsg` 里） | 同样 `config('status.error')`；`Response::error` 默认参数仍是 `int $status = 0`（与 webman 版签名一致） |

**关于 `app/ExceptionHandle.php`**：本样板没有建它，因为 `HttpResponseException` 已经能覆盖全部业务错误（验证失败、公告不存在、上传限制等）。ThinkPHP 8 默认用 `think\exception\Handle`；如果真实项目还要把未捕获异常 / 404 也统一成 `{msg,status,data}`，再建 `app/ExceptionHandle.php` 继承 `think\exception\Handle` 并覆盖 `render($request, Throwable $e)`（把 `HttpResponseException` 交回 `parent::render()`，其余异常包成 `Response::error('服务器内部错误', config('status.system_error'))`）。

### 2.4 配置读取

**读取写法一样**，区别只在文件怎么放：

| webman | ThinkPHP 8 |
|---|---|
| `config/status.php` 直接 `return [...]` → `config('status.success')` | 一样 |
| `config/system.php` 返回 `['notice' => ['status' => ...]]` → `config('system.notice.status')` | 一样 |
| `config/notice/manipulate.php` 返回 `['cover' => ...]`，靠同目录 `config/notice/app.php`（`enable => true`）触发加载 → `config('notice.manipulate.cover.max_count')` | `config/notice.php` 单个文件返回 `['manipulate' => ['cover' => ...]]` → 读取路径**仍是** `config('notice.manipulate.cover.max_count')` |
| 覆盖值写在 `app/notice/config/manipulate.php`，由 `config/notice/manipulate.php` 末尾手动 `array_replace_recursive` 合并（webman 样板因此 `max_count` 实际是 3） | ThinkPHP 的 `App::loadConfig()` 只扫 `config/*.php` 并以文件名作一级键，没有 `config/<模块>/` 子目录加载，也没有 `app.php` 开关，更不会自动合并 `app/<模块>/config/`。要覆盖限额直接改 `config/notice.php`（或把覆盖值放进 `.env` 用 `env()` 读）。本样板 `config/notice.php` 写的是默认值 `max_count => 1`，未模拟 webman 的 3 |
| `config('notice.manipulate.cover.allow_ext', [])` 带默认值 | `config($name, $default)` 同样支持默认值 |

### 2.5 路由

| 点 | webman 版 | ThinkPHP 8 版 |
|---|---|---|
| 定义文件 | `app/notice/route/notice.php`，并在 `config/route.php` 的 `$app_list` 中列出 `notice` 才会被加载 | `route/app.php`，框架启动自动加载 `route/*.php`（默认路由已开 `with_route`） |
| 分组 | `Route::group('/notice/api', function () { ... })->middleware([])` | `Route::group('notice/api', function () { ... })->middleware(\think\middleware\SessionInit::class)`（分组前缀**不带前导斜杠**；中间件选项按需挂） |
| 处理器写法 | `$path = '\app\notice\controller\Notice@'; Route::post('/notice/list', $path . 'list');` | `Route::post('notice/list', '\app\notice\controller\Notice@list');`（完整类名 `@` 写法，走 `CallbackDispatch` 按类名定位） |
| 路由参数 | `{id:\d+}` | `:id`（本模块 6 个接口都是 POST + body 传参，没有路由参数） |
| 实际访问路径 | `POST /notice/api/notice/list` | `POST /notice/api/notice/list`（**一样**） |

> 补充：ThinkPHP 的 `Rule::dispatch()` 只在处理器字符串含 `@`、`::` 或 `\` 时走 `CallbackDispatch`（`dispatchMethod`，按 `类名@方法` 拆开后 `class_exists` + `invokeClass`）；不含这些符号时走 `ControllerDispatch`，把 `子目录.类名/方法名` 交给 `App::parseClass('controller', ...)` 解析，默认单应用下只到 `app\controller\子目录\类名`（装了 think-multi-app 则是 `app\子目录\controller\类名`），都定位不到本样板的 `app\notice\controller\Notice`，会 404。所以本样板统一用完整类名 `@` 写法，与 webman 版 `$path . 'list'` 思路一致。

### 2.6 全局函数

| 点 | webman 版 | ThinkPHP 8 版 |
|---|---|---|
| 文件 | `app/functions.php` | `app/common.php`（框架 `App::load()` 自动 `include_once`，不用注册 composer autoload） |
| 加载 | `config/autoload.php` 的 `files` 列表 | 框架自动加载 |
| 函数签名 | `translate` / `multiLang` / `safeJsonEncode` / `throwExceptionMsg` | **完全一样** |
| 命名冲突 | 无 | 不要在这些文件里重定义 ThinkPHP 内置助手：`config()`、`json()`、`request()`、`session()`、`public_path()`、`app_path()` 等框架已定义 |

### 2.7 模型（`think\Model` 与 think-orm）

| 点 | webman 版 | ThinkPHP 8 版 | 结论 |
|---|---|---|---|
| ORM 包 | `webman/think-orm`（内部就是 `topthink/think-orm` v4，样板装的是 4.0.52） | `topthink/think-orm` v4（对照项目装的是 4.0.51） | **同一个包** |
| 基类 | `think\Model` | `think\Model` | **一样** |
| 表名 / 追加属性 | `protected $table = 'notice'; protected $append = ['removed'];` | 一样 | **一样** |
| 访问器 / 修改器 | `getStatusAttr` / `setStatusAttr`、`getCoverAttr` / `setCoverAttr`、`getRemovedAttr($value, $data)` | 一样 | **一样** |
| `__set` 覆盖 | 需要（think-orm v4 的 `set()` 只 `setData()`，修改器要到 `save()` 写入前才调用） | **同样需要**（v4 源码一致，已核对两边 vendor） | **一样** |
| `toArray()` 是否含 append / 访问器 | 是（`formatRow()` 里再显式取 `$row->status` / `$row->cover`） | 一样 | **一样** |
| 命名空间 / 路径 | `app\model\mysql\Notice\Notice`（`app/model/mysql/Notice/Notice.php`） | `app\model\Notice`（`app/model/Notice.php`） | **不一样**（目录约定） |

> 说明：`think\Model` 不是 ThinkPHP 框架独有的 ORM，webman 用的 `webman/think-orm` 也是同一套 `topthink/think-orm`，所以模型层几乎零改动。

### 2.8 请求、Session、上传文件

| 点 | webman 版 | ThinkPHP 8 版 |
|---|---|---|
| 请求对象 | `support\Request`（方法注入） | `think\Request`（方法注入，容器按类型解析） |
| 取 POST | `$request->post()` | 一样 `$request->post()` |
| Session | `request()->session()->get('shop_id', 0)` | `think\facade\Session::get('shop_id', 0)`；**必须先启用 `\think\middleware\SessionInit`**（本样板挂在 `notice` 路由组上；真实项目一般放 `app/middleware.php` 全局）。注意 TP 的 `session($name, $value)` 助手第二参除空字符串 `''` 外（包括 `0`）都会被当成「设置值为该值」，不能拿来传默认值；要取带默认值请用 `Session::get('shop_id', 0)` |
| 上传对象 | `Webman\Http\UploadFile`；`getUploadErrorCode() !== UPLOAD_ERR_OK` 判断失败；`getUploadName()` 取原文件名 | `think\file\UploadedFile`；`isValid()` 判断；`getOriginalName()` 取原文件名；`getPathname()` / `getSize()` 相同 |
| 上传出错 | 拿到对象后查错误码 | `Request::file()` 在上传错误码 > 0 时抛 `think\Exception`（`Request::throwUploadFileError`）；上传成功但临时文件不存在时 `UploadedFile` 构造抛 `think\exception\FileException`（继承 `RuntimeException`）。控制器用 `try/catch (think\Exception \| think\exception\FileException)` 一并转成业务错误「请上传封面图」 |
| 落盘 | 业务层 `public_path('uploads/notice')` + `move_uploaded_file` / `rename` / `copy` | 一样（`public_path()` 两边都有，返回值末尾带分隔符） |

---

## 3. 本目录文件清单

| 文件 | 职责 |
|---|---|
| `app/common.php` | 全局函数：`translate` / `multiLang` / `safeJsonEncode` / `throwExceptionMsg`；`throwExceptionMsg` 抛 `HttpResponseException` |
| `app/common/lib/Response.php` | `Response::success` / `Response::error`，返回 `think\response\Json` |
| `app/common/lib/Validate.php` | `Validate::check` / `multiCheck`，失败走 `throwExceptionMsg` |
| `app/common/lib/Page.php` | `Page::pageData` 分页归一化 |
| `app/common/validate/BaseValidate.php` | 继承 `think\Validate`，补 `string` / `exists` 规则 |
| `app/common/business/BaseBusiness.php` | 业务基类，声明 `$model` / `$id` |
| `app/model/Notice.php` | 公告模型：状态词/整数互转、cover JSON、软删标记、`__set` 覆盖 |
| `app/notice/validate/NoticeValidate.php` | 公告验证器：`$rule` + 5 个 `$scene` + `requireTitle` |
| `app/notice/business/NoticeService.php` | 公告业务：列表/详情/新增/编辑/软删/上传封面 |
| `app/notice/controller/Notice.php` | 公告控制器：白名单取参 → 校验 → 调业务 → `Response::success` |
| `route/app.php` | 6 个公告路由，挂在 `notice/api` 分组，挂 `SessionInit` 中间件 |
| `config/status.php` | 响应状态码（与 webman 一致） |
| `config/system.php` | 枚举 int ↔ 词映射（与 webman 一致） |
| `config/notice.php` | 公告限额配置，`manipulate` 嵌套键（`config('notice.manipulate.*')`） |

---

## 4. 待用户确认

1. **异常方案取舍**：用 `HttpResponseException` 直接带 Response（本样板做法，不需要 `app/ExceptionHandle.php`），还是额外建 `app/ExceptionHandle.php` 统一兜底 404/500 成 `{msg,status,data}`？
2. **Session 中间件位置**：本样板挂在 `notice` 路由组上；真实项目是全局挂 `app/middleware.php` 还是路由组挂？
3. **上传错误处理**：ThinkPHP 的 `Request::file()` 在上传出错时抛 `think\Exception`，临时文件不存在时抛 `think\exception\FileException`，控制器 `try/catch` 两种都捕获后转业务错误的写法是否接受？
4. **配置覆盖**：ThinkPHP 没有 webman 的 `app/<模块>/config/manipulate.php` 自动合并机制；限额覆盖直接改 `config/notice.php`，还是用 `.env` + `env()`？本样板 `max_count` 写了默认值 1（未模拟 webman 样板合并后的 3）。
5. **PHP 版本**：`throwExceptionMsg(): never` 需 PHP 8.1+；若线上 ThinkPHP 项目跑 PHP 8.0，要改成 `void`。
6. **是否补 ThinkPHP 版测试**：本次只做了 `php -l`，没有像 `backend-webman/tests/` 那样建可运行测试。

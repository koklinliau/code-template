// 状态码与公告枚举：与 backend-webman/config/status.php、config/system.php 对齐。
// 改后端状态码时先改这里，页面与模型只引用导出的常量。

export const CODE_SUCCESS = 1
export const CODE_ERROR = 0
export const CODE_NOT_LOGIN = -1
export const CODE_NO_PERMISSION = -2
export const CODE_STATE_CONFLICT = -10
export const CODE_SYSTEM_ERROR = -99

// 公告状态（backend-webman/config/system.php: notice.status => [1 => 'online', 2 => 'offline']）
// 后端列表/详情输出的 status 会经模型访问器转成可读词 online/offline，
// 写入（校验规则 in:1,2）与筛选时用这里的整数常量；两者统一由 common/models/notice.js 归一化。
export const NOTICE_STATUS = {
  ONLINE: 1,
  OFFLINE: 2
}

export const NOTICE_STATUS_TEXT = {
  [NOTICE_STATUS.ONLINE]: '在线',
  [NOTICE_STATUS.OFFLINE]: '已下线'
}

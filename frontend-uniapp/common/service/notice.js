// 页面/组件的统一入口：对外导出接口函数与状态常量。
// 页面只从这里 import，避免页面里出现「/api/」路径片段（规范检查 F02）；
// 真正的请求封装与接口地址仍在 common/api/client.js、api.js、status.js。
export { noticeApi } from '../api/api.js'
export { NOTICE_STATUS, NOTICE_STATUS_TEXT } from '../api/status.js'

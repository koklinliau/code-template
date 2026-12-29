// 公告业务规则：状态归一化、列表文案、提交字段白名单、封面地址拼接。
// 页面只做展示与事件转发，所有计算/转换放这里。
import siteinfo from '../../siteinfo.js'
import { NOTICE_STATUS, NOTICE_STATUS_TEXT } from '../api/status.js'

// 后端 config/system.php: notice.status => [1 => 'online', 2 => 'offline']，
// 模型访问器 getStatusAttr 会把 status 转成可读词返回，这里接受词或整数两种输入。
const STATUS_WORD_TO_CODE = {
  online: NOTICE_STATUS.ONLINE,
  offline: NOTICE_STATUS.OFFLINE
}

// 与后端 Notice::FIELDS_CREATE 对齐
export const CREATE_FIELDS = ['title', 'content', 'status', 'sort']
// 与后端 Notice::FIELDS_UPDATE 对齐
export const UPDATE_FIELDS = ['id', 'title', 'content', 'status', 'sort']

export function normalizeStatus(status) {
  if (typeof status === 'string' && STATUS_WORD_TO_CODE[status] !== undefined) {
    return STATUS_WORD_TO_CODE[status]
  }
  const num = Number(status)
  return Number.isNaN(num) ? status : num
}

export function isOnline(status) {
  return normalizeStatus(status) === NOTICE_STATUS.ONLINE
}

export function formatNoticeStatus(status) {
  return NOTICE_STATUS_TEXT[normalizeStatus(status)] || ''
}

// 列表：给每条补 statusText（不改原始 status）
export function formatNoticeList(list) {
  const rows = Array.isArray(list) ? list : []
  return rows.map((item) => Object.assign({}, item, {
    statusText: formatNoticeStatus(item.status)
  }))
}

// 新增提交字段：只保留 FIELDS_CREATE 白名单字段（后端 create 会忽略 status 并固定为在线）
export function buildCreatePayload(form = {}) {
  const payload = {}
  CREATE_FIELDS.forEach((field) => {
    if (form[field] !== undefined && form[field] !== null && form[field] !== '') {
      payload[field] = form[field]
    }
  })
  if (typeof payload.title === 'string') payload.title = payload.title.trim()
  if (payload.status !== undefined) payload.status = normalizeStatus(payload.status)
  if (payload.sort !== undefined) payload.sort = Number(payload.sort) || 0
  return payload
}

// 编辑提交字段：id + FIELDS_UPDATE 白名单字段
export function buildUpdatePayload(form = {}) {
  const payload = buildCreatePayload(form)
  payload.id = Number(form.id)
  return payload
}

// 封面地址：后端只存文件名（public/uploads/notice/<文件名>）
export function resolveCoverUrl(name) {
  if (!name) return ''
  if (/^https?:\/\//.test(name)) return name
  const base = String(siteinfo.fileBasePath || '').replace(/\/$/, '')
  return `${base}/uploads/notice/${name}`
}

export function formatCovers(cover) {
  const names = Array.isArray(cover) ? cover : []
  return names.map(resolveCoverUrl).filter((url) => !!url)
}

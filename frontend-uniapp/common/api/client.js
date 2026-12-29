// 网络层：唯一的 uni.request / uni.uploadFile 出口。
// 页面与组件不直接调用 uni.request，统一经 common/api/api.js 转发到这里。
import siteinfo from '../../siteinfo.js'
import Session from '../Session.js'
import {
  CODE_SUCCESS,
  CODE_NOT_LOGIN,
  CODE_NO_PERMISSION,
  CODE_STATE_CONFLICT
} from './status.js'

/**
 * 拼接请求域名：
 * 1) H5 构建时优先用 VITE_API_BASE（子路径部署前缀，可为空字符串）；
 * 2) 其次 uni.setStorageSync('basePath', '...') 运行时覆盖（与旧 ServiceBase 约定一致）；
 * 3) 最后回退 siteinfo.basePath。
 */
function resolveBaseUrl() {
  // #ifdef H5
  if (typeof import.meta !== 'undefined' && import.meta.env && import.meta.env.VITE_API_BASE !== undefined) {
    return String(import.meta.env.VITE_API_BASE)
  }
  // #endif
  const settingBasePath = uni.getStorageSync('basePath')
  if (settingBasePath) return String(settingBasePath)
  return String(siteinfo.basePath || '').replace(/\/$/, '')
}

function buildUrl(url) {
  if (/^https?:\/\//.test(url)) return url
  const base = resolveBaseUrl()
  const path = url.startsWith('/') ? url : `/${url}`
  return `${base}${path}`
}

function buildHeader() {
  const header = {}
  const token = Session.getToken()
  if (token) header.Authorization = token
  return header
}

function showError(msg) {
  uni.showToast({ title: msg || '请求失败', icon: 'none', duration: 2000 })
}

function failBody(body) {
  const status = Number(body && body.status)
  const msg = (body && body.msg) || '请求失败'
  if (status === CODE_NOT_LOGIN) {
    Session.clearUser()
    showError(msg || '登录已失效，请重新登录')
  } else if (status === CODE_NO_PERMISSION) {
    showError(msg || '无权限')
  } else if (status === CODE_STATE_CONFLICT) {
    showError(msg || '状态冲突')
  } else {
    showError(msg)
  }
  const err = {
    status: status,
    msg: msg,
    data: body ? body.data : undefined
  }
  return err
}

/**
 * 统一请求：成功 resolve 后端 data，失败 toast 后 reject { status, msg, data }。
 * @param {{ url: string, method?: string, data?: object }} options
 */
export function request({ url, method = 'POST', data = {} } = {}) {
  return new Promise((resolve, reject) => {
    uni.request({
      url: buildUrl(url),
      method: String(method || 'POST').toUpperCase(),
      data: data || {},
      header: Object.assign({ 'Content-Type': 'application/json' }, buildHeader()),
      success: (res) => {
        const body = res.data
        if (!body || typeof body !== 'object') {
          showError('响应格式错误')
          reject({ status: 0, msg: '响应格式错误' })
          return
        }
        if (Number(body.status) === CODE_SUCCESS) {
          resolve(body.data)
          return
        }
        reject(failBody(body))
      },
      fail: () => {
        const msg = '网络异常，请稍后重试'
        showError(msg)
        reject({ status: 0, msg: msg })
      }
    })
  })
}

/**
 * 上传文件：仅 common/api/api.js 调用，页面只传本地路径。
 * @param {{ url: string, filePath: string, name: string, formData?: object }} options
 */
export function uploadFile({ url, filePath, name = 'file', formData = {} } = {}) {
  return new Promise((resolve, reject) => {
    uni.uploadFile({
      url: buildUrl(url),
      filePath: filePath,
      name: name,
      formData: formData || {},
      header: buildHeader(),
      success: (res) => {
        let body = res.data
        if (typeof body === 'string') {
          try {
            body = JSON.parse(body)
          } catch (e) {
            showError('响应格式错误')
            reject({ status: 0, msg: '响应格式错误' })
            return
          }
        }
        if (!body || typeof body !== 'object') {
          showError('响应格式错误')
          reject({ status: 0, msg: '响应格式错误' })
          return
        }
        if (Number(body.status) === CODE_SUCCESS) {
          resolve(body.data)
          return
        }
        reject(failBody(body))
      },
      fail: () => {
        const msg = '上传失败，请稍后重试'
        showError(msg)
        reject({ status: 0, msg: msg })
      }
    })
  })
}

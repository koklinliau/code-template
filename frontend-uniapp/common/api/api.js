// 接口函数：接口地址只写在这里；页面/组件不得出现接口路径字面量。
import { request, uploadFile } from './client.js'

const NOTICE_PREFIX = '/notice/api/notice'

export const noticeApi = {
  // 列表：params = { page, page_size, status, keyword }
  list(params = {}) {
    return request({ url: `${NOTICE_PREFIX}/list`, method: 'POST', data: params })
  },
  // 详情：id → { id, title, content, status, sort, cover, ... }
  detail(id) {
    return request({ url: `${NOTICE_PREFIX}/detail`, method: 'POST', data: { id: Number(id) } })
  },
  // 新增：data 由 models/notice.js 的 buildCreatePayload 生成（title/content/status/sort）
  create(data = {}) {
    return request({ url: `${NOTICE_PREFIX}/create`, method: 'POST', data })
  },
  // 编辑：data 由 models/notice.js 的 buildUpdatePayload 生成（id/title/content/status/sort）
  update(data = {}) {
    return request({ url: `${NOTICE_PREFIX}/update`, method: 'POST', data })
  },
  // 删除（后端软删）：id
  remove(id) {
    return request({ url: `${NOTICE_PREFIX}/delete`, method: 'POST', data: { id: Number(id) } })
  },
  // 上传封面：后端 $request->file('cover')，需要已存在公告 id；返回 { cover: [文件名] }
  uploadCover(id, filePath) {
    return uploadFile({
      url: `${NOTICE_PREFIX}/upload-cover`,
      filePath: filePath,
      name: 'cover',
      formData: { id: String(id) }
    })
  }
}

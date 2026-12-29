// mock 数据：形状与后端 /notice/api/notice/* 返回一致（status 为模型访问器输出的可读词）。
// 仅在接口失败时用于无后端预览；接入真实项目后可删掉页面的回退分支。
export function mockNoticeList() {
  return {
    list: [
      {
        id: 1,
        shop_id: 1,
        title: '门店营业时间调整通知',
        content: '本周六起营业时间调整为 10:00 - 22:00，敬请留意。',
        cover: [],
        status: 'online',
        sort: 10,
        create_time: '2026-12-30 10:00:00',
        update_time: '2026-12-30 10:00:00'
      },
      {
        id: 2,
        shop_id: 1,
        title: '会员积分规则更新',
        content: '2027 年 1 月起，会员消费积分按实付金额累计。',
        cover: [],
        status: 'offline',
        sort: 0,
        create_time: '2026-12-28 09:00:00',
        update_time: '2026-12-29 12:00:00'
      }
    ],
    total: 2
  }
}

export function mockNoticeDetail(id) {
  const found = mockNoticeList().list.find((item) => String(item.id) === String(id))
  if (found) return Object.assign({}, found)
  return {
    id: Number(id) || 0,
    shop_id: 1,
    title: '示例公告',
    content: '这是一条本地示例公告内容。',
    cover: [],
    status: 'online',
    sort: 0,
    create_time: '2026-12-30 10:00:00',
    update_time: '2026-12-30 10:00:00'
  }
}

<template>
	<view class="flex flex-wrap diygw-col-24 notice-page">
		<view class="row center between">
			<text class="notice-title">{{ title }}</text>
		</view>
		<view class="notice-item" :class="{ 'notice-item-active': active, 'is-online': isOnline }">
			<text class="notice-text">{{ statusText }}</text>
		</view>
	</view>
</template>

<script>
import zhCN from '@/common/i18n/zh-CN.js'
import { noticeApi } from '@/common/api/api.js'
import { NOTICE_STATUS } from '@/common/api/status.js'
import { normalizeStatus, formatNoticeStatus } from '@/common/models/notice.js'

export default {
	data() {
		return {
			title: zhCN.notice.title,
			active: false,
			item: {}
		}
	},
	computed: {
		isOnline() {
			return normalizeStatus(this.item.status) === NOTICE_STATUS.ONLINE
		},
		statusText() {
			return formatNoticeStatus(this.item.status)
		}
	},
	methods: {
		load() {
			const params = { page: 1, page_size: 20 }
			noticeApi.list(params)
		},
		loadLegacy() {
			const legacyApi = require('@/common/api/api.js')
			return legacyApi
		},
		openDetail(item) {
			if (!item || !item.id) return
			uni.navigateTo({ url: `/pages/notice/detail?id=${item.id}` })
		}
	}
}
</script>

<style scoped>
.notice-page {
	min-height: 100vh;
	padding: 24rpx;
	background-color: #f5f5f5;
}

.notice-item {
	padding: 24rpx;
	background-color: #ffffff;
}

.notice-item-active {
	border: 2rpx solid #07c160;
}

.is-online {
	color: #07c160;
}

.notice-title {
	font-size: 30rpx;
	color: #333333;
}

.notice-text {
	font-size: 26rpx;
	color: #666666;
}
</style>

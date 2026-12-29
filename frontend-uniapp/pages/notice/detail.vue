<template>
	<view class="flex flex-wrap diygw-col-24 flex-direction-column notice-detail-page">
		<view v-if="loading" class="notice-hint">
			<text class="notice-hint-text">{{ texts.loading }}</text>
		</view>

		<view v-else class="flex flex-wrap diygw-col-24 flex-direction-column notice-detail">
			<view class="flex flex-wrap diygw-col-24 justify-between items-center notice-detail-head">
				<text class="notice-detail-title">{{ notice.title || '' }}</text>
				<text class="notice-detail-status">{{ statusText }}</text>
			</view>

			<text class="notice-detail-meta">排序：{{ notice.sort || 0 }}</text>
			<text v-if="notice.update_time" class="notice-detail-meta">更新时间：{{ notice.update_time }}</text>

			<view class="notice-detail-content">
				<text class="notice-detail-text">{{ notice.content || texts.noContent }}</text>
			</view>

			<view v-if="covers.length" class="flex flex-wrap diygw-col-24 flex-direction-column notice-detail-covers">
				<image
					v-for="(url, index) in covers"
					:key="index"
					:src="url"
					class="notice-detail-cover"
					mode="aspectFill"
				></image>
			</view>

			<view class="flex flex-wrap diygw-col-24 justify-between items-center notice-actions">
				<view class="notice-button notice-button-primary" @tap="onEdit">
					<text class="notice-button-text">{{ texts.edit }}</text>
				</view>
				<view class="notice-button notice-button-danger" @tap="onDelete">
					<text class="notice-button-text">{{ texts.delete }}</text>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
import zhCN from '@/common/i18n/zh-CN.js'
import { noticeApi } from '@/common/service/notice.js'
import { formatNoticeStatus, formatCovers, isOnline } from '@/common/models/notice.js'
import { mockNoticeDetail } from '@/common/data/notice.js'

export default {
	name: 'notice-detail',
	data() {
		return {
			texts: zhCN.notice,
			noticeId: 0,
			notice: {},
			loading: false
		}
	},
	computed: {
		statusText() {
			return formatNoticeStatus(this.notice.status)
		},
		online() {
			return isOnline(this.notice.status)
		},
		covers() {
			return formatCovers(this.notice.cover)
		}
	},
	onLoad(options) {
		this.noticeId = options && options.id ? Number(options.id) : 0
	},
	onShow() {
		this.loadDetail()
	},
	methods: {
		loadDetail() {
			if (!this.noticeId) return
			this.loading = true
			noticeApi.detail(this.noticeId).then((data) => {
				this.notice = data || {}
			}).catch(() => {
				// 无后端预览：接口失败回退 mock；真实项目删掉此回退
				this.notice = mockNoticeDetail(this.noticeId)
			}).finally(() => {
				this.loading = false
			})
		},
		onEdit() {
			if (!this.noticeId) return
			uni.navigateTo({ url: `/pages/notice/edit?id=${this.noticeId}` })
		},
		onDelete() {
			if (!this.noticeId) return
			uni.showModal({
				title: this.texts.deleteConfirmTitle,
				content: this.texts.deleteConfirmContent,
				confirmText: this.texts.confirm,
				cancelText: this.texts.cancel,
				success: (res) => {
					if (res.confirm) this.doDelete()
				}
			})
		},
		doDelete() {
			noticeApi.remove(this.noticeId).then(() => {
				uni.showToast({ title: this.texts.deleteSuccess, icon: 'none' })
				uni.redirectTo({ url: '/pages/notice/list' })
			}).catch(() => {})
		}
	}
}
</script>

<style scoped>
.notice-detail-page {
	min-height: 100vh;
	padding: 24rpx;
	background-color: #f5f5f5;
	box-sizing: border-box;
}

.notice-detail {
	background-color: #ffffff;
	border: 2rpx solid #eeeeee;
	border-radius: 16rpx;
	padding: 24rpx;
	box-sizing: border-box;
}

.notice-detail-head {
	margin-bottom: 16rpx;
}

.notice-detail-title {
	flex: 1;
	min-width: 0;
	font-size: 34rpx;
	font-weight: 600;
	color: #333333;
}

.notice-detail-status {
	flex-shrink: 0;
	margin-left: 16rpx;
	padding: 4rpx 16rpx;
	border-radius: 8rpx;
	font-size: 22rpx;
	color: #07c160;
	background-color: #eafaf1;
}

.notice-detail-meta {
	font-size: 24rpx;
	color: #999999;
	margin-bottom: 8rpx;
}

.notice-detail-content {
	margin-top: 16rpx;
	padding-top: 16rpx;
	border-top: 2rpx solid #eeeeee;
}

.notice-detail-text {
	font-size: 28rpx;
	line-height: 44rpx;
	color: #333333;
	white-space: pre-wrap;
}

.notice-detail-covers {
	margin-top: 20rpx;
}

.notice-detail-cover {
	width: 100%;
	height: 360rpx;
	margin-bottom: 16rpx;
	border-radius: 12rpx;
}

.notice-actions {
	margin-top: 32rpx;
}

.notice-button {
	display: flex;
	align-items: center;
	justify-content: center;
	height: 72rpx;
	padding: 0 32rpx;
	border-radius: 12rpx;
	box-sizing: border-box;
}

.notice-button-primary {
	background-color: #07c160;
}

.notice-button-danger {
	background-color: #e54d42;
}

.notice-button-text {
	font-size: 28rpx;
	color: #ffffff;
}

.notice-hint {
	padding: 80rpx 24rpx;
	text-align: center;
}

.notice-hint-text {
	font-size: 26rpx;
	color: #999999;
}
</style>

<template>
	<view class="flex flex-wrap diygw-col-24 justify-between items-center notice-card" @tap="onOpenDetail">
		<view class="flex flex-wrap diygw-col-24 flex-direction-column notice-card-body">
			<view class="flex flex-wrap diygw-col-24 justify-between items-center notice-card-head">
				<text class="notice-title">{{ notice.title || '' }}</text>
				<text class="notice-status">{{ statusText }}</text>
			</view>
			<text class="notice-content">{{ notice.content || noContentText }}</text>
			<image
				v-if="coverUrl"
				:src="coverUrl"
				class="notice-cover"
				mode="aspectFill"
			></image>
			<text v-if="notice.update_time" class="notice-time">{{ notice.update_time }}</text>
		</view>
	</view>
</template>

<script>
import zhCN from '@/common/i18n/zh-CN.js'
import { formatNoticeStatus, resolveCoverUrl } from '@/common/models/notice.js'

export default {
	name: 'notice-card',
	props: {
		notice: {
			type: Object,
			default: () => ({})
		}
	},
	computed: {
		statusText() {
			const item = this.notice || {}
			return item.statusText || formatNoticeStatus(item.status)
		},
		coverUrl() {
			const cover = (this.notice && this.notice.cover) || []
			return Array.isArray(cover) && cover.length ? resolveCoverUrl(cover[0]) : ''
		},
		noContentText() {
			return zhCN.notice.noContent
		}
	},
	methods: {
		onOpenDetail() {
			this.$emit('open-detail', this.notice)
		}
	}
}
</script>

<style scoped>
.notice-card {
	background-color: #ffffff;
	border: 2rpx solid #eeeeee;
	border-radius: 16rpx;
	padding: 24rpx;
	margin-bottom: 20rpx;
	box-sizing: border-box;
}

.notice-card-body {
	width: 100%;
}

.notice-card-head {
	margin-bottom: 12rpx;
}

.notice-title {
	flex: 1;
	min-width: 0;
	font-size: 30rpx;
	font-weight: 600;
	color: #333333;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.notice-status {
	flex-shrink: 0;
	margin-left: 16rpx;
	padding: 4rpx 16rpx;
	border-radius: 8rpx;
	font-size: 22rpx;
	color: #07c160;
	background-color: #eafaf1;
}

.notice-content {
	font-size: 26rpx;
	line-height: 38rpx;
	color: #666666;
	overflow: hidden;
	text-overflow: ellipsis;
	display: -webkit-box;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
}

.notice-cover {
	width: 100%;
	height: 240rpx;
	margin-top: 16rpx;
	border-radius: 12rpx;
}

.notice-time {
	margin-top: 12rpx;
	font-size: 22rpx;
	color: #999999;
}
</style>

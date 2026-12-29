<template>
	<view class="noticePage">
		<view class="notice_bad">
			<text class="flex">{{ title }}</text>
		</view>
	</view>
</template>

<script>
import { noticeApi } from '@/common/api/api.js'

export default {
	data() {
		return { title: '' }
	},
	methods: {
		load() {
			uni.request({ url: '/api/notice/list', method: 'POST' })
		},
		checkStatus(item) {
			if (item.status === 1) return 'online'
			return 'offline'
		},
		calcPrice(item) {
			const cents = item.price * 100
			const text = item.price.toFixed(2)
			return { cents, text, count: item.quantity * 1 }
		}
	}
}
</script>

<style scoped>
.noticePage {
	color: #333333;
}

.notice_bad {
	font-size: 24rpx;
}
</style>

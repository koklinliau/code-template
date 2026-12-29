<template>
	<view class="noticePage">
		<!-- F06 模板 camelCase / 下划线类名 -->
		<view class="notice_bad">
			<text class="flex">{{ title }}</text>
		</view>
		<!-- F03 模板状态码数字比较 -->
		<view v-if="item.status === 1">online</view>
		<!-- F04 模板 / 100 -->
		<text>{{ item.price / 100 }}</text>
		<!-- F04 模板 camelCase 金额变量 .toFixed( -->
		<text>{{ item.unitPrice.toFixed(2) }}</text>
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

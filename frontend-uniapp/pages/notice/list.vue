<template>
	<view class="flex flex-wrap diygw-col-24 flex-direction-column notice-page">
		<view class="flex flex-wrap diygw-col-24 justify-between items-center notice-toolbar">
			<input
				v-model="keyword"
				class="notice-search-input"
				:placeholder="texts.keywordPlaceholder"
				confirm-type="search"
				@confirm="onSearch"
			/>
			<view class="notice-button notice-button-primary" @tap="onAdd">
				<text class="notice-button-text">{{ texts.add }}</text>
			</view>
		</view>

		<view v-if="loading" class="notice-hint">
			<text class="notice-hint-text">{{ texts.loading }}</text>
		</view>

		<view v-else-if="!list.length" class="notice-hint">
			<text class="notice-hint-text">{{ texts.empty }}</text>
		</view>

		<view v-else class="flex flex-wrap diygw-col-24 flex-direction-column notice-list">
			<notice-card
				v-for="item in list"
				:key="item.id"
				:notice="item"
				@open-detail="onOpenDetail(item)"
			></notice-card>
		</view>
	</view>
</template>

<script>
import NoticeCard from '@/components/notice-card.vue'
import zhCN from '@/common/i18n/zh-CN.js'
import { noticeApi } from '@/common/service/notice.js'
import { formatNoticeList } from '@/common/models/notice.js'
import { mockNoticeList } from '@/common/data/notice.js'

export default {
	name: 'notice-list',
	components: { NoticeCard },
	data() {
		return {
			texts: zhCN.notice,
			keyword: '',
			page: 1,
			pageSize: 20,
			list: [],
			total: 0,
			loading: false
		}
	},
	onShow() {
		this.loadList()
	},
	methods: {
		loadList() {
			this.loading = true
			const params = { page: this.page, page_size: this.pageSize }
			if (this.keyword.trim()) params.keyword = this.keyword.trim()
			noticeApi.list(params).then((data) => {
				const res = data || {}
				this.list = formatNoticeList(res.list)
				this.total = res.total || 0
			}).catch(() => {
				// 无后端预览：接口失败回退 mock；真实项目删掉此回退
				const res = mockNoticeList()
				this.list = formatNoticeList(res.list)
				this.total = res.total || 0
			}).finally(() => {
				this.loading = false
			})
		},
		onSearch() {
			this.page = 1
			this.loadList()
		},
		onAdd() {
			uni.navigateTo({ url: '/pages/notice/edit' })
		},
		onOpenDetail(item) {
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
	box-sizing: border-box;
}

.notice-toolbar {
	margin-bottom: 20rpx;
}

.notice-search-input {
	flex: 1;
	height: 72rpx;
	padding: 0 24rpx;
	margin-right: 16rpx;
	font-size: 28rpx;
	background-color: #ffffff;
	border: 2rpx solid #dddddd;
	border-radius: 12rpx;
	box-sizing: border-box;
}

.notice-button {
	display: flex;
	align-items: center;
	justify-content: center;
	height: 72rpx;
	padding: 0 28rpx;
	border-radius: 12rpx;
	box-sizing: border-box;
}

.notice-button-primary {
	background-color: #07c160;
}

.notice-button-text {
	font-size: 28rpx;
	color: #ffffff;
}

.notice-list {
	width: 100%;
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

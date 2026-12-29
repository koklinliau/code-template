<template>
	<view class="flex flex-wrap diygw-col-24 flex-direction-column notice-edit-page">
		<view class="flex flex-wrap diygw-col-24 flex-direction-column notice-form">
			<view class="flex flex-wrap diygw-col-24 flex-direction-column notice-field">
				<text class="notice-label"><text class="notice-required">*</text>{{ texts.titleLabel }}</text>
				<input
					v-model="form.title"
					class="notice-input"
					:class="{ 'notice-input-invalid': errors.title }"
					:placeholder="texts.titlePlaceholder"
					maxlength="100"
					@blur="validateTitle"
				/>
				<text v-if="errors.title" class="notice-error-text">{{ errors.title }}</text>
			</view>

			<view class="flex flex-wrap diygw-col-24 flex-direction-column notice-field">
				<text class="notice-label"><text class="notice-required">*</text>{{ texts.contentLabel }}</text>
				<textarea
					v-model="form.content"
					class="notice-textarea"
					:class="{ 'notice-input-invalid': errors.content }"
					:placeholder="texts.contentPlaceholder"
					maxlength="-1"
					@blur="validateContent"
				></textarea>
				<text v-if="errors.content" class="notice-error-text">{{ errors.content }}</text>
			</view>

			<view class="flex flex-wrap diygw-col-24 flex-direction-column notice-field">
				<text class="notice-label">{{ texts.sortLabel }}</text>
				<input
					v-model="form.sort"
					class="notice-input"
					:class="{ 'notice-input-invalid': errors.sort }"
					type="number"
					@blur="validateSort"
				/>
				<text v-if="errors.sort" class="notice-error-text">{{ errors.sort }}</text>
			</view>

			<view v-if="isEdit" class="flex flex-wrap diygw-col-24 flex-direction-column notice-field">
				<text class="notice-label">{{ texts.statusLabel }}</text>
				<picker
					:range="statusOptions"
					range-key="label"
					:value="statusIndex"
					@change="onStatusChange"
				>
					<view class="notice-picker">
						<text class="notice-picker-text">{{ currentStatusText }}</text>
					</view>
				</picker>
			</view>
			<text v-else class="notice-status-hint">{{ texts.createStatusHint }}</text>

			<view class="flex flex-wrap diygw-col-24 flex-direction-column notice-field">
				<text class="notice-label">{{ texts.coverLabel }}</text>
				<text class="notice-cover-hint">{{ texts.coverHint }}</text>
				<view v-if="covers.length" class="flex flex-wrap diygw-col-24 flex-direction-column notice-covers">
					<image
						v-for="(url, index) in covers"
						:key="index"
						:src="url"
						class="notice-cover-image"
						mode="aspectFill"
					></image>
				</view>
				<view class="notice-button notice-button-ghost" @tap="onChooseCover">
					<text class="notice-button-text notice-button-text-ghost">{{ texts.uploadCover }}</text>
				</view>
			</view>

			<view class="flex flex-wrap diygw-col-24 justify-between items-center notice-actions">
				<view class="notice-button notice-button-primary" @tap="onSubmit">
					<text class="notice-button-text">{{ saving ? texts.saving : texts.save }}</text>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
import zhCN from '@/common/i18n/zh-CN.js'
import { noticeApi } from '@/common/api/api.js'
import { NOTICE_STATUS } from '@/common/api/status.js'
import {
	normalizeStatus,
	formatNoticeStatus,
	formatCovers,
	buildCreatePayload,
	buildUpdatePayload
} from '@/common/models/notice.js'

export default {
	name: 'notice-edit',
	data() {
		return {
			texts: zhCN.notice,
			noticeId: 0,
			isEdit: false,
			saving: false,
			form: {
				title: '',
				content: '',
				sort: 0,
				status: NOTICE_STATUS.ONLINE,
				cover: []
			},
			errors: {
				title: '',
				content: '',
				sort: ''
			}
		}
	},
	computed: {
		statusOptions() {
			return [
				{ value: NOTICE_STATUS.ONLINE, label: formatNoticeStatus(NOTICE_STATUS.ONLINE) },
				{ value: NOTICE_STATUS.OFFLINE, label: formatNoticeStatus(NOTICE_STATUS.OFFLINE) }
			]
		},
		statusIndex() {
			const current = normalizeStatus(this.form.status)
			const index = this.statusOptions.findIndex((item) => item.value === current)
			return index < 0 ? 0 : index
		},
		currentStatusText() {
			return formatNoticeStatus(this.form.status)
		},
		covers() {
			return formatCovers(this.form.cover)
		}
	},
	onLoad(options) {
		if (options && options.id) {
			this.noticeId = Number(options.id)
			this.isEdit = true
			uni.setNavigationBarTitle({ title: this.texts.editTitle })
			this.loadDetail()
		} else {
			this.isEdit = false
			uni.setNavigationBarTitle({ title: this.texts.createTitle })
		}
	},
	methods: {
		loadDetail() {
			noticeApi.detail(this.noticeId).then((data) => {
				const item = data || {}
				this.form.title = item.title || ''
				this.form.content = item.content || ''
				this.form.sort = item.sort || 0
				this.form.status = normalizeStatus(item.status)
				this.form.cover = item.cover || []
			}).catch(() => {})
		},
		validateTitle() {
			const title = String(this.form.title || '').trim()
			if (!title) {
				this.errors.title = this.texts.titleRequired
				return false
			}
			if (title.length > 100) {
				this.errors.title = this.texts.titleTooLong
				return false
			}
			this.errors.title = ''
			return true
		},
		validateContent() {
			const content = String(this.form.content || '').trim()
			if (!content) {
				this.errors.content = this.texts.contentRequired
				return false
			}
			this.errors.content = ''
			return true
		},
		validateSort() {
			if (!/^\d+$/.test(String(this.form.sort))) {
				this.errors.sort = this.texts.sortInvalid
				return false
			}
			this.errors.sort = ''
			return true
		},
		validateForm() {
			const titleOk = this.validateTitle()
			const contentOk = this.validateContent()
			const sortOk = this.validateSort()
			return titleOk && contentOk && sortOk
		},
		onStatusChange(e) {
			const index = Number(e.detail.value)
			const option = this.statusOptions[index]
			if (option) this.form.status = option.value
		},
		onChooseCover() {
			if (!this.noticeId) {
				uni.showToast({ title: this.texts.coverNeedSaved, icon: 'none' })
				return
			}
			uni.chooseImage({
				count: 1,
				sizeType: ['compressed'],
				sourceType: ['album', 'camera'],
				success: (res) => {
					const filePath = res.tempFilePaths && res.tempFilePaths[0]
					if (!filePath) return
					noticeApi.uploadCover(this.noticeId, filePath).then((data) => {
						this.form.cover = (data && data.cover) || []
					}).catch(() => {})
				}
			})
		},
		onSubmit() {
			if (this.saving) return
			if (!this.validateForm()) return
			this.saving = true
			const done = () => {
				this.saving = false
			}
			if (this.isEdit) {
				const payload = buildUpdatePayload(Object.assign({ id: this.noticeId }, this.form))
				noticeApi.update(payload).then(() => {
					uni.showToast({ title: this.texts.updateSuccess, icon: 'none' })
					uni.redirectTo({ url: `/pages/notice/detail?id=${this.noticeId}` })
				}).catch(() => {}).finally(done)
			} else {
				const payload = buildCreatePayload(this.form)
				noticeApi.create(payload).then((data) => {
					const newId = data && data.id ? data.id : 0
					uni.showToast({ title: this.texts.createSuccess, icon: 'none' })
					if (newId) {
						uni.redirectTo({ url: `/pages/notice/edit?id=${newId}` })
					} else {
						uni.redirectTo({ url: '/pages/notice/list' })
					}
				}).catch(() => {}).finally(done)
			}
		}
	}
}
</script>

<style scoped>
.notice-edit-page {
	min-height: 100vh;
	padding: 24rpx;
	background-color: #f5f5f5;
	box-sizing: border-box;
}

.notice-form {
	background-color: #ffffff;
	border: 2rpx solid #eeeeee;
	border-radius: 16rpx;
	padding: 24rpx;
	box-sizing: border-box;
}

.notice-field {
	margin-bottom: 24rpx;
}

.notice-label {
	font-size: 28rpx;
	color: #333333;
	margin-bottom: 12rpx;
}

.notice-required {
	color: #e54d42;
	margin-right: 4rpx;
}

.notice-input {
	width: 100%;
	height: 76rpx;
	padding: 0 20rpx;
	font-size: 28rpx;
	color: #333333;
	background-color: #ffffff;
	border: 2rpx solid #dddddd;
	border-radius: 12rpx;
	box-sizing: border-box;
}

.notice-textarea {
	width: 100%;
	min-height: 240rpx;
	padding: 16rpx 20rpx;
	font-size: 28rpx;
	line-height: 40rpx;
	color: #333333;
	background-color: #ffffff;
	border: 2rpx solid #dddddd;
	border-radius: 12rpx;
	box-sizing: border-box;
}

.notice-input-invalid {
	border-color: #e54d42;
}

.notice-error-text {
	margin-top: 8rpx;
	font-size: 24rpx;
	color: #e54d42;
}

.notice-picker {
	height: 76rpx;
	padding: 0 20rpx;
	display: flex;
	align-items: center;
	background-color: #ffffff;
	border: 2rpx solid #dddddd;
	border-radius: 12rpx;
	box-sizing: border-box;
}

.notice-picker-text {
	font-size: 28rpx;
	color: #333333;
}

.notice-status-hint {
	font-size: 24rpx;
	color: #999999;
	margin-bottom: 24rpx;
}

.notice-cover-hint {
	font-size: 24rpx;
	color: #999999;
	margin-bottom: 12rpx;
}

.notice-covers {
	margin-bottom: 12rpx;
}

.notice-cover-image {
	width: 100%;
	height: 320rpx;
	margin-bottom: 12rpx;
	border-radius: 12rpx;
}

.notice-button {
	display: flex;
	align-items: center;
	justify-content: center;
	height: 76rpx;
	padding: 0 32rpx;
	border-radius: 12rpx;
	box-sizing: border-box;
}

.notice-button-primary {
	background-color: #07c160;
}

.notice-button-ghost {
	background-color: #ffffff;
	border: 2rpx solid #07c160;
}

.notice-button-text {
	font-size: 28rpx;
	color: #ffffff;
}

.notice-button-text-ghost {
	color: #07c160;
}

.notice-actions {
	margin-top: 8rpx;
}
</style>

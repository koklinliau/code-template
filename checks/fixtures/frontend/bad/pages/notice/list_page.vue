<template>
	<view class="flex">
		<text class="notice-underscore-title">{{ title }}</text>
	</view>
</template>

<script>
export default {
	name: 'list-page',
	data() {
		return { title: '' }
	}
}
</script>

<style scoped>
.notice-underscore-title {
	color: #333333;
}
</style>

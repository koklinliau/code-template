<template>
	<view class="flex">
		<text class="notice-title">{{ title }}</text>
	</view>
</template>

<script>
export default {
	name: 'ListPage',
	data() {
		return { title: '' }
	}
}
</script>

<style scoped>
.notice-title {
	color: #333333;
}
</style>

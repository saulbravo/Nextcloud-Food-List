const webpackConfig = require('@nextcloud/webpack-vue-config')

module.exports = webpackConfig({
	entry: {
		main: './js/main.js',
	},
})


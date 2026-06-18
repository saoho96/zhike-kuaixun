// pages/webview/webview.js
Page({
  data: {
    url: '',
    title: ''
  },

  onLoad(options) {
    if (options.url) {
      const url = decodeURIComponent(options.url);
      this.setData({ url });
      // 设置页面标题
      if (options.title) {
        this.setData({ title: decodeURIComponent(options.title) });
        wx.setNavigationBarTitle({ title: decodeURIComponent(options.title) });
      }
    }
  },

  onError(e) {
    console.error('WebView加载失败', e);
    wx.showToast({ title: '页面加载失败', icon: 'none' });
  },

  onShareAppMessage() {
    return {
      title: this.data.title || '智科快讯',
      path: '/pages/index/index'
    };
  }
});

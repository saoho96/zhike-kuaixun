// pages/profile/profile.js
const api = require('../../utils/api.js');
const util = require('../../utils/util.js');

Page({
  data: {
    isLogin: false,
    userInfo: null,
    favorites: [],
    history: [],
    activeTab: 'favorites', // favorites / history
    pushSettings: {
      morning: true,
      evening: true,
      breaking: true
    },
    loading: false,
    hasMore: true,
    page: 1,
    pageSize: 10,
    showVipPanel: false
  },

  onLoad() {
    this.checkLoginStatus();
  },

  onShow() {
    if (typeof this.getTabBar === 'function' && this.getTabBar()) {
      this.getTabBar().setData({ selected: 2 });
    }
    this.checkLoginStatus();
    if (getApp().globalData.isLogin) {
      this.loadPushSettings();
    }
  },

  // 检查登录状态
  checkLoginStatus() {
    const isLogin = getApp().globalData.isLogin;
    const userInfo = getApp().globalData.userInfo;
    this.setData({
      isLogin: isLogin,
      userInfo: userInfo
    });
    if (isLogin) {
      this.loadData();
    }
  },

  // 加载数据
  loadData() {
    if (this.data.activeTab === 'favorites') {
      this.loadFavorites();
    } else {
      this.loadHistory();
    }
  },

  // 加载收藏列表
  loadFavorites() {
    this.setData({ loading: true });
    api.getFavorites(this.data.page, this.data.pageSize).then(res => {
      if (res) {
        this.setData({
          favorites: this.data.page === 1 ? res.list : this.data.favorites.concat(res.list),
          hasMore: res.list.length >= this.data.pageSize,
          loading: false
        });
      }
    }).catch(() => {
      this.setData({ loading: false });
    });
  },

  // 加载浏览记录
  loadHistory() {
    this.setData({ loading: true });
    api.getHistory(this.data.page, this.data.pageSize).then(res => {
      if (res) {
        this.setData({
          history: this.data.page === 1 ? res.list : this.data.history.concat(res.list),
          hasMore: res.list.length >= this.data.pageSize,
          loading: false
        });
      }
    }).catch(() => {
      this.setData({ loading: false });
    });
  },

  // 切换Tab
  onTabChange(e) {
    const tab = e.currentTarget.dataset.tab;
    if (tab === this.data.activeTab) return;
    this.setData({
      activeTab: tab,
      page: 1,
      hasMore: true,
      favorites: [],
      history: []
    });
    this.loadData();
  },

  // 点击收藏/历史条目
  onItemTap(e) {
    const id = e.currentTarget.dataset.id;
    util.goDetail(id, 'news');
  },

  // 切换推送开关
  onPushToggle(e) {
    const type = e.currentTarget.dataset.type;
    const key = type === 'morning' ? 'pushSettings.morning' :
                 type === 'evening' ? 'pushSettings.evening' : 'pushSettings.breaking';
    const newVal = !this.data.pushSettings[type];
    const update = {};
    update['pushSettings.' + type] = newVal;
    this.setData(update);
    // 保存设置
    api.updatePushSettings(this.data.pushSettings).catch(() => {
      // 回滚
      update['pushSettings.' + type] = !newVal;
      this.setData(update);
      util.showToast('设置失败');
    });
  },

  // 加载推送设置
  loadPushSettings() {
    api.getPushSettings().then(res => {
      if (res) {
        this.setData({ pushSettings: res });
      }
    }).catch(() => {});
  },

  // 开通VIP
  onVipTap() {
    this.setData({ showVipPanel: true });
  },

  // 关闭VIP面板
  onCloseVip() {
    this.setData({ showVipPanel: false });
  },

  // 选择VIP套餐
  onVipSelect(e) {
    const plan = e.currentTarget.dataset.plan;
    // 跳转支付（实际对接微信支付）
    util.showToast('正在对接支付...');
    // 实际项目中这里调用后端创建订单接口，然后调起微信支付
  },

  // 关于我们
  onAboutTap() {
    wx.showModal({
      title: '关于智科快讯',
      content: '智科快讯小程序 v1.0.0\n聚合AI科技前沿资讯，每日早8:00/晚19:00推送。',
      showCancel: false
    });
  },

  // 隐私政策
  onPrivacyTap() {
    // 跳转PC端隐私政策页面（小程序内可打开网页）
    wx.navigateTo({
      url: '/pages/webview/webview?url=' + encodeURIComponent('https://your-domain.com/pages/privacy.html')
    });
  },

  // 清除缓存
  onClearCache() {
    wx.showModal({
      title: '提示',
      content: '确定要清除本地缓存吗？',
      success: (res) => {
        if (res.confirm) {
          wx.clearStorageSync();
          util.showToast('缓存已清除', 'success');
          this.checkLoginStatus();
        }
      }
    });
  },

  // 分享
  onShareAppMessage() {
    return util.getShareConfig('智科快讯 - AI科技前沿资讯', '/pages/index/index');
  }
});

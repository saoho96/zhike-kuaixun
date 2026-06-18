// app.js
App({
  onLaunch() {
    // 检查登录状态
    this.checkLogin();
    // 获取系统信息
    this.getSystemInfo();
  },

  globalData: {
    userInfo: null,
    isLogin: false,
    token: '',
    baseUrl: 'https://your-domain.com/api', // 替换为实际域名
    categories: [],
    systemInfo: null
  },

  // 检查登录状态
  checkLogin() {
    const token = wx.getStorageSync('token');
    if (token) {
      this.globalData.token = token;
      this.globalData.isLogin = true;
      // 验证token是否有效
      this.validateToken(token);
    } else {
      // 自动登录（微信小程序一键登录）
      this.wxLogin();
    }
  },

  // 微信登录
  wxLogin() {
    wx.login({
      success: (res) => {
        if (res.code) {
          // 发送code到后端换取openid和token
          wx.request({
            url: this.globalData.baseUrl + '/user/wx-login',
            method: 'POST',
            data: { code: res.code },
            success: (loginRes) => {
              if (loginRes.data.code === 200) {
                const { token, user } = loginRes.data.data;
                wx.setStorageSync('token', token);
                this.globalData.token = token;
                this.globalData.isLogin = true;
                this.globalData.userInfo = user;
              }
            }
          });
        }
      }
    });
  },

  // 验证token有效性
  validateToken(token) {
    wx.request({
      url: this.globalData.baseUrl + '/user/info',
      method: 'GET',
      header: { 'Authorization': 'Bearer ' + token },
      success: (res) => {
        if (res.data.code === 200) {
          this.globalData.userInfo = res.data.data;
          this.globalData.isLogin = true;
        } else {
          // token失效，重新登录
          wx.removeStorageSync('token');
          this.globalData.token = '';
          this.globalData.isLogin = false;
          this.wxLogin();
        }
      },
      fail: () => {
        // 网络错误，使用本地存储的用户信息
        const userInfo = wx.getStorageSync('userInfo');
        if (userInfo) {
          this.globalData.userInfo = userInfo;
          this.globalData.isLogin = true;
        }
      }
    });
  },

  // 获取系统信息
  getSystemInfo() {
    try {
      const systemInfo = wx.getSystemInfoSync();
      this.globalData.systemInfo = systemInfo;
    } catch (e) {
      console.error('获取系统信息失败', e);
    }
  }
});

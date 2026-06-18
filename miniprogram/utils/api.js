// utils/api.js - API请求封装
const app = getApp();

const BASE_URL = 'https://your-domain.com/api'; // 替换为实际域名

/**
 * 通用请求封装
 * @param {Object} options
 * @param {string} options.url - 接口路径
 * @param {string} options.method - 请求方法
 * @param {Object} options.data - 请求数据
 * @param {boolean} options.needToken - 是否需要token
 */
function request(options) {
  return new Promise((resolve, reject) => {
    const token = wx.getStorageSync('token') || '';
    const header = {
      'Content-Type': 'application/json'
    };
    if (options.needToken && token) {
      header['Authorization'] = 'Bearer ' + token;
    }

    wx.request({
      url: BASE_URL + options.url,
      method: options.method || 'GET',
      data: options.data || {},
      header: header,
      timeout: 10000,
      success: (res) => {
        if (res.statusCode === 200) {
          const body = res.data;
          if (body.code === 200) {
            resolve(body.data);
          } else if (body.code === 401) {
            // token失效，重新登录
            wx.removeStorageSync('token');
            app.globalData.token = '';
            app.globalData.isLogin = false;
            app.wxLogin();
            reject(new Error('登录已过期，请重新打开小程序'));
          } else {
            reject(new Error(body.message || '请求失败'));
          }
        } else {
          reject(new Error('网络错误：' + res.statusCode));
        }
      },
      fail: (err) => {
        reject(new Error(err.errMsg || '网络连接失败'));
      }
    });
  });
}

// ===== 新闻接口 =====
// 获取新闻列表
function getNewsList(params) {
  return request({
    url: '/news/list',
    method: 'GET',
    data: params,
    needToken: false
  });
}

// 获取置顶新闻
function getTopNews() {
  return request({
    url: '/news/top',
    method: 'GET',
    needToken: false
  });
}

// 获取重大动态
function getBreakingNews() {
  return request({
    url: '/news/breaking',
    method: 'GET',
    needToken: false
  });
}

// 获取新闻详情
function getNewsDetail(id) {
  return request({
    url: '/news/detail?id=' + id,
    method: 'GET',
    needToken: false
  });
}

// 获取相关推荐
function getRelatedNews(id) {
  return request({
    url: '/news/related?id=' + id,
    method: 'GET',
    needToken: false
  });
}

// 获取分类列表
function getCategories() {
  return request({
    url: '/news/categories',
    method: 'GET',
    needToken: false
  });
}

// ===== 专栏接口 =====
// 获取专栏列表
function getColumnList(params) {
  return request({
    url: '/column/list',
    method: 'GET',
    data: params,
    needToken: false
  });
}

// 获取专栏详情
function getColumnDetail(id) {
  return request({
    url: '/column/detail?id=' + id,
    method: 'GET',
    needToken: true
  });
}

// ===== 搜索接口 =====
function search(keyword, page, pageSize) {
  return request({
    url: '/search',
    method: 'GET',
    data: { keyword, page, page_size: pageSize },
    needToken: false
  });
}

// ===== 用户接口 =====
// 微信登录
function wxLogin(code) {
  return request({
    url: '/user/wx-login',
    method: 'POST',
    data: { code },
    needToken: false
  });
}

// 获取用户信息
function getUserInfo() {
  return request({
    url: '/user/info',
    method: 'GET',
    needToken: true
  });
}

// 收藏/取消收藏
function toggleFavorite(newsId) {
  return request({
    url: '/user/favorite',
    method: 'POST',
    data: { news_id: newsId },
    needToken: true
  });
}

// 获取收藏列表
function getFavorites(page, pageSize) {
  return request({
    url: '/user/favorites',
    method: 'GET',
    data: { page, page_size: pageSize },
    needToken: true
  });
}

// 获取浏览记录
function getHistory(page, pageSize) {
  return request({
    url: '/user/history',
    method: 'GET',
    data: { page, page_size: pageSize },
    needToken: true
  });
}

// 点赞/取消点赞
function toggleLike(newsId) {
  return request({
    url: '/user/like',
    method: 'POST',
    data: { news_id: newsId },
    needToken: true
  });
}

// 上报浏览记录
function reportView(newsId) {
  return request({
    url: '/user/view',
    method: 'POST',
    data: { news_id: newsId },
    needToken: true
  });
}

// ===== 推送接口 =====
// 获取推送设置
function getPushSettings() {
  return request({
    url: '/push/settings',
    method: 'GET',
    needToken: true
  });
}

// 更新推送设置
function updatePushSettings(settings) {
  return request({
    url: '/push/settings',
    method: 'POST',
    data: settings,
    needToken: true
  });
}

module.exports = {
  request,
  getNewsList,
  getTopNews,
  getBreakingNews,
  getNewsDetail,
  getRelatedNews,
  getCategories,
  getColumnList,
  getColumnDetail,
  search,
  wxLogin,
  getUserInfo,
  toggleFavorite,
  getFavorites,
  getHistory,
  toggleLike,
  reportView,
  getPushSettings,
  updatePushSettings
};

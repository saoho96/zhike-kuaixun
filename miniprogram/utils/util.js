// utils/util.js - 工具函数

/**
 * 格式化时间为可读字符串
 * @param {string} dateStr - 日期字符串
 * @returns {string}
 */
function formatTime(dateStr) {
  if (!dateStr) return '';
  const date = new Date(dateStr.replace(/-/g, '/'));
  const now = new Date();
  const diff = now - date;
  const minutes = Math.floor(diff / 60000);
  const hours = Math.floor(diff / 3600000);
  const days = Math.floor(diff / 86400000);

  if (minutes < 1) return '刚刚';
  if (minutes < 60) return minutes + '分钟前';
  if (hours < 24) return hours + '小时前';
  if (days < 7) return days + '天前';

  const month = date.getMonth() + 1;
  const day = date.getDate();
  return month + '月' + day + '日';
}

/**
 * 格式化完整时间
 */
function formatFullTime(dateStr) {
  if (!dateStr) return '';
  const date = new Date(dateStr.replace(/-/g, '/'));
  const year = date.getFullYear();
  const month = padZero(date.getMonth() + 1);
  const day = padZero(date.getDate());
  const hour = padZero(date.getHours());
  const minute = padZero(date.getMinutes());
  return year + '-' + month + '-' + day + ' ' + hour + ':' + minute;
}

function padZero(n) {
  return n < 10 ? '0' + n : '' + n;
}

/**
 * 截断文本
 */
function truncate(str, maxLen) {
  if (!str) return '';
  maxLen = maxLen || 50;
  return str.length > maxLen ? str.substring(0, maxLen) + '...' : str;
}

/**
 * 显示Toast提示
 */
function showToast(title, icon) {
  wx.showToast({
    title: title,
    icon: icon || 'none',
    duration: 2000
  });
}

/**
 * 显示加载提示
 */
function showLoading(title) {
  wx.showLoading({
    title: title || '加载中...',
    mask: true
  });
}

/**
 * 隐藏加载提示
 */
function hideLoading() {
  wx.hideLoading();
}

/**
 * 下拉刷新通用处理
 */
function pullDownRefresh(callback) {
  wx.showNavigationBarLoading();
  callback().then(() => {
    wx.hideNavigationBarLoading();
    wx.stopPullDownRefresh();
  }).catch(() => {
    wx.hideNavigationBarLoading();
    wx.stopPullDownRefresh();
  });
}

/**
 * 页面滚动到底部加载更多
 */
function reachBottom(page, total, pageSize) {
  const currentPage = page || 1;
  const totalPages = Math.ceil(total / pageSize);
  return currentPage < totalPages;
}

/**
 * 跳转到详情页
 */
function goDetail(id, type) {
  type = type || 'news';
  if (type === 'news') {
    wx.navigateTo({
      url: '/pages/detail/detail?id=' + id + '&type=news'
    });
  } else {
    wx.navigateTo({
      url: '/pages/detail/detail?id=' + id + '&type=column'
    });
  }
}

/**
 * 分享配置
 */
function getShareConfig(title, path, imageUrl) {
  return {
    title: title || '智科快讯 - AI科技资讯',
    path: path || '/pages/index/index',
    imageUrl: imageUrl || ''
  };
}

module.exports = {
  formatTime: formatTime,
  formatFullTime: formatFullTime,
  truncate: truncate,
  showToast: showToast,
  showLoading: showLoading,
  hideLoading: hideLoading,
  pullDownRefresh: pullDownRefresh,
  reachBottom: reachBottom,
  goDetail: goDetail,
  getShareConfig: getShareConfig
};

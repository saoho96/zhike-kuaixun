// pages/detail/detail.js
const api = require('../../utils/api.js');
const util = require('../../utils/util.js');

Page({
  data: {
    id: 0,
    type: 'news', // news 或 column
    detail: null,
    relatedList: [],
    isFavorited: false,
    isLiked: false,
    isVipLocked: false,
    loading: true,
    showShareMenu: false
  },

  onLoad(options) {
    if (options.id) {
      this.setData({
        id: parseInt(options.id),
        type: options.type || 'news'
      });
      this.loadDetail();
      // 上报浏览记录
      if (getApp().globalData.isLogin) {
        api.reportView(parseInt(options.id));
      }
    }
  },

  onShow() {
    // 检查收藏/点赞状态
    if (this.data.detail) {
      this.checkFavoriteStatus();
    }
  },

  // 加载详情
  loadDetail() {
    this.setData({ loading: true });
    const { id, type } = this.data;

    let promise;
    if (type === 'news') {
      promise = api.getNewsDetail(id);
    } else {
      promise = api.getColumnDetail(id);
    }

    promise.then(res => {
      if (res) {
        // 格式化时间
        if (res.pub_time) {
          res.pub_time_formatted = util.formatFullTime(res.pub_time);
        }
        // 检查VIP锁定
        if (type === 'column' && res.is_vip === 1) {
          const isVip = getApp().globalData.userInfo && getApp().globalData.userInfo.is_vip;
          if (!isVip) {
            this.setData({ isVipLocked: true });
          }
        }
        this.setData({ detail: res, loading: false });
        // 设置页面标题
        wx.setNavigationBarTitle({
          title: res.title ? res.title.substring(0, 20) : '详情'
        });
        // 加载相关推荐
        this.loadRelated();
        // 检查收藏状态
        this.checkFavoriteStatus();
      }
    }).catch(err => {
      util.showToast(err.message || '加载失败');
      this.setData({ loading: false });
    });
  },

  // 加载相关推荐
  loadRelated() {
    const { id, type } = this.data;
    if (type === 'news') {
      api.getRelatedNews(id).then(res => {
        if (res && res.length) {
          this.setData({ relatedList: res });
        }
      });
    }
  },

  // 检查收藏状态
  checkFavoriteStatus() {
    // 从本地缓存判断（实际应从接口获取）
    const favorites = wx.getStorageSync('favorites') || [];
    this.setData({
      isFavorited: favorites.indexOf(this.data.id) > -1
    });
  },

  // 跳转原文
  onOriginalTap() {
    const { detail, type } = this.data;
    if (detail && detail.source_url) {
      // 小程序内无法直接跳转外部链接，提示用户复制链接
      wx.setClipboardData({
        data: detail.source_url,
        success: () => {
          util.showToast('链接已复制，请在浏览器中打开', 'none');
        }
      });
    } else {
      util.showToast('暂无原文链接', 'none');
    }
  },

  // 收藏/取消收藏
  onFavoriteTap() {
    if (!this.checkLogin()) return;
    const { id, isFavorited } = this.data;
    api.toggleFavorite(id).then(() => {
      const favorites = wx.getStorageSync('favorites') || [];
      if (isFavorited) {
        const index = favorites.indexOf(id);
        if (index > -1) favorites.splice(index, 1);
        this.setData({ isFavorited: false });
        util.showToast('已取消收藏');
      } else {
        favorites.push(id);
        this.setData({ isFavorited: true });
        util.showToast('已收藏', 'success');
      }
      wx.setStorageSync('favorites', favorites);
    }).catch(err => {
      util.showToast(err.message || '操作失败');
    });
  },

  // 点赞/取消点赞
  onLikeTap() {
    if (!this.checkLogin()) return;
    const { id, isLiked } = this.data;
    api.toggleLike(id).then(() => {
      if (isLiked) {
        this.setData({ isLiked: false });
        if (this.data.detail.like_count) {
          this.setData({ 'detail.like_count': this.data.detail.like_count - 1 });
        }
      } else {
        this.setData({ isLiked: true });
        if (this.data.detail.like_count !== undefined) {
          this.setData({ 'detail.like_count': this.data.detail.like_count + 1 });
        }
        util.showToast('已点赞', 'success');
      }
    }).catch(err => {
      util.showToast(err.message || '操作失败');
    });
  },

  // 分享
  onShareTap() {
    this.setData({ showShareMenu: true });
  },

  // 关闭分享菜单
  onCloseShare() {
    this.setData({ showShareMenu: false });
  },

  // 微信分享给朋友
  onShareFriend() {
    this.setData({ showShareMenu: false });
    // 触发微信分享
  },

  // 相关推荐点击
  onRelatedTap(e) {
    const id = e.currentTarget.dataset.id;
    wx.redirectTo({
      url: '/pages/detail/detail?id=' + id + '&type=news'
    });
  },

  // 检查登录
  checkLogin() {
    if (!getApp().globalData.isLogin) {
      util.showToast('请先登录');
      return false;
    }
    return true;
  },

  // 页面分享
  onShareAppMessage() {
    const { detail, type } = this.data;
    const title = detail ? detail.title : '智科快讯';
    const path = '/pages/detail/detail?id=' + this.data.id + '&type=' + type;
    return util.getShareConfig(title, path);
  },

  onShareTimeline() {
    const { detail } = this.data;
    return util.getShareConfig(detail ? detail.title : '智科快讯');
  }
});

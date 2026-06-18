// pages/index/index.js
const api = require('../../utils/api.js');
const util = require('../../utils/util.js');

Page({
  data: {
    // 轮播图（置顶新闻）
    banners: [],
    // 重大动态
    breakingNews: [],
    // 当前选中的分类
    activeCategory: 0,
    // 分类列表
    categories: [{ id: 0, name: '推荐' }],
    // 新闻列表
    newsList: [],
    // 加载状态
    loading: false,
    // 是否还有更多
    hasMore: true,
    // 当前页码
    page: 1,
    pageSize: 10,
    // 刷新状态
    isRefreshing: false,
    // 滚动到顶部
    scrollTop: 0,
    showBackTop: false
  },

  onLoad() {
    this.loadCategories();
    this.loadData();
  },

  onShow() {
    // 每次显示页面时刷新数据
    if (typeof this.getTabBar === 'function' && this.getTabBar()) {
      this.getTabBar().setData({ selected: 0 });
    }
  },

  // 下拉刷新
  onPullDownRefresh() {
    this.setData({ page: 1, hasMore: true, newsList: [], breakingNews: [] });
    this.loadData().then(() => {
      wx.stopPullDownRefresh();
    });
  },

  // 上拉加载更多
  onReachBottom() {
    if (this.data.hasMore && !this.data.loading) {
      this.loadMore();
    }
  },

  // 页面滚动
  onPageScroll(e) {
    if (e.scrollTop > 600 && !this.data.showBackTop) {
      this.setData({ showBackTop: true });
    } else if (e.scrollTop <= 600 && this.data.showBackTop) {
      this.setData({ showBackTop: false });
    }
  },

  // 加载分类
  loadCategories() {
    api.getCategories().then(res => {
      const categories = [{ id: 0, name: '推荐' }];
      if (res && res.length) {
        res.forEach(item => {
          categories.push({ id: item.id, name: item.name });
        });
      }
      this.setData({ categories });
    }).catch(() => {
      // 使用默认分类
    });
  },

  // 加载所有数据
  loadData() {
    this.setData({ loading: true });
    const promises = [
      this.loadTopNews(),
      this.loadBreakingNews(),
      this.loadNewsList(true)
    ];
    return Promise.all(promises).then(() => {
      this.setData({ loading: false });
    }).catch(() => {
      this.setData({ loading: false });
    });
  },

  // 加载置顶新闻（轮播）
  loadTopNews() {
    return api.getTopNews().then(res => {
      if (res && res.length) {
        this.setData({ banners: res });
      }
    });
  },

  // 加载重大动态
  loadBreakingNews() {
    return api.getBreakingNews().then(res => {
      if (res && res.length) {
        this.setData({ breakingNews: res });
      }
    });
  },

  // 加载新闻列表
  loadNewsList(isRefresh) {
    const { activeCategory, page, pageSize, newsList } = this.data;
    const categoryId = activeCategory === 0 ? '' : this.data.categories[activeCategory].id;
    return api.getNewsList({
      category_id: categoryId,
      page: isRefresh ? 1 : page,
      page_size: pageSize
    }).then(res => {
      if (res) {
        const newList = isRefresh ? res.list : newsList.concat(res.list);
        this.setData({
          newsList: newList,
          hasMore: res.list.length >= pageSize,
          page: isRefresh ? 2 : page + 1
        });
      }
    }).catch(err => {
      util.showToast(err.message || '加载失败');
    });
  },

  // 加载更多
  loadMore() {
    if (this.data.loading) return;
    this.setData({ loading: true });
    this.loadNewsList(false).then(() => {
      this.setData({ loading: false });
    }).catch(() => {
      this.setData({ loading: false });
    });
  },

  // 切换分类
  onCategoryTap(e) {
    const index = e.currentTarget.dataset.index;
    if (index === this.data.activeCategory) return;
    this.setData({
      activeCategory: index,
      page: 1,
      hasMore: true,
      newsList: []
    });
    this.loadNewsList(true);
  },

  // 点击轮播图
  onBannerTap(e) {
    const id = e.currentTarget.dataset.id;
    util.goDetail(id, 'news');
  },

  // 点击新闻卡片
  onNewsTap(e) {
    const id = e.currentTarget.dataset.id;
    util.goDetail(id, 'news');
  },

  // 点击重大动态
  onBreakingTap(e) {
    const id = e.currentTarget.dataset.id;
    util.goDetail(id, 'news');
  },

  // 回到顶部
  onBackTop() {
    wx.pageScrollTo({ scrollTop: 0, duration: 300 });
  },

  // 搜索
  onSearchTap() {
    wx.navigateTo({
      url: '/pages/search/search'
    });
  },

  // 分享
  onShareAppMessage() {
    return util.getShareConfig('智科快讯 - AI科技前沿资讯', '/pages/index/index');
  },

  onShareTimeline() {
    return util.getShareConfig('智科快讯 - AI科技前沿资讯');
  }
});

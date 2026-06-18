// pages/category/category.js
const api = require('../../utils/api.js');
const util = require('../../utils/util.js');

Page({
  data: {
    // 分类列表
    categories: [],
    // 当前选中分类
    activeCategory: 0,
    // 当前分类下的新闻
    newsList: [],
    // 专栏列表
    columnList: [],
    // 当前Tab：news / columns
    activeTab: 'news',
    // 加载状态
    loading: false,
    hasMore: true,
    page: 1,
    pageSize: 10
  },

  onLoad() {
    this.loadCategories();
  },

  onShow() {
    if (typeof this.getTabBar === 'function' && this.getTabBar()) {
      this.getTabBar().setData({ selected: 1 });
    }
  },

  onPullDownRefresh() {
    this.setData({ page: 1, hasMore: true, newsList: [] });
    this.loadContent().then(() => {
      wx.stopPullDownRefresh();
    });
  },

  onReachBottom() {
    if (this.data.hasMore && !this.data.loading && this.data.activeTab === 'news') {
      this.loadMore();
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
      this.loadContent();
    }).catch(() => {
      this.setData({ categories: [{ id: 0, name: '推荐' }] });
      this.loadContent();
    });
  },

  // 加载内容
  loadContent() {
    if (this.data.activeTab === 'news') {
      return this.loadNews();
    } else {
      return this.loadColumns();
    }
  },

  // 加载新闻
  loadNews() {
    this.setData({ loading: true });
    const categoryId = this.data.activeCategory === 0 ? '' : this.data.categories[this.data.activeCategory].id;
    return api.getNewsList({
      category_id: categoryId,
      page: this.data.page,
      page_size: this.data.pageSize
    }).then(res => {
      if (res) {
        this.setData({
          newsList: this.data.page === 1 ? res.list : this.data.newsList.concat(res.list),
          hasMore: res.list.length >= this.data.pageSize,
          loading: false
        });
      }
    }).catch(err => {
      util.showToast(err.message || '加载失败');
      this.setData({ loading: false });
    });
  },

  // 加载专栏
  loadColumns() {
    this.setData({ loading: true });
    return api.getColumnList({
      page: 1,
      page_size: 20
    }).then(res => {
      if (res) {
        this.setData({
          columnList: res.list || res,
          loading: false
        });
      }
    }).catch(() => {
      this.setData({ loading: false });
    });
  },

  // 加载更多
  loadMore() {
    this.setData({ page: this.data.page + 1 });
    this.loadNews();
  },

  // 切换Tab
  onTabChange(e) {
    const tab = e.currentTarget.dataset.tab;
    if (tab === this.data.activeTab) return;
    this.setData({
      activeTab: tab,
      page: 1,
      hasMore: true,
      newsList: [],
      columnList: []
    });
    this.loadContent();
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
    this.loadNews();
  },

  // 点击新闻
  onNewsTap(e) {
    const id = e.currentTarget.dataset.id;
    util.goDetail(id, 'news');
  },

  // 点击专栏
  onColumnTap(e) {
    const id = e.currentTarget.dataset.id;
    util.goDetail(id, 'column');
  },

  // 分享
  onShareAppMessage() {
    return util.getShareConfig('智科快讯 - 科技资讯分类', '/pages/category/category');
  }
});

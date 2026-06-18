// pages/search/search.js
const api = require('../../utils/api.js');
const util = require('../../utils/util.js');

Page({
  data: {
    keyword: '',
    results: [],
    loading: false,
    searched: false,
    hotKeywords: ['AI大模型', '英伟达', 'OpenAI', '特斯拉', '苹果 WWDC', '量子计算', '芯片制造', '自动驾驶']
  },

  onLoad() {},

  // 输入事件
  onInput(e) {
    this.setData({ keyword: e.detail.value });
  },

  // 清空输入
  onClear() {
    this.setData({ keyword: '', results: [], searched: false });
  },

  // 执行搜索
  onSearch() {
    const keyword = this.data.keyword.trim();
    if (!keyword) {
      util.showToast('请输入搜索关键词');
      return;
    }
    this.setData({ loading: true, searched: true });
    api.search(keyword, 1, 20).then(res => {
      if (res) {
        this.setData({ results: res.list || res, loading: false });
      }
    }).catch(err => {
      util.showToast(err.message || '搜索失败');
      this.setData({ loading: false });
    });
  },

  // 点击热门关键词
  onHotTap(e) {
    const keyword = e.currentTarget.dataset.keyword;
    this.setData({ keyword });
    this.onSearch();
  },

  // 点击结果
  onResultTap(e) {
    const id = e.currentTarget.dataset.id;
    const type = e.currentTarget.dataset.type || 'news';
    util.goDetail(id, type);
  },

  // 返回
  onBack() {
    wx.navigateBack();
  },

  onShareAppMessage() {
    return util.getShareConfig('智科快讯 - 搜索', '/pages/index/index');
  }
});

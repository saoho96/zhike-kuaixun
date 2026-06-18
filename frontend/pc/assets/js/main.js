/**
 * 智科快讯 - PC端全局JS
 * frontend/pc/assets/js/main.js
 */

const API_BASE = '/api';
let _token = localStorage.getItem('zhike_token');
let _user  = null;

// ===== API请求封装 =====
async function api(method, path, data = null) {
  const opts = {
    method,
    headers: { 'Content-Type': 'application/json' },
  };
  if (_token) opts.headers['Authorization'] = 'Bearer ' + _token;
  if (data && method !== 'GET') opts.body = JSON.stringify(data);
  try {
    const res = await fetch(API_BASE + path, opts);
    return await res.json();
  } catch(e) {
    return { code: -1, msg: '网络请求失败' };
  }
}

// ===== Toast通知 =====
function toast(msg, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container';
    document.body.appendChild(container);
  }
  const icons = { success: '✅', error: '❌', info: 'ℹ️' };
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.innerHTML = `<span>${icons[type]||'💬'}</span><span>${msg}</span>`;
  container.appendChild(t);
  setTimeout(() => t.remove(), 3200);
}

// ===== 时间格式化 =====
function timeAgo(dateStr) {
  const now = Date.now();
  const date = new Date(dateStr).getTime();
  const diff = Math.floor((now - date) / 1000);
  if (diff < 60) return '刚刚';
  if (diff < 3600) return Math.floor(diff/60) + '分钟前';
  if (diff < 86400) return Math.floor(diff/3600) + '小时前';
  if (diff < 86400 * 7) return Math.floor(diff/86400) + '天前';
  return new Date(dateStr).toLocaleDateString('zh-CN');
}

// ===== 数字格式化 =====
function numFormat(n) {
  if (n >= 10000) return (n / 10000).toFixed(1) + 'w';
  if (n >= 1000) return (n / 1000).toFixed(1) + 'k';
  return n;
}

// ===== 用户状态管理 =====
async function loadUser() {
  if (!_token) return;
  const res = await api('GET', '/user/info');
  if (res.code === 0) {
    _user = res.data;
    updateHeaderUserUI();
  } else {
    _token = null;
    localStorage.removeItem('zhike_token');
  }
}

function updateHeaderUserUI() {
  const loginBtn  = document.getElementById('header-login-btn');
  const userBox   = document.getElementById('header-user-box');
  if (!loginBtn || !userBox) return;
  if (_user) {
    loginBtn.style.display = 'none';
    userBox.style.display  = 'flex';
    const nick = userBox.querySelector('.user-nick');
    if (nick) nick.textContent = _user.nickname || '用户';
    const memberBadge = userBox.querySelector('.member-badge');
    if (memberBadge) memberBadge.style.display = _user.is_member ? 'inline-flex' : 'none';
  } else {
    loginBtn.style.display = 'flex';
    userBox.style.display  = 'none';
  }
}

// ===== 登录弹窗 =====
function showLogin() {
  const overlay = document.getElementById('login-modal');
  if (overlay) overlay.classList.add('show');
}
function hideLogin() {
  const overlay = document.getElementById('login-modal');
  if (overlay) overlay.classList.remove('show');
}

async function doLogin(email, password) {
  const res = await api('POST', '/user/login', { email, password });
  if (res.code === 0) {
    _token = res.data.token;
    _user  = res.data.user;
    localStorage.setItem('zhike_token', _token);
    updateHeaderUserUI();
    hideLogin();
    toast('登录成功，欢迎回来！', 'success');
  } else {
    toast(res.msg || '登录失败', 'error');
  }
}

async function doRegister(email, password, nickname) {
  const res = await api('POST', '/user/register', { email, password, nickname });
  if (res.code === 0) {
    _token = res.data.token;
    _user  = res.data.user;
    localStorage.setItem('zhike_token', _token);
    updateHeaderUserUI();
    hideLogin();
    toast('注册成功！', 'success');
  } else {
    toast(res.msg || '注册失败', 'error');
  }
}

function logout() {
  _token = null;
  _user  = null;
  localStorage.removeItem('zhike_token');
  updateHeaderUserUI();
  toast('已退出登录', 'info');
  setTimeout(() => location.reload(), 800);
}

// ===== 收藏操作 =====
async function toggleFavorite(contentType, contentId, btn) {
  if (!_user) { showLogin(); return; }
  const isFav = btn.classList.contains('favorited');
  if (isFav) {
    // 先拿到收藏ID (简化：直接发delete based on content)
    const res = await api('POST', '/user/favorite', { content_type: contentType, content_id: contentId });
    toast('操作成功', 'success');
  } else {
    const res = await api('POST', '/user/favorite', { content_type: contentType, content_id: contentId });
    if (res.code === 0) {
      btn.classList.add('favorited');
      toast('收藏成功', 'success');
    } else {
      toast(res.msg, 'error');
    }
  }
}

// ===== 点赞操作 =====
async function toggleLike(contentType, contentId, btn) {
  if (!_user) { showLogin(); return; }
  const res = await api('POST', '/user/like', { content_type: contentType, content_id: contentId });
  if (res.code === 0) {
    btn.classList.toggle('liked', res.data.liked);
    const count = btn.querySelector('.like-count');
    if (count) {
      let n = parseInt(count.textContent) || 0;
      count.textContent = res.data.liked ? n + 1 : Math.max(0, n - 1);
    }
  }
}

// ===== 搜索 =====
function initSearch() {
  const input = document.getElementById('search-input');
  const btn   = document.getElementById('search-btn');
  if (!input) return;
  const doSearch = () => {
    const kw = input.value.trim();
    if (!kw) { toast('请输入搜索关键词', 'info'); return; }
    location.href = `/pages/search.html?keyword=${encodeURIComponent(kw)}`;
  };
  if (btn) btn.addEventListener('click', doSearch);
  input.addEventListener('keydown', e => { if (e.key === 'Enter') doSearch(); });
}

// ===== 登录表单初始化 =====
function initLoginModal() {
  const closeBtn = document.getElementById('modal-close');
  const loginForm = document.getElementById('login-form');
  const registerForm = document.getElementById('register-form');
  const toRegister = document.getElementById('to-register');
  const toLogin    = document.getElementById('to-login');

  if (closeBtn) closeBtn.addEventListener('click', hideLogin);
  document.getElementById('login-modal')?.addEventListener('click', e => {
    if (e.target.id === 'login-modal') hideLogin();
  });

  if (loginForm) {
    loginForm.addEventListener('submit', async e => {
      e.preventDefault();
      const email    = loginForm.querySelector('[name="email"]').value.trim();
      const password = loginForm.querySelector('[name="password"]').value;
      await doLogin(email, password);
    });
  }

  if (registerForm) {
    registerForm.addEventListener('submit', async e => {
      e.preventDefault();
      const email    = registerForm.querySelector('[name="email"]').value.trim();
      const password = registerForm.querySelector('[name="password"]').value;
      const nickname = registerForm.querySelector('[name="nickname"]').value.trim();
      await doRegister(email, password, nickname);
    });
  }

  if (toRegister) toRegister.addEventListener('click', () => {
    document.getElementById('login-panel').style.display = 'none';
    document.getElementById('register-panel').style.display = 'block';
  });
  if (toLogin) toLogin.addEventListener('click', () => {
    document.getElementById('register-panel').style.display = 'none';
    document.getElementById('login-panel').style.display = 'block';
  });

  const loginBtnHeader = document.getElementById('header-login-btn');
  if (loginBtnHeader) loginBtnHeader.addEventListener('click', showLogin);

  const logoutBtn = document.getElementById('logout-btn');
  if (logoutBtn) logoutBtn.addEventListener('click', logout);
}

// ===== 分页组件 =====
function renderPagination(container, currentPage, totalPages, onChange) {
  if (totalPages <= 1) { container.innerHTML = ''; return; }
  let html = '';
  const btnCls = (p, label, disabled = false, active = false) =>
    `<button class="page-btn${active?' active':''}${disabled?' disabled':''}" ${disabled?'disabled':''} data-page="${p}">${label}</button>`;

  html += btnCls(currentPage - 1, '‹', currentPage <= 1);

  const range = [];
  if (totalPages <= 7) {
    for (let i = 1; i <= totalPages; i++) range.push(i);
  } else {
    range.push(1);
    if (currentPage > 4) range.push('...');
    for (let i = Math.max(2, currentPage-2); i <= Math.min(totalPages-1, currentPage+2); i++) range.push(i);
    if (currentPage < totalPages - 3) range.push('...');
    range.push(totalPages);
  }

  for (const p of range) {
    if (p === '...') html += `<span style="padding:0 4px;color:#9ba8be">…</span>`;
    else html += btnCls(p, p, false, p === currentPage);
  }

  html += btnCls(currentPage + 1, '›', currentPage >= totalPages);
  container.innerHTML = html;
  container.querySelectorAll('.page-btn:not(.disabled)').forEach(btn => {
    btn.addEventListener('click', () => onChange(parseInt(btn.dataset.page)));
  });
}

// ===== 浏览记录上报 =====
async function recordHistory(contentType, contentId) {
  if (!_user) return;
  await api('POST', '/user/history', { content_type: contentType, content_id: contentId });
}

// ===== 初始化 =====
document.addEventListener('DOMContentLoaded', () => {
  loadUser();
  initSearch();
  initLoginModal();
});

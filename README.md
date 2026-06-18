# 智科快讯 - AI 科技资讯平台

> 个人开发项目，包含 PC 官网 + 微信小程序 + 自动化采集推送

## 项目结构

```
zhike-kuaixun/
├── backend/                # PHP 后端 API
│   ├── config/            # 数据库 & 应用配置
│   ├── core/              # DB / Cache / JWT / Response 封装
│   └── api/              # RESTful API 接口
├── frontend/
│   ├── pc/               # PC 端 H5 页面
│   │   ├── assets/        # CSS / JS / 图片
│   │   └── pages/        # 首页 / 列表 / 详情 / 用户中心 / 合规页
│   └── admin/            # 后台管理系统（单页应用）
├── miniprogram/           # 微信小程序源码
│   ├── pages/            # 首页 / 分类 / 详情 / 个人中心 / 搜索
│   ├── utils/            # API 封装 / 工具函数
│   └── assets/           # 图标 / 占位图
├── scripts/               # Python 自动化脚本
│   ├── fetch_news.py     # 新闻采集（RSS/API）
│   ├── push_news.py      # 微信推送
│   ├── config.py         # 脚本配置
│   └── db.py            # 数据库操作封装
├── database/
│   └── init.sql          # 数据库初始化（15 张表）
├── deploy/                # 部署配置
│   ├── nginx.conf        # Nginx 反向代理配置
│   └── crontab.txt      # 定时任务示例
└── docs/                 # 文档
    ├── deployment.md     # 部署文档
    └── compliance.md     # 合规性说明
```

## 快速开始

### 1. 数据库初始化

```bash
mysql -u root -p
CREATE DATABASE zhike_kuaixun CHARACTER SET utf8mb4;
exit;
mysql -u root -p zhike_kuaixun < database/init.sql
```

### 2. 配置后端

```bash
# 修改数据库连接
vim backend/config/database.php

# 修改应用配置（JWT密钥、微信配置等）
vim backend/config/app.php
```

### 3. 配置采集脚本

```bash
cd scripts
cp .env.example .env
vim .env   # 填入数据库和微信配置
pip install -r requirements.txt
```

### 4. 启动采集测试

```bash
python3 fetch_news.py
```

## 技术规范

| 模块 | 技术栈 |
|------|--------|
| 后端 API | PHP 8.1 + PDO + JWT + Redis |
| PC 前端 | 原生 HTML5 + CSS3 + Vanilla JS |
| 小程序 | 微信小程序原生框架 |
| 采集脚本 | Python 3.10 + feedparser + requests |
| 数据库 | MySQL 8.0（InnoDB + FULLTEXT） |
| 缓存 | Redis 6.0+ |
| Web 服务 | Nginx + PHP-FPM |

## 功能清单

- [x] 新闻采集（RSS 多源）
- [x] 内容去重（SHA256 哈希）
- [x] 重大动态标记 + 即时推送
- [x] 早 8:00 / 晚 19:00 定时推送
- [x] 用户收藏 / 浏览记录 / 点赞
- [x] 会员体系（月度 ¥9.9 / 年度 ¥99）
- [x] VIP 专栏内容锁定
- [x] SEO 优化（伪静态 + sitemap.xml）
- [x] 后台管理系统
- [x] 合规页面（隐私政策 / 用户协议 / 免责声明）

## 上线前检查清单

- [ ] 替换 `backend/config/app.php` 中的 JWT 密钥
- [ ] 修改后台默认密码（admin / admin123）
- [ ] 申请微信小程序 AppID 和 AppSecret
- [ ] 申请微信订阅消息模板 ID
- [ ] 完成 ICP 备案 + 公安联网备案
- [ ] 替换 `miniprogram/app.json` 中的 `baseUrl` 为实际域名
- [ ] 准备 TabBar 图标（如自动生成的图标不满意可替换）
- [ ] 完成百度联盟备案（PC 端广告）
- [ ] 完成微信认证（小程序流量主）

## 定时任务

```bash
# 查看 crontab 配置示例
cat deploy/crontab.txt
```

## 联系方式

- 项目作者：（待填写）
- 版权投诉：copyright@zhike-kuaixun.com

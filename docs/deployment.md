# 智科快讯 - 部署文档

## 服务器环境要求

| 组件 | 版本要求 |
|--------|------------|
| OS | Ubuntu 20.04+ / CentOS 7+ |
| Nginx | 1.18+ |
| PHP | 8.1+（需开启 pdo_mysql、redis、json 扩展） |
| MySQL | 8.0+ |
| Redis | 6.0+ |
| Python | 3.10+ |
| SSL | Let's Encrypt（免费） |

## 部署步骤

### 1. 安装依赖

```bash
# Ubuntu
sudo apt update
sudo apt install -y nginx mysql-server redis-server php8.1 php8.1-fpm php8.1-mysql php8.1-redis

# 安装 Python 依赖
pip3 install -r scripts/requirements.txt
```

### 2. 数据库初始化

```bash
mysql -u root -p
CREATE DATABASE zhike_kuaixun CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
exit;

# 导入表结构
mysql -u root -p zhike_kuaixun < database/init.sql
```

### 3. 配置文件修改

```bash
# 后端配置
vim backend/config/database.php
vim backend/config/app.php

# 脚本配置
cd scripts
cp .env.example .env
vim .env
```

### 4. 部署代码

```bash
# 假设代码位于 /var/www/zhike-kuaixun
sudo cp -r zhike-kuaixun /var/www/

# 设置权限
sudo chown -R www-data:www-data /var/www/zhike-kuaixun/backend/logs
sudo chmod -R 755 /var/www/zhike-kuaixun
```

### 5. Nginx 配置

```bash
# 复制配置
sudo cp deploy/nginx.conf /etc/nginx/sites-available/zhike-kuaixun
sudo ln -s /etc/nginx/sites-available/zhike-kuaixun /etc/nginx/sites-enabled/

# 测试并重启
sudo nginx -t
sudo systemctl restart nginx
```

### 6. PHP-FPM 配置

```bash
# 修改 php-fpm 池配置（根据流量调整）
sudo vim /etc/php/8.1/fpm/pool.d/www.conf

# 重启
sudo systemctl restart php8.1-fpm
```

### 7. 配置定时任务

```bash
# 编辑 crontab
crontab -e

# 粘贴 deploy/crontab.txt 中的内容
```

### 8. 微信小程序配置

1. 登录 [微信小程序后台](https://mp.weixin.qq.com)
2. 开发 → 开发管理 → 开发设置 → 获取 AppID 和 AppSecret
3. 填入 `scripts/.env` 中的 `WX_APPID` 和 `WX_SECRET`
4. 在「订阅消息」中申请推送模板，填入 `WX_PUSH_TEMPLATE_ID`
5. 在「开发管理 → 开发设置 → 服务器域名」中添加 API 域名

### 9. 后台管理员初始化

```bash
# 默认管理员账号（见 database/init.sql）：
# 用户名：admin
# 密码：admin123
# 登录后请立即修改密码！
```

## 验证部署

```bash
# 1. 检查 API 是否正常
curl https://your-domain.com/api/news/categories

# 2. 检查后台能否访问
# 浏览器访问：https://your-domain.com/admin/

# 3. 手动执行一次采集测试
cd /var/www/zhike-kuaixun/scripts
python3 fetch_news.py

# 4. 检查日志
tail -f scripts/fetch_news.log
```

## 备份策略

```bash
# 数据库每日备份（添加到 crontab）
0 2 * * * mysqldump -u root -pPASSWORD zhike_kuaixun | gzip > /backup/zhike_$(date +\%Y\%m\%d).sql.gz

# 保留最近7天备份
0 3 * * * find /backup -name "zhike_*.sql.gz" -mtime +7 -delete
```

## 故障排查

| 问题 | 排查方法 |
|------|------------|
| API 返回 500 | 检查 `backend/logs/` 错误日志 |
| 采集失败 | 检查 `scripts/fetch_news.log` |
| 推送失败 | 检查 `scripts/push_news.log` 和微信 token 是否过期 |
| 页面打不开 | `nginx -t` 检查配置，`systemctl status nginx` 检查服务状态 |

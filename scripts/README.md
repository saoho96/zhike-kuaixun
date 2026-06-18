# 智科快讯 - Python 自动化脚本

## 功能说明

本目录包含以下自动化脚本：

| 脚本 | 功能 | 用法 |
|------|------|------|
| `fetch_news.py` | 新闻采集（RSS/API） | `python fetch_news.py` |
| `push_news.py` | 微信推送 | `python push_news.py morning` |
| `config.py` | 全局配置 | 修改后重启脚本生效 |
| `db.py` | 数据库操作封装 | 内部模块 |

## 环境准备

```bash
# 安装依赖
pip install -r requirements.txt

# 复制环境变量模板
cp .env.example .env

# 编辑 .env 填入实际配置
vim .env
```

## 新闻采集

### 单次执行
```bash
python fetch_news.py
```

### 守护模式（定时采集）
```bash
python fetch_news.py --daemon
```
> 默认每 30 分钟执行一次，可在 `.env` 中修改 `FETCH_INTERVAL`

### 配置数据源

编辑 `config.py` 中的 `DATA_SOURCES` 列表，支持以下类型：

- **RSS**：填入 RSS 地址，脚本自动解析
- **API**：需要自定义 `fetch_api()` 函数解析接口返回

### 添加数据源（通过后台）

也可以登录后台管理系统，在「数据源配置」中添加/启用数据源。

## 微信推送

### 早间推送（8:00）
```bash
python push_news.py morning
```

### 晚间推送（19:00）
```bash
python push_news.py evening
```

### 重大动态即时推送
```bash
python push_news.py breaking <news_id>
```
> 当后台标记某新闻为「重大动态」时，自动触发此推送

## Cron 定时任务配置

```bash
# 编辑 crontab
crontab -e

# 每30分钟执行一次采集
*/30 * * * * cd /path/to/scripts && /usr/bin/python3 fetch_news.py >> /tmp/fetch.log 2>&1

# 每天早8:00推送
0 8 * * * cd /path/to/scripts && /usr/bin/python3 push_news.py morning >> /tmp/push.log 2>&1

# 每天晚19:00推送
0 19 * * * cd /path/to/scripts && /usr/bin/python3 push_news.py evening >> /tmp/push.log 2>&1
```

## 注意事项

1. **合规采集**：仅存储标题+摘要+封面图，不存储全文，原文跳转来源网站
2. **去重机制**：基于 SHA256 哈希，同一内容不会重复入库
3. **推送频率**：遵守微信订阅消息限制（每用户每天最多3条）
4. **错误处理**：所有异常写入日志文件（`fetch_news.log` / `push_news.log`）

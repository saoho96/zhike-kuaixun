# config.py - 脚本配置
import os
from dotenv import load_dotenv

load_dotenv()

# 数据库配置
DB_HOST = os.getenv('DB_HOST', 'localhost')
DB_PORT = int(os.getenv('DB_PORT', 3306))
DB_USER = os.getenv('DB_USER', 'root')
DB_PASS = os.getenv('DB_PASS', '')
DB_NAME = os.getenv('DB_NAME', 'zhike_kuaixun')

# Redis配置
REDIS_HOST = os.getenv('REDIS_HOST', 'localhost')
REDIS_PORT = int(os.getenv('REDIS_PORT', 6379))
REDIS_DB = int(os.getenv('REDIS_DB', 0))

# API配置
API_BASE = os.getenv('API_BASE', 'https://your-domain.com/api')
JWT_SECRET = os.getenv('JWT_SECRET', 'your-jwt-secret')

# 微信小程序配置（推送用）
WX_APPID = os.getenv('WX_APPID', '')
WX_SECRET = os.getenv('WX_SECRET', '')
WX_PUSH_TEMPLATE_ID = os.getenv('WX_PUSH_TEMPLATE_ID', '')

# 采集配置
FETCH_INTERVAL = int(os.getenv('FETCH_INTERVAL', 30))  # 采集间隔（分钟）
MAX_NEWS_PER_FETCH = int(os.getenv('MAX_NEWS_PER_FETCH', 20))  # 每次最多采集条数
CONTENT_HASH_ALGO = 'sha256'  # 去重哈希算法

# 推送配置
PUSH_MORNING_HOUR = 8   # 早间推送小时
PUSH_MORNING_MIN = 0      # 早间推送分钟
PUSH_EVENING_HOUR = 19   # 晚间推送小时
PUSH_EVENING_MIN = 0      # 晚间推送分钟

# 数据源配置（RSS或API）
DATA_SOURCES = [
    {
        'name': '机器之心',
        'type': 'rss',
        'url': 'https://www.jiqizhixin.com/rss',
        'category': 'AI行业动态',
        'enabled': True
    },
    {
        'name': '量子位',
        'type': 'rss',
        'url': 'https://www.qbitai.com/rss',
        'category': 'AI行业动态',
        'enabled': True
    },
    {
        'name': '36氪',
        'type': 'rss',
        'url': 'https://36kr.com/feed',
        'category': '科技产业',
        'enabled': True
    },
    {
        'name': '虎嗅',
        'type': 'rss',
        'url': 'https://www.huxiu.com/rss/0.xml',
        'category': '深度解读',
        'enabled': True
    },
    {
        'name': '爱范儿',
        'type': 'rss',
        'url': 'https://www.ifanr.com/feed',
        'category': '硬件产品',
        'enabled': True
    }
]

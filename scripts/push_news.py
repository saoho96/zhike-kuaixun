#!/usr/bin/env python3
# push_news.py - 推送脚本
import requests
import logging
from datetime import datetime
import time
import sys

from config import WX_APPID, WX_SECRET, WX_PUSH_TEMPLATE_ID, API_BASE
from db import fetch_all, fetch_one, get_db, get_redis, execute_sql

logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s [%(levelname)s] %(message)s',
    handlers=[
        logging.FileHandler('push_news.log', encoding='utf-8'),
        logging.StreamHandler()
    ]
)
logger = logging.getLogger(__name__)

# 微信access_token缓存
_wx_access_token = None
_wx_token_expire = 0


def get_wx_access_token():
    """获取微信小程序access_token"""
    global _wx_access_token, _wx_token_expire
    now = time.time()
    if _wx_access_token and now < _wx_token_expire:
        return _wx_access_token

    url = f"https://api.weixin.qq.com/cgi-bin/token"
    params = {
        'grant_type': 'client_credential',
        'appid': WX_APPID,
        'secret': WX_SECRET
    }
    try:
        resp = requests.get(url, params=params, timeout=10)
        data = resp.json()
        if 'access_token' in data:
            _wx_access_token = data['access_token']
            _wx_token_expire = now + data.get('expires_in', 7200) - 300
            return _wx_access_token
        else:
            logger.error(f"获取access_token失败: {data}")
            return None
    except Exception as e:
        logger.error(f"获取access_token异常: {e}")
        return None


def send_subscribe_message(openid, template_id, data, page=''):
    """发送订阅消息"""
    token = get_wx_access_token()
    if not token:
        return False

    url = f"https://api.weixin.qq.com/cgi-bin/message/subscribe/send?access_token={token}"
    payload = {
        'touser': openid,
        'template_id': template_id,
        'page': page,
        'data': data
    }
    try:
        resp = requests.post(url, json=payload, timeout=10)
        result = resp.json()
        if result.get('errcode') == 0:
            return True
        else:
            logger.warning(f"推送失败 {openid}: {result}")
            return False
    except Exception as e:
        logger.error(f"发送订阅消息异常: {e}")
        return False


def push_morning():
    """早间推送（8:00）"""
    logger.info("开始早间推送...")
    # 获取昨日热门新闻
    sql = """SELECT id, title FROM news
              WHERE DATE(created_at) = CURDATE() - INTERVAL 1 DAY
              ORDER BY view_count DESC LIMIT 5"""
    news_list = fetch_all(sql)

    if not news_list:
        logger.info("昨日无新闻，跳过早间推送")
        return

    # 获取开启早间推送的用户
    # 实际项目中需要从用户推送设置表读取
    users_sql = """SELECT u.openid, u.nickname
                   FROM users u
                   WHERE u.status = 1"""
    users = fetch_all(users_sql)

    push_count = 0
    for user in users:
        openid = user['openid']
        # 组装推送数据（订阅消息格式）
        data = {
            'thing1': {'value': '智科快讯早间播报'},
            'thing2': {'value': news_list[0]['title'][:20] if news_list else '今日资讯'},
            'time3': {'value': datetime.now().strftime('%H:%M')}
        }
        success = send_subscribe_message(
            openid,
            WX_PUSH_TEMPLATE_ID,
            data,
            page=f"/pages/index/index"
        )
        if success:
            push_count += 1
            # 记录推送日志
            execute_sql(
                """INSERT INTO push_logs (user_id, news_id, push_type, status, created_at)
                   VALUES (%s, %s, 'morning', 1, NOW())""",
                (user.get('id'), news_list[0]['id'] if news_list else 0)
            )
        time.sleep(0.1)  # 控制频率

    logger.info(f"早间推送完成，成功推送{push_count}人")


def push_evening():
    """晚间推送（19:00）"""
    logger.info("开始晚间推送...")
    # 获取今日热门新闻
    sql = """SELECT id, title FROM news
              WHERE DATE(created_at) = CURDATE()
              ORDER BY view_count DESC LIMIT 5"""
    news_list = fetch_all(sql)

    users_sql = """SELECT u.openid FROM users u WHERE u.status = 1"""
    users = fetch_all(users_sql)

    push_count = 0
    for user in users:
        data = {
            'thing1': {'value': '智科快讯晚间播报'},
            'thing2': {'value': news_list[0]['title'][:20] if news_list else '今日资讯'},
            'time3': {'value': datetime.now().strftime('%H:%M')}
        }
        success = send_subscribe_message(
            user['openid'],
            WX_PUSH_TEMPLATE_ID,
            data,
            page=f"/pages/index/index"
        )
        if success:
            push_count += 1
        time.sleep(0.1)

    logger.info(f"晚间推送完成，成功推送{push_count}人")


def push_breaking(news_id):
    """重大动态即时推送"""
    logger.info(f"开始重大动态推送，news_id={news_id}")
    # 获取新闻详情
    news = fetch_one("SELECT title FROM news WHERE id = %s", (news_id,))
    if not news:
        logger.error("新闻不存在")
        return

    # 获取开启突发推送的用户
    users_sql = """SELECT openid FROM users WHERE status = 1"""
    users = fetch_all(users_sql)

    push_count = 0
    for user in users:
        data = {
            'thing1': {'value': '重大科技动态'},
            'thing2': {'value': news['title'][:20]},
            'time3': {'value': datetime.now().strftime('%H:%M')}
        }
        success = send_subscribe_message(
            user['openid'],
            WX_PUSH_TEMPLATE_ID,
            data,
            page=f"/pages/detail/detail?id={news_id}&type=news"
        )
        if success:
            push_count += 1
        time.sleep(0.1)

    logger.info(f"重大动态推送完成，成功推送{push_count}人")


def main():
    """主函数"""
    if len(sys.argv) < 2:
        print("用法:")
        print("  python push_news.py morning   # 早间推送")
        print("  python push_news.py evening   # 晚间推送")
        print("  python push_news.py breaking <news_id>  # 重大动态推送")
        return

    cmd = sys.argv[1]
    if cmd == 'morning':
        push_morning()
    elif cmd == 'evening':
        push_evening()
    elif cmd == 'breaking' and len(sys.argv) > 2:
        push_breaking(int(sys.argv[2]))
    else:
        print("未知命令")


if __name__ == '__main__':
    main()

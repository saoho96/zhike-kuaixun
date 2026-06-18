#!/usr/bin/env python3
# fetch_news.py - 新闻采集脚本
import feedparser
import requests
from bs4 import BeautifulSoup
import logging
from datetime import datetime
import time
import sys
import os

from config import DATA_SOURCES, MAX_NEWS_PER_FETCH, FETCH_INTERVAL
from db import get_enabled_sources, save_news, log_fetch, get_db

# 配置日志
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s [%(levelname)s] %(message)s',
    handlers=[
        logging.FileHandler('fetch_news.log', encoding='utf-8'),
        logging.StreamHandler()
    ]
)
logger = logging.getLogger(__name__)

# 分类名称到ID的映射（从数据库加载）
_category_map = {}


def load_categories():
    """加载分类映射"""
    from db import fetch_all
    rows = fetch_all("SELECT id, name FROM categories")
    global _category_map
    _category_map = {row['name']: row['id'] for row in rows}


def get_category_id(category_name):
    """根据分类名称获取ID"""
    return _category_map.get(category_name, _category_map.get('AI行业动态', 1))


def fetch_rss(source):
    """采集RSS数据源"""
    logger.info(f"开始采集RSS: {source['name']}")
    news_count = 0
    try:
        feed = feedparser.parse(source['url'])
        if not feed.entries:
            log_fetch(source.get('id'), 'error', 'RSS无内容', 0)
            return 0

        category_id = get_category_id(source.get('category', ''))

        for entry in feed.entries[:MAX_NEWS_PER_FETCH]:
            try:
                title = entry.get('title', '').strip()
                summary = entry.get('summary', '').strip()
                source_url = entry.get('link', '')
                pub_time = entry.get('published_parsed')
                if pub_time:
                    pub_time = datetime(*pub_time[:6]).strftime('%Y-%m-%d %H:%M:%S')
                else:
                    pub_time = datetime.now().strftime('%Y-%m-%d %H:%M:%S')

                # 清理摘要中的HTML标签
                if summary:
                    soup = BeautifulSoup(summary, 'lxml')
                    summary = soup.get_text()[:300]

                # 获取封面图（尝试从内容中提取）
                cover = ''
                if 'media_content' in entry:
                    cover = entry.media_content[0].get('url', '')
                elif 'enclosures' in entry:
                    cover = entry.enclosures[0].get('href', '')

                # 保存新闻
                news_id = save_news(
                    title=title,
                    summary=summary,
                    cover=cover,
                    source_url=source_url,
                    source_name=source['name'],
                    category_id=category_id,
                    pub_time=pub_time
                )

                if news_id:
                    news_count += 1
                    logger.info(f"  新增: {title[:40]}")

            except Exception as e:
                logger.error(f"  处理条目失败: {e}")
                continue

        log_fetch(source.get('id'), 'success', f'采集成功，新增{news_count}条', news_count)
        logger.info(f"RSS采集完成: {source['name']}，新增{news_count}条")
        return news_count

    except Exception as e:
        error_msg = str(e)
        logger.error(f"RSS采集失败 {source['name']}: {error_msg}")
        log_fetch(source.get('id'), 'error', error_msg, 0)
        return 0


def fetch_api(source):
    """采集API数据源（预留）"""
    logger.info(f"开始采集API: {source['name']}")
    try:
        resp = requests.get(source['url'], timeout=10)
        if resp.status_code != 200:
            log_fetch(source.get('id'), 'error', f'HTTP {resp.status_code}', 0)
            return 0
        # 根据实际API响应格式解析
        # 这里只是框架，需要根据具体API调整
        data = resp.json()
        log_fetch(source.get('id'), 'success', '采集成功', 0)
        return 0
    except Exception as e:
        logger.error(f"API采集失败 {source['name']}: {e}")
        log_fetch(source.get('id'), 'error', str(e), 0)
        return 0


def run_fetch_all():
    """执行全部数据源采集"""
    logger.info("=" * 50)
    logger.info(f"开始本轮采集: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}")
    load_categories()
    sources = get_enabled_sources()
    total = 0
    for source in sources:
        if source['type'] == 'rss':
            total += fetch_rss(source)
        elif source['type'] == 'api':
            total += fetch_api(source)
        time.sleep(1)  # 友好爬取，避免被封
    logger.info(f"本轮采集完成，共新增{total}条新闻")
    logger.info("=" * 50)
    return total


def main():
    """主函数"""
    if len(sys.argv) > 1 and sys.argv[1] == '--daemon':
        # 守护模式：定时执行
        import schedule
        logger.info(f"进入守护模式，每{FETCH_INTERVAL}分钟执行一次采集")
        schedule.every(FETCH_INTERVAL).minutes.do(run_fetch_all)
        run_fetch_all()  # 立即执行一次
        while True:
            schedule.run_pending()
            time.sleep(60)
    else:
        # 单次执行模式
        run_fetch_all()


if __name__ == '__main__':
    main()

# db.py - 数据库操作封装
import pymysql
import hashlib
import redis
import logging

from config import DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, REDIS_HOST, REDIS_PORT, REDIS_DB

logger = logging.getLogger(__name__)

# 数据库连接池
_db_conn = None
_redis_conn = None


def get_db():
    """获取数据库连接"""
    global _db_conn
    try:
        if _db_conn is None or not _db_conn.open:
            _db_conn = pymysql.connect(
                host=DB_HOST,
                port=DB_PORT,
                user=DB_USER,
                password=DB_PASS,
                database=DB_NAME,
                charset='utf8mb4',
                cursorclass=pymysql.cursors.DictCursor,
                autocommit=True
            )
        return _db_conn
    except Exception as e:
        logger.error(f"数据库连接失败: {e}")
        raise


def get_redis():
    """获取Redis连接"""
    global _redis_conn
    try:
        if _redis_conn is None:
            _redis_conn = redis.Redis(
                host=REDIS_HOST,
                port=REDIS_PORT,
                db=REDIS_DB,
                decode_responses=True
            )
        return _redis_conn
    except Exception as e:
        logger.error(f"Redis连接失败: {e}")
        return None


def execute_sql(sql, params=None):
    """执行SQL返回影响行数"""
    db = get_db()
    with db.cursor() as cursor:
        cursor.execute(sql, params)
        return cursor.rowcount


def fetch_one(sql, params=None):
    """查询单条记录"""
    db = get_db()
    with db.cursor() as cursor:
        cursor.execute(sql, params)
        return cursor.fetchone()


def fetch_all(sql, params=None):
    """查询多条记录"""
    db = get_db()
    with db.cursor() as cursor:
        cursor.execute(sql, params)
        return cursor.fetchall()


def content_hash(content):
    """计算内容哈希（去重用）"""
    if not content:
        return ''
    h = hashlib.sha256()
    h.update(content.encode('utf-8'))
    return h.hexdigest()


def is_duplicate(content_hash):
    """检查内容是否已存在"""
    r = get_redis()
    if r:
        key = f"content_hash:{content_hash}"
        if r.exists(key):
            return True
    # 同时查数据库
    sql = "SELECT id FROM content_hashes WHERE hash_value = %s"
    row = fetch_one(sql, (content_hash,))
    return row is not None


def save_content_hash(content_hash, news_id):
    """保存内容哈希（去重记录）"""
    r = get_redis()
    if r:
        key = f"content_hash:{content_hash}"
        r.setex(key, 86400 * 30, news_id)  # 缓存30天
    sql = """INSERT IGNORE INTO content_hashes (hash_value, news_id, created_at)
              VALUES (%s, %s, NOW())"""
    execute_sql(sql, (content_hash, news_id))


def log_fetch(source_id, status, message, news_count=0):
    """记录采集日志"""
    sql = """INSERT INTO fetch_logs (source_id, status, message, news_count, created_at)
              VALUES (%s, %s, %s, %s, NOW())"""
    execute_sql(sql, (source_id, status, message, news_count))


def get_enabled_sources():
    """获取已启用的数据源"""
    sql = "SELECT * FROM data_sources WHERE is_enabled = 1"
    return fetch_all(sql)


def save_news(title, summary, cover, source_url, source_name, category_id, pub_time, is_breaking=0):
    """保存新闻，返回新闻ID，已存在则返回None"""
    # 计算去重哈希（用标题+来源URL）
    hash_input = (title or '') + (source_url or '')
    h = content_hash(hash_input)
    if is_duplicate(h):
        logger.info(f"内容已存在，跳过: {title}")
        return None

    sql = """INSERT INTO news
              (title, summary, cover, source_url, source_name, category_id, pub_time, is_breaking, status, created_at)
              VALUES (%s, %s, %s, %s, %s, %s, %s, %s, 1, NOW())"""
    db = get_db()
    with db.cursor() as cursor:
        cursor.execute(sql, (
            title, summary, cover,
            source_url, source_name,
            category_id, pub_time,
            is_breaking
        ))
        news_id = cursor.lastrowid

    # 保存去重记录
    save_content_hash(h, news_id)
    return news_id


def get_users_for_push(push_type='morning'):
    """获取需要推送的用户openid列表"""
    # push_type: morning / evening / breaking
    field_map = {
        'morning': 'push_morning',
        'evening': 'push_evening',
        'breaking': 'push_breaking'
    }
    field = field_map.get(push_type, 'push_morning')
    # 这里简化，实际应读取用户推送设置表
    # 返回所有开启了该推送类型的用户的openid
    # 实际项目中需要完善用户推送设置表结构
    return []  # 待实现


def close_connections():
    """关闭数据库连接"""
    global _db_conn, _redis_conn
    if _db_conn:
        _db_conn.close()
        _db_conn = None
    if _redis_conn:
        _redis_conn.close()
        _redis_conn = None

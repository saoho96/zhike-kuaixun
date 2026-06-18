-- ============================================================
-- 智科快讯 - 数据库初始化脚本
-- 数据库: MySQL 8.0
-- 字符集: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS `zhike_kuaixun` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `zhike_kuaixun`;

-- ------------------------------------------------------------
-- 1. 分类表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '分类ID',
  `name`        VARCHAR(50)  NOT NULL COMMENT '分类名称',
  `slug`        VARCHAR(50)  NOT NULL UNIQUE COMMENT 'URL标识',
  `type`        ENUM('news','column') NOT NULL DEFAULT 'news' COMMENT '类型：news新闻/column专栏',
  `icon`        VARCHAR(100) DEFAULT NULL COMMENT '分类图标',
  `sort_order`  INT          NOT NULL DEFAULT 0 COMMENT '排序',
  `description` VARCHAR(255) DEFAULT NULL COMMENT '分类描述',
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_type` (`type`),
  INDEX `idx_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='内容分类表';

-- 初始化新闻分类
INSERT INTO `categories` (`name`, `slug`, `type`, `sort_order`, `description`) VALUES
('通用科技', 'tech-general',  'news', 1, '综合科技动态与行业资讯'),
('AI技术',   'ai-tech',       'news', 2, 'AI人工智能技术前沿'),
('开源动态', 'open-source',   'news', 3, '开源项目与社区动态'),
('产业新闻', 'industry-news', 'news', 4, 'AI产业政策与商业动态');

-- 初始化专栏分类
INSERT INTO `categories` (`name`, `slug`, `type`, `sort_order`, `description`) VALUES
('前沿模型', 'frontier-models', 'column', 1, '最新开源大模型、多模态模型解读'),
('技术方案', 'tech-solutions',  'column', 2, 'RAG、Agent、微调、本地部署方案'),
('实操教程', 'hands-on',        'column', 3, 'AI工具搭建、自动化脚本、部署教程'),
('行业动态', 'industry-trend',  'column', 4, 'AI产业政策、技术迭代、开源更新');

-- ------------------------------------------------------------
-- 2. 新闻资讯表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `news` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '新闻ID',
  `category_id`  INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '分类ID',
  `title`        VARCHAR(255)    NOT NULL COMMENT '标题',
  `slug`         VARCHAR(255)    NOT NULL UNIQUE COMMENT 'URL标识（伪静态）',
  `summary`      TEXT            DEFAULT NULL COMMENT '摘要（采集/AI生成）',
  `cover_image`  VARCHAR(500)    DEFAULT NULL COMMENT '封面图CDN地址',
  `source_name`  VARCHAR(100)    NOT NULL COMMENT '来源名称',
  `source_url`   VARCHAR(1000)   NOT NULL COMMENT '原文链接',
  `keywords`     VARCHAR(500)    DEFAULT NULL COMMENT '关键词标签（逗号分隔）',
  `is_top`       TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '是否置顶',
  `is_breaking`  TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '是否重大动态',
  `is_published` TINYINT(1)      NOT NULL DEFAULT 1 COMMENT '是否发布',
  `push_status`  TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '推送状态：0未推 1已推',
  `view_count`   INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '浏览量',
  `like_count`   INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '点赞数',
  `published_at` TIMESTAMP       DEFAULT NULL COMMENT '发布时间',
  `created_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_category` (`category_id`),
  INDEX `idx_published_at` (`published_at` DESC),
  INDEX `idx_is_top` (`is_top`),
  INDEX `idx_is_breaking` (`is_breaking`),
  INDEX `idx_push_status` (`push_status`),
  FULLTEXT INDEX `ft_search` (`title`, `summary`, `keywords`) WITH PARSER ngram
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='新闻资讯表';

-- ------------------------------------------------------------
-- 3. 数据源表（采集源配置）
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `data_sources` (
  `id`           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(100)   NOT NULL COMMENT '来源名称',
  `type`         ENUM('rss','crawler') NOT NULL DEFAULT 'rss' COMMENT '采集方式',
  `url`          VARCHAR(1000)  NOT NULL COMMENT 'RSS地址/站点地址',
  `category_id`  INT UNSIGNED   NOT NULL DEFAULT 0 COMMENT '默认归属分类',
  `is_active`    TINYINT(1)     NOT NULL DEFAULT 1 COMMENT '是否启用',
  `last_fetch_at` TIMESTAMP     DEFAULT NULL COMMENT '最后采集时间',
  `fetch_count`  INT UNSIGNED   NOT NULL DEFAULT 0 COMMENT '采集总条数',
  `config`       JSON           DEFAULT NULL COMMENT '爬虫额外配置（JSON）',
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='数据源配置表';

-- 初始化数据源
INSERT INTO `data_sources` (`name`, `type`, `url`, `category_id`) VALUES
('机器之心',     'rss',     'https://www.jiqizhixin.com/rss',          2),
('量子位',       'rss',     'https://www.qbitai.com/feed',             2),
('36氪科技',     'rss',     'https://36kr.com/feed',                   1),
('AI前线',       'rss',     'https://www.infoq.cn/feed?tagName=AI',    2),
('掘金技术',     'rss',     'https://juejin.cn/rss',                   3),
('开源中国',     'rss',     'https://www.oschina.net/news/rss',        3),
('HuggingFace',  'rss',     'https://huggingface.co/blog/feed.xml',    2),
('GitHub Trending','crawler','https://github.com/trending',            3);

-- ------------------------------------------------------------
-- 4. 内容去重记录表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `content_hashes` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hash`         CHAR(64)       NOT NULL UNIQUE COMMENT 'SHA256摘要哈希',
  `source_url`   VARCHAR(1000)  NOT NULL COMMENT '原文URL',
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_hash` (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='内容去重哈希表';

-- ------------------------------------------------------------
-- 5. AI技术专栏文章表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `columns` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`  INT UNSIGNED    NOT NULL COMMENT '专栏分类ID',
  `title`        VARCHAR(255)    NOT NULL COMMENT '文章标题',
  `slug`         VARCHAR(255)    NOT NULL UNIQUE COMMENT 'URL标识',
  `summary`      VARCHAR(500)    DEFAULT NULL COMMENT '文章摘要',
  `content`      LONGTEXT        DEFAULT NULL COMMENT '正文（Markdown/HTML）',
  `cover_image`  VARCHAR(500)    DEFAULT NULL COMMENT '封面图',
  `author`       VARCHAR(100)    NOT NULL DEFAULT '智科快讯编辑部' COMMENT '作者',
  `keywords`     VARCHAR(500)    DEFAULT NULL COMMENT '关键词',
  `is_vip`       TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '是否会员专属',
  `is_published` TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '是否发布',
  `is_top`       TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '是否置顶',
  `view_count`   INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '浏览量',
  `like_count`   INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '点赞数',
  `collect_count` INT UNSIGNED   NOT NULL DEFAULT 0 COMMENT '收藏数',
  `published_at` TIMESTAMP       DEFAULT NULL COMMENT '发布时间',
  `created_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_category` (`category_id`),
  INDEX `idx_published_at` (`published_at` DESC),
  FULLTEXT INDEX `ft_search` (`title`, `summary`, `keywords`) WITH PARSER ngram
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='AI专栏文章表';

-- ------------------------------------------------------------
-- 6. 附件资料表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attachments` (
  `id`           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `column_id`    BIGINT UNSIGNED NOT NULL COMMENT '所属专栏ID',
  `file_name`    VARCHAR(255)   NOT NULL COMMENT '文件名',
  `file_url`     VARCHAR(500)   NOT NULL COMMENT '文件CDN地址',
  `file_size`    INT UNSIGNED   DEFAULT 0 COMMENT '文件大小(KB)',
  `file_type`    VARCHAR(50)    DEFAULT NULL COMMENT '文件类型',
  `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_column_id` (`column_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='附件资料表';

-- ------------------------------------------------------------
-- 7. 用户表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `openid`       VARCHAR(100)   DEFAULT NULL UNIQUE COMMENT '微信OpenID',
  `unionid`      VARCHAR(100)   DEFAULT NULL COMMENT '微信UnionID',
  `username`     VARCHAR(50)    DEFAULT NULL COMMENT '用户名',
  `email`        VARCHAR(100)   DEFAULT NULL UNIQUE COMMENT '邮箱',
  `password`     VARCHAR(255)   DEFAULT NULL COMMENT '密码hash(PC端)',
  `avatar`       VARCHAR(500)   DEFAULT NULL COMMENT '头像',
  `nickname`     VARCHAR(100)   DEFAULT NULL COMMENT '昵称',
  `gender`       TINYINT(1)     DEFAULT 0 COMMENT '0未知 1男 2女',
  `phone`        VARCHAR(20)    DEFAULT NULL COMMENT '手机号',
  `is_member`    TINYINT(1)     NOT NULL DEFAULT 0 COMMENT '是否会员',
  `member_expire_at` TIMESTAMP  DEFAULT NULL COMMENT '会员到期时间',
  `member_type`  ENUM('month','year') DEFAULT NULL COMMENT '会员类型',
  `push_morning` TINYINT(1)     NOT NULL DEFAULT 1 COMMENT '早间推送开关',
  `push_evening` TINYINT(1)     NOT NULL DEFAULT 1 COMMENT '晚间推送开关',
  `push_breaking` TINYINT(1)    NOT NULL DEFAULT 1 COMMENT '突发推送开关',
  `push_token`   VARCHAR(500)   DEFAULT NULL COMMENT '推送formId/token',
  `status`       TINYINT(1)     NOT NULL DEFAULT 1 COMMENT '1正常 0封禁',
  `login_ip`     VARCHAR(50)    DEFAULT NULL COMMENT '最后登录IP',
  `login_at`     TIMESTAMP      DEFAULT NULL COMMENT '最后登录时间',
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_openid` (`openid`),
  INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- ------------------------------------------------------------
-- 8. 用户收藏表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_favorites` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      BIGINT UNSIGNED NOT NULL,
  `content_type` ENUM('news','column') NOT NULL COMMENT '内容类型',
  `content_id`   BIGINT UNSIGNED NOT NULL COMMENT '内容ID',
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_content` (`user_id`, `content_type`, `content_id`),
  INDEX `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户收藏表';

-- ------------------------------------------------------------
-- 9. 用户浏览记录表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_histories` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      BIGINT UNSIGNED NOT NULL,
  `content_type` ENUM('news','column') NOT NULL,
  `content_id`   BIGINT UNSIGNED NOT NULL,
  `viewed_at`    TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_viewed_at` (`viewed_at` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户浏览记录表';

-- ------------------------------------------------------------
-- 10. 推送记录表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `push_logs` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type`         ENUM('morning','evening','breaking') NOT NULL COMMENT '推送类型',
  `title`        VARCHAR(255)   NOT NULL COMMENT '推送标题',
  `content`      VARCHAR(500)   DEFAULT NULL COMMENT '推送内容摘要',
  `related_id`   BIGINT UNSIGNED DEFAULT NULL COMMENT '关联内容ID',
  `success_count` INT UNSIGNED  NOT NULL DEFAULT 0 COMMENT '成功推送用户数',
  `fail_count`   INT UNSIGNED   NOT NULL DEFAULT 0 COMMENT '失败推送用户数',
  `status`       ENUM('pending','sending','done','failed') NOT NULL DEFAULT 'pending',
  `pushed_at`    TIMESTAMP      DEFAULT NULL COMMENT '推送时间',
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_type` (`type`),
  INDEX `idx_pushed_at` (`pushed_at` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='推送记录表';

-- ------------------------------------------------------------
-- 11. 用户点赞表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_likes` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      BIGINT UNSIGNED NOT NULL,
  `content_type` ENUM('news','column') NOT NULL,
  `content_id`   BIGINT UNSIGNED NOT NULL,
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_content_like` (`user_id`, `content_type`, `content_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户点赞表';

-- ------------------------------------------------------------
-- 12. 会员订单表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no`     VARCHAR(64)    NOT NULL UNIQUE COMMENT '订单号',
  `user_id`      BIGINT UNSIGNED NOT NULL,
  `type`         ENUM('month','year') NOT NULL COMMENT '会员类型',
  `amount`       DECIMAL(10,2)  NOT NULL COMMENT '支付金额',
  `pay_method`   VARCHAR(50)    DEFAULT NULL COMMENT '支付方式',
  `pay_trade_no` VARCHAR(200)   DEFAULT NULL COMMENT '第三方交易号',
  `status`       ENUM('pending','paid','refunded','failed') NOT NULL DEFAULT 'pending',
  `paid_at`      TIMESTAMP      DEFAULT NULL COMMENT '支付时间',
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_order_no` (`order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='会员订单表';

-- ------------------------------------------------------------
-- 13. 系统配置表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sys_config` (
  `key`          VARCHAR(100)   NOT NULL COMMENT '配置键',
  `value`        TEXT           DEFAULT NULL COMMENT '配置值',
  `description`  VARCHAR(255)   DEFAULT NULL COMMENT '说明',
  `updated_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统配置表';

-- 初始化系统配置
INSERT INTO `sys_config` (`key`, `value`, `description`) VALUES
('site_name',       '智科快讯',                   '站点名称'),
('site_slogan',     '科技资讯·AI技术·实时快讯',     '站点口号'),
('site_url',        'https://your-domain.com',    '站点URL（需修改）'),
('site_icp',        '',                           'ICP备案号'),
('site_ga',         '',                           'Google Analytics ID'),
('wechat_appid',    '',                           '微信小程序AppID（需配置）'),
('wechat_secret',   '',                           '微信小程序Secret（需配置）'),
('cdn_url',         'https://cdn.your-domain.com','CDN域名（需修改）'),
('member_month_price', '9.9',                     '月度会员价格'),
('member_year_price',  '99',                      '年度会员价格'),
('baidu_ads_code',  '',                           '百度联盟广告代码'),
('collect_interval','120',                        '采集间隔（分钟）'),
('push_morning_time','08:00',                     '早间推送时间'),
('push_evening_time','19:00',                     '晚间推送时间');

-- ------------------------------------------------------------
-- 14. 操作日志表（后台）
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_logs` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`     INT UNSIGNED    NOT NULL DEFAULT 0,
  `action`       VARCHAR(100)   NOT NULL COMMENT '操作动作',
  `target`       VARCHAR(100)   DEFAULT NULL COMMENT '操作对象',
  `target_id`    BIGINT UNSIGNED DEFAULT NULL,
  `detail`       TEXT           DEFAULT NULL COMMENT '操作详情',
  `ip`           VARCHAR(50)    DEFAULT NULL,
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_admin_id` (`admin_id`),
  INDEX `idx_created_at` (`created_at` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='后台操作日志表';

-- ------------------------------------------------------------
-- 15. 管理员表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id`           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `username`     VARCHAR(50)    NOT NULL UNIQUE,
  `password`     VARCHAR(255)   NOT NULL COMMENT 'bcrypt hash',
  `nickname`     VARCHAR(100)   DEFAULT '管理员',
  `role`         ENUM('super','editor') NOT NULL DEFAULT 'editor',
  `last_login_at` TIMESTAMP     DEFAULT NULL,
  `last_login_ip` VARCHAR(50)   DEFAULT NULL,
  `status`       TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员表';

-- 初始管理员（密码: admin123，需上线前修改）
INSERT INTO `admins` (`username`, `password`, `nickname`, `role`) VALUES
('admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '超级管理员', 'super');

-- ------------------------------------------------------------
-- 采集日志表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fetch_logs` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source_id`    INT UNSIGNED    NOT NULL COMMENT '数据源ID',
  `source_name`  VARCHAR(100)   NOT NULL,
  `fetch_count`  INT UNSIGNED   NOT NULL DEFAULT 0 COMMENT '本次采集数量',
  `new_count`    INT UNSIGNED   NOT NULL DEFAULT 0 COMMENT '本次新增数量',
  `dup_count`    INT UNSIGNED   NOT NULL DEFAULT 0 COMMENT '去重数量',
  `status`       ENUM('success','failed','partial') NOT NULL DEFAULT 'success',
  `error_msg`    TEXT           DEFAULT NULL,
  `duration_ms`  INT UNSIGNED   NOT NULL DEFAULT 0 COMMENT '耗时ms',
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_source_id` (`source_id`),
  INDEX `idx_created_at` (`created_at` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='采集日志表';

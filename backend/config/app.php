<?php
return [
    'debug'      => false,
    'timezone'   => 'Asia/Shanghai',
    'jwt_secret' => getenv('JWT_SECRET') ?: 'change_me_to_a_random_secret',
    'jwt_expire' => 86400 * 30,

    'redis' => [
        'host' => '127.0.0.1',
        'port' => 6379,
        'auth' => null,
        'db'   => 0,
    ],

    'wechat' => [
        'appid'     => '',
        'secret'    => '',
        'mch_id'    => '',
        'mch_key'   => '',
    ],

    'cdn_base'   => '',
    'api_base'   => 'http://xiaoyuminds.com/api',

    'cache' => [
        'news_list'    => 300,
        'news_detail'  => 600,
        'categories'   => 3600,
        'column_list'  => 1800,
        'column_detail'=> 600,
        'top_news'     => 300,
        'breaking'     => 60,
        'search'       => 300,
    ],

    'page_size' => 20,
    'upload_dir' => '/var/www/zhike-kuaixun/backend/uploads',
    'sitemap_dir' => '/var/www/zhike-kuaixun/frontend/pc',

    'push' => [
        'morning_time' => '08:00',
        'evening_time' => '19:00',
    ],

    'ads' => [
        'baidu_union_id' => '',
        'wx_ad_id'       => '',
    ],
];

# 管理后台

## 概述
管理后台包含管理员操作界面，用于管理系统配置、用户账户、支付渠道和订单等。

## 目录结构
```
admin/
├── head.php                # 公共头部：登录校验、侧边栏菜单、样式脚本
├── login.php               # 管理员登录（按IP失败锁定，密码哈希存储）
├── sso.php                 # 单点登录跳转
├── index.php               # 后台首页：概况、收入统计
├── set.php                 # 系统设置（?mod= 分页：站点、支付、结算、管理员账号等）
├── set_wxkf.php            # H5跳转微信客服支付设置
├── gonggao.php             # 公告设置
├── article.php             # 文章管理
├── help.php                # 帮助说明（复用根目录 help.php）
│
├── order.php               # 订单列表
├── export.php              # 导出订单
├── risk.php                # 风控记录
├── blacklist.php           # 支付黑名单
├── domain.php              # 授权支付域名
├── complain.php            # 支付交易投诉记录
├── complain_info.php       # 投诉详情
├── complain_charts.php     # 投诉排行
├── merchant_defense.php    # 商户支付防御
├── income_stat.php         # 收入统计看板
├── health_report.php       # 健康简报
├── health_report_set.php   # 健康简报设置
│
├── slist.php               # 结算列表
├── settle.php              # 批量结算
├── transfer.php            # 付款记录
├── transfer_add.php        # 企业付款
├── transfer_batch.php      # 批量付款
├── ps_order.php            # 分账记录
├── ps_receiver.php         # 分账规则列表
├── ps_receiver2.php        # 分账规则列表（第二套）
│
├── ulist.php               # 商户列表
├── uset.php                # 商户信息编辑
├── ustat.php               # 商户支付统计
├── record.php              # 资金明细
├── glist.php               # 用户组设置
├── group.php               # 用户组购买设置
├── invitecode.php          # 邀请码管理
├── log.php                 # 登录日志
├── gettoken.php            # 获取用户标识
├── code.php                # 验证码图片
│
├── pay_type.php            # 支付方式
├── pay_plugin.php          # 支付插件
├── plugin_page.php         # 支付插件自带页面
├── pay_channel.php         # 支付通道
├── pay_roll.php            # 支付通道轮询
├── pay_weixin.php          # 公众号/小程序
├── pay_wework.php          # 企业微信账号
├── testsubmit.php          # 按订单号重新发起支付（调试用）
│
├── shop_config.php         # 商城配置
├── shop_goods.php          # 商城商品
├── shop_orders.php         # 商城订单
├── telegram_set.php        # Telegram 通知设置
├── clean.php               # 系统数据清理
├── download.php            # 结算/统计/订单数据下载
│
└── ajax*.php               # 各模块的 AJAX 接口（act= 路由）
    ├── ajax.php                # 通用：统计、设置、公告
    ├── ajax_order.php          # 订单列表/汇总、风控
    ├── ajax_settle.php         # 结算
    ├── ajax_transfer.php       # 付款
    ├── ajax_user.php           # 商户、资金记录、日志、域名、黑名单
    ├── ajax_pay.php            # 支付方式/插件/通道
    ├── ajax_profitsharing.php  # 分账
    ├── ajax_complain.php       # 投诉
    ├── ajax_shop.php           # 商城
    ├── ajax_telegram.php       # Telegram
    ├── ajax_income_stat.php    # 收入看板
    └── ajax_health_report.php  # 健康简报
```

## 关键功能
1. 系统配置管理
2. 商户与用户组管理
3. 支付方式、插件、通道配置
4. 订单、结算、付款、分账管理
5. 资金明细与统计看板
6. 投诉与风控
7. 公告和文章发布

## 特殊约定
1. 后台使用独立的登录验证（cookie admin_token，校验见 includes/member.php）
2. AJAX 接口先调用 checkRefererHost() 校验来源
3. 列表"按字段搜索"统一用 listSearchCondition()：字段白名单 + 参数绑定
4. 敏感操作需要二次确认
<?php
@header('Content-Type: text/html; charset=UTF-8');

$cdnpublic = '/assets/cdn/';
$lpLogin = isset($islogin) && $islogin==1;
?>
<!DOCTYPE html>
<html lang="zh-cn" data-lp-theme="console">
<head>
  <meta charset="utf-8"/>
  <meta name="renderer" content="webkit">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="dark">
  <meta name="theme-color" content="#191919">
  <title><?php echo $title ?></title>
  <link rel="stylesheet" href="/assets/css/lp-dark/tokens.css?v=c3">
  <link rel="preload" href="/assets/fonts/lp-icons.woff2?v=4fea6a3b" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/assets/css/lp-icons.css?v=4fea6a3b">
  <link rel="stylesheet" href="/assets/css/console.css?v=c4" id="layuicss-layer">
  <script src="<?php echo $cdnpublic?>jquery/3.7.1/jquery.min.js"></script>
  <script>window.jQuery || document.write('<script src="/assets/cdn/jquery/3.7.1/jquery.min.js"><\/script>')</script>
  <script src="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
  <script>window.jQuery && window.jQuery.fn && window.jQuery.fn.modal || document.write('<script src="/assets/cdn/twitter-bootstrap/3.4.1/js/bootstrap.min.js"><\/script>')</script>
  <script src="../assets/js/admin-layer-fallback.js"></script>
  <script>
  (function(window,document){
    'use strict';
    var dialog,titleNode,messageNode,cancelButton,confirmButton,pending,lastFocus;
    function build(){
      if(dialog) return;
      dialog=document.createElement('dialog');
      dialog.className='admin-accessible-dialog';
      dialog.setAttribute('aria-labelledby','adminDialogTitle');
      dialog.setAttribute('aria-describedby','adminDialogMessage');
      dialog.innerHTML='<div class="admin-accessible-dialog__header" id="adminDialogTitle"></div><div class="admin-accessible-dialog__body" id="adminDialogMessage"></div><div class="admin-accessible-dialog__footer"><button type="button" class="btn btn-default" data-dialog-cancel>取消</button><button type="button" class="btn btn-primary" data-dialog-confirm>确定</button></div>';
      document.body.appendChild(dialog);
      titleNode=dialog.querySelector('#adminDialogTitle');
      messageNode=dialog.querySelector('#adminDialogMessage');
      cancelButton=dialog.querySelector('[data-dialog-cancel]');
      confirmButton=dialog.querySelector('[data-dialog-confirm]');
      cancelButton.addEventListener('click',function(){finish(false);});
      confirmButton.addEventListener('click',function(){finish(true);});
      dialog.addEventListener('cancel',function(event){event.preventDefault();finish(false);});
      dialog.addEventListener('keydown',function(event){
        if(event.key!=='Tab') return;
        var first=cancelButton.hidden?confirmButton:cancelButton,last=confirmButton;
        if(event.shiftKey&&document.activeElement===first){event.preventDefault();event.stopPropagation();last.focus();}
        else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();event.stopPropagation();first.focus();}
      },true);
    }
    function finish(value){
      if(!dialog||!dialog.open) return;
      dialog.close();
      var resolve=pending;
      var focusTarget=lastFocus;
      pending=null;
      lastFocus=null;
      if(focusTarget&&document.contains(focusTarget)&&typeof focusTarget.focus==='function') focusTarget.focus();
      if(resolve) resolve(value);
    }
    function open(message,options,confirming){
      build();
      if(dialog.open) finish(false);
      options=options||{};
      lastFocus=options.invoker&&document.contains(options.invoker)?options.invoker:document.activeElement;
      titleNode.textContent=options.title||(confirming?'请确认':'操作结果');
      messageNode.textContent=String(message==null?'':message);
      dialog.setAttribute('role',confirming?'dialog':'alertdialog');
      cancelButton.hidden=!confirming;
      cancelButton.textContent=options.cancelText||'取消';
      confirmButton.textContent=options.confirmText||'确定';
      dialog.showModal();
      window.setTimeout(function(){if(dialog.open)(confirming?cancelButton:confirmButton).focus();},0);
      return new Promise(function(resolve){pending=resolve;});
    }
    window.AdminDialog={
      alert:function(message,options){return open(message,options,false);},
      confirm:function(message,options){return open(message,options,true);}
    };
  })(window,document);
  </script>
</head>
<?php if(!$lpLogin){ ?>
<body>
<?php return; }

$lpSelf = basename((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$lpMod = isset($_GET['mod']) ? (string)$_GET['mod'] : '';
$lpIsCurrent = function($href) use ($lpSelf, $lpMod){
  if(basename((string)parse_url($href, PHP_URL_PATH)) !== $lpSelf) return false;
  parse_str((string)parse_url($href, PHP_URL_QUERY), $query);
  return !isset($query['mod']) || $query['mod'] === $lpMod;
};
// 菜单：一级项 [链接, 图标, 名称, 高亮匹配]；分组再带子项 [链接, 名称, 新窗口]
$lpNav = [
  ['./', 'fa-home', '平台首页', 'index,'],
  ['./order.php', 'fa-list', '订单管理', 'order'],
  ['./slist.php', 'fa-cloud', '结算管理', 'settle,slist'],
  [null, 'fa-user', '商户管理', 'ulist,glist,group,record,uset,domain,ustat,income_stat,invitecode', [
    ['./ulist.php', '用户列表'],
    ['./glist.php', '用户组设置'],
    ['./group.php', '用户组购买'],
    ['./record.php', '资金明细'],
    ['./ustat.php', '支付统计'],
    ['./income_stat.php', '收入看板'],
    ($conf['pay_domain_forbid']==1 || $conf['pay_domain_open']==1) ? ['./domain.php', '授权域名'] : null,
    $conf['reg_open']==2 ? ['./invitecode.php', '邀请码管理'] : null,
  ]],
  [null, 'fa-credit-card', '支付接口', 'pay_channel,pay_roll,pay_type,pay_plugin,pay_weixin', [
    ['./pay_channel.php', '支付通道'],
    ['./pay_type.php', '支付方式'],
    ['./pay_plugin.php', '支付插件'],
    ['./pay_roll.php', '支付通道轮询'],
    ['./pay_weixin.php', '公众号小程序'],
  ]],
  [null, 'fa-shopping-cart', '商城管理', 'shop_config,shop_goods,shop_orders', [
    ['./shop_config.php', '商城配置'],
    ['./shop_goods.php', '商品管理'],
    ['./shop_orders.php', '商城订单'],
  ]],
  [null, 'fa-cog', '系统设置', 'set,gonggao,set_wxkf,telegram_set,health_report,health_report_set', [
    ['./set.php?mod=site', '网站信息配置'],
    ['./set.php?mod=pay', '支付相关配置'],
    ['./set.php?mod=settle', '结算规则配置'],
    ['./set.php?mod=transfer', '企业付款配置'],
    ['./set.php?mod=oauth', '快捷登录配置'],
    ['./set.php?mod=notice', '消息提醒配置'],
    ['./set.php?mod=certificate', '实名认证配置'],
    ['./gonggao.php', '网站公告配置'],
    ['./set.php?mod=template', '首页模板配置'],
    ['./set.php?mod=mail', '邮箱与短信配置'],
    ['./set.php?mod=upimg', '网站Logo上传'],
    ['./set.php?mod=cron', '计划任务配置'],
    ['./set_wxkf.php', 'H5跳转微信客服支付'],
    ['./telegram_set.php', 'Telegram通知设置'],
    ['./health_report.php', '健康简报'],
    ['./health_report_set.php', '健康简报设置'],
  ]],
  [null, 'fa-cube', '其他功能', 'clean,log,transfer,transfer_add,risk,alipayrisk,export,ps_receiver,ps_order,gettoken,blacklist,complain,complain_info', [
    ['./export.php', '导出订单'],
    ['./transfer_add.php', '企业付款'],
    ['./transfer.php', '付款记录'],
    ['./risk.php', '风控记录'],
    ['./log.php', '登录日志'],
    ['./clean.php', '数据清理'],
    ['./ps_receiver.php', '分账规则'],
    ['./ps_order.php', '分账记录'],
    ['./gettoken.php', '获取用户标识'],
    ['./blacklist.php', '黑名单管理'],
    ['./complain.php', '交易投诉'],
    ['./help.php?doc=user-manual', '使用文档', true],
  ]],
];
?>
<body class="lp-shell">
<header class="lp-topbar">
  <button type="button" class="lp-topbar-btn" data-lp-aside aria-controls="lp-aside" aria-expanded="false" aria-label="打开导航"><i class="fa fa-bars"></i></button>
  <a class="lp-brand" href="./"><img src="/assets/img/lp-brand/lpao-logo-sm.webp" alt="Lpao" width="110" height="49"></a>
</header>
<aside class="lp-aside" id="lp-aside" aria-label="管理后台导航">
  <a class="lp-brand" href="./"><img src="/assets/img/lp-brand/lpao-logo-sm.webp" srcset="/assets/img/lp-brand/lpao-logo-sm.webp 1x, /assets/img/lp-brand/lpao-logo.webp 2x" alt="Lpao" width="110" height="49"></a>
  <ul class="lp-nav">
<?php foreach($lpNav as $node){ $on = checkIfActive($node[3]); if(empty($node[4])){ ?>
    <li><a class="lp-nav-link <?php echo $on?>" href="<?php echo $node[0]?>"<?php if($on) echo ' aria-current="page"'?>><i class="fa <?php echo $node[1]?>"></i><span><?php echo $node[2]?></span></a></li>
<?php }else{ ?>
    <li>
      <details class="lp-nav-group"<?php if($on) echo ' open'?>>
        <summary class="lp-nav-link"><i class="fa <?php echo $node[1]?>"></i><span><?php echo $node[2]?></span></summary>
        <ul class="lp-nav-sub">
<?php foreach(array_filter($node[4]) as $item){ $cur = $lpIsCurrent($item[0]); ?>
          <li><a class="lp-nav-link<?php if($cur) echo ' active'?>" href="<?php echo $item[0]?>"<?php if($cur) echo ' aria-current="page"'; if(!empty($item[2])) echo ' target="_blank" rel="noopener"'?>><?php echo $item[1]?></a></li>
<?php } ?>
        </ul>
      </details>
    </li>
<?php } } ?>
  </ul>
  <div class="lp-aside-foot">
    <span class="lp-user"><i class="fa fa-user-circle-o"></i> <?php echo htmlspecialchars((string)$conf['admin_user'], ENT_QUOTES, 'UTF-8')?></span>
    <a class="btn btn-sm btn-default" href="./login.php?logout" onclick="return confirm('是否确定退出登录？')" title="退出登录" aria-label="退出登录"><i class="fa fa-power-off"></i></a>
  </div>
</aside>
<div class="lp-mask" data-lp-aside></div>
<script>
(function(){
  var body=document.body,toggles=document.querySelectorAll('[data-lp-aside]');
  function set(open){
    body.classList.toggle('lp-aside-open',open);
    for(var i=0;i<toggles.length;i++) if(toggles[i].hasAttribute('aria-expanded')) toggles[i].setAttribute('aria-expanded',open?'true':'false');
  }
  for(var i=0;i<toggles.length;i++) toggles[i].addEventListener('click',function(){set(!body.classList.contains('lp-aside-open'));});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&body.classList.contains('lp-aside-open'))set(false);});
})();
</script>

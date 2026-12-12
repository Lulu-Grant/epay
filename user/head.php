<?php
@header('Content-Type: text/html; charset=UTF-8');
if($userrow['status']==0){
	sysmsg('该商户账户已停用，请联系平台管理员。');
}
// 后台「用户中心风格」只决定强调色：0/1 默认香槟金，2/3 琥珀，4/5 青蓝，6/7 紫色
$lpAccent = [2=>'amber',3=>'amber',4=>'cyan',5=>'cyan',6=>'violet',7=>'violet'][(int)$conf['user_style']] ?? '';
$groupconfig = getGroupConfig($userrow['gid']);
$conf = array_merge($conf, $groupconfig);
if(!empty($admin_sso_session)){
	if(empty($_SESSION['admin_sso_logout_csrf'])) $_SESSION['admin_sso_logout_csrf'] = bin2hex(random_bytes(32));
	$adminSsoExpires = strtotime((string)$admin_sso_session['expires_at']);
}
?>
<!DOCTYPE html>
<html lang="zh-CN" data-lp-theme="console"<?php if($lpAccent) echo ' data-lp-accent="'.$lpAccent.'"'?>>
<head>
  <meta charset="utf-8" />
  <title><?php echo $title?> | <?php echo $conf['sitename']?></title>
  <script><?php readfile(__DIR__.'/../assets/js/script-error.js'); ?></script>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="color-scheme" content="dark">
  <meta name="theme-color" content="#191919">
  <link rel="stylesheet" href="/assets/css/lp-dark/tokens.css?v=c3">
  <link rel="preload" href="/assets/fonts/lp-icons.woff2?v=e516ed42" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/assets/css/lp-icons.css?v=e516ed42">
  <link rel="stylesheet" href="/assets/css/console.css?v=c6" id="layuicss-layer">
  <script src="/assets/js/console-shell.js?v=2" defer></script>
</head>
<body class="lp-shell">
<header class="lp-topbar">
  <button type="button" class="lp-topbar-btn" data-lp-aside aria-controls="lp-aside" aria-expanded="false" aria-label="打开导航"><i class="fa fa-bars"></i></button>
  <a class="lp-brand" href="./"><img src="/assets/img/lp-brand/lpao-logo-sm.webp" alt="乐跑" width="110" height="49"></a>
</header>
<aside class="lp-aside" id="lp-aside" aria-label="商户中心导航">
  <a class="lp-brand" href="./"><img src="/assets/img/lp-brand/lpao-logo-sm.webp" srcset="/assets/img/lp-brand/lpao-logo-sm.webp 1x, /assets/img/lp-brand/lpao-logo.webp 2x" alt="乐跑" width="110" height="49"></a>
  <ul class="lp-nav">
    <li><a class="lp-nav-link <?php echo checkIfActive('index,')?>" href="./"><i class="fa fa-home"></i><span>用户中心</span></a></li>
    <li>
      <details class="lp-nav-group"<?php if(checkIfActive('userinfo,editinfo,certificate,telegram')) echo ' open'?>>
        <summary class="lp-nav-link"><i class="fa fa-id-card-o"></i><span>个人资料</span></summary>
        <ul class="lp-nav-sub">
          <li><a class="lp-nav-link<?php if(checkIfActive('userinfo') && ($_GET['mod'] ?? '')==='api') echo ' active'?>" href="userinfo.php?mod=api">API信息</a></li>
          <li><a class="lp-nav-link <?php echo checkIfActive('editinfo')?>" href="editinfo.php">修改资料</a></li>
          <li><a class="lp-nav-link<?php if(checkIfActive('userinfo') && ($_GET['mod'] ?? '')==='account') echo ' active'?>" href="userinfo.php?mod=account">修改密码</a></li>
          <li><a class="lp-nav-link <?php echo checkIfActive('telegram')?>" href="telegram.php">Telegram通知</a></li>
<?php if($conf['cert_open']>0){?>
          <li><a class="lp-nav-link <?php echo checkIfActive('certificate')?>" href="certificate.php">实名认证</a></li>
<?php }?>
        </ul>
      </details>
    </li>
    <li class="lp-nav-label">查询</li>
    <li><a class="lp-nav-link <?php echo checkIfActive('order')?>" href="order.php"><i class="fa fa-list-alt"></i><span>订单记录</span></a></li>
    <li><a class="lp-nav-link <?php echo checkIfActive('settle')?>" href="settle.php"><i class="fa fa-check-square-o"></i><span>结算记录</span></a></li>
    <li><a class="lp-nav-link <?php echo checkIfActive('record')?>" href="record.php"><i class="fa fa-calendar"></i><span>资金明细</span></a></li>
<?php if($conf['settle_open']==2||$conf['settle_open']==3){?>
    <li><a class="lp-nav-link <?php echo checkIfActive('apply')?>" href="apply.php"><i class="fa fa-pencil-square-o"></i><span>申请提现</span><?php if((int)$userrow['settle']!==1){?><small class="text-warning">结算受限</small><?php }?></a></li>
<?php }?>
<?php if($conf['recharge']==1){?>
    <li><a class="lp-nav-link <?php echo checkIfActive('recharge')?>" href="recharge.php"><i class="fa fa-cny"></i><span>余额充值</span></a></li>
<?php }?>
<?php if($conf['group_buy']==1){?>
    <li><a class="lp-nav-link <?php echo checkIfActive('groupbuy')?>" href="groupbuy.php"><i class="fa fa-shopping-cart"></i><span>购买会员</span></a></li>
<?php }?>
<?php if($conf['pay_domain_open']==1){?>
    <li><a class="lp-nav-link <?php echo checkIfActive('domain')?>" href="domain.php"><i class="fa fa-globe"></i><span>授权域名</span></a></li>
<?php }?>
    <li><a class="lp-nav-link <?php echo checkIfActive('defense')?>" href="defense.php"><i class="fa fa-shield"></i><span>支付防御</span></a></li>
<?php if(!empty($conf['merchant_complain_view_enabled'])){
  $complain_total = 0;
  try{
    $complain_total = (new \lib\Complain\MerchantViewService($DB, $conf))->pendingCount($uid);
  }catch(Throwable $e){
    error_log('Merchant complaint menu count failed: '.$e->getMessage());
  }
?>
    <li><a class="lp-nav-link <?php echo checkIfActive('complain,complain_info')?>" href="complain.php"><i class="fa fa-commenting"></i><span>交易投诉</span><?php if($complain_total>0) echo '<span class="label label-danger">'.intval($complain_total).'</span>'?></a></li>
<?php }?>
    <li class="lp-nav-label">其他</li>
<?php if($conf['user_transfer']==1){?>
    <li><a class="lp-nav-link <?php echo checkIfActive('transfer,transfer_add')?>" href="transfer.php"><i class="fa fa-send-o"></i><span>代付管理</span></a></li>
<?php }?>
<?php if($conf['onecode']==1){?>
    <li><a class="lp-nav-link <?php echo checkIfActive('onecode')?>" href="onecode.php"><i class="fa fa-qrcode"></i><span>聚合收款</span></a></li>
<?php }?>
<?php if($conf['invite_open']==1){?>
    <li><a class="lp-nav-link <?php echo checkIfActive('invite')?>" href="invite.php"><i class="fa fa-share-alt"></i><span>邀请返现</span></a></li>
<?php }?>
    <li><a class="lp-nav-link" href="/doc.html" target="_blank" rel="noopener"><i class="fa fa-book"></i><span>开发文档</span></a></li>
    <li><a class="lp-nav-link" href="help_center.php?doc=merchant-quickstart" target="_blank" rel="noopener"><i class="fa fa-question-circle"></i><span>使用帮助</span></a></li>
<?php if(!empty($conf['qqqun'])){?>
    <li><a class="lp-nav-link" href="<?php echo $conf['qqqun']?>" target="_blank" rel="noopener"><i class="fa fa-qq"></i><span>产品QQ群</span></a></li>
<?php }?>
<?php if(!empty($conf['appurl'])){?>
    <li><a class="lp-nav-link" href="<?php echo $conf['appurl']?>" target="_blank" rel="noopener"><i class="fa fa-android"></i><span>APP下载</span></a></li>
<?php }?>
  </ul>
  <div class="lp-aside-foot">
    <span class="lp-user"><i class="fa fa-user-circle-o"></i> 商户 <?php echo $uid?></span>
<?php if(!empty($admin_sso_session)){?>
    <button type="submit" form="admin-sso-exit-menu" class="btn btn-sm btn-default" title="退出代登录" aria-label="退出代登录"><i class="fa fa-sign-out"></i></button>
<?php }else{?>
    <a class="btn btn-sm btn-default" href="login.php?logout" title="退出登录" aria-label="退出登录"><i class="fa fa-power-off"></i></a>
<?php }?>
  </div>
</aside>
<div class="lp-mask" data-lp-aside></div>
<?php if(!empty($admin_sso_session)){?>
<div class="lp-notice">
  <div class="admin-sso-indicator" role="status">
    <i class="fa fa-user-secret"></i>
    <span>管理员代登录：UID <?php echo intval($uid)?>，有效至 <?php echo date('H:i', $adminSsoExpires)?></span>
    <form id="admin-sso-exit-menu" method="post" action="<?php echo htmlspecialchars(\lib\AdminSso::endpoint($conf, 'merchant'), ENT_QUOTES, 'UTF-8')?>">
      <input type="hidden" name="action" value="logout">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_sso_logout_csrf'], ENT_QUOTES, 'UTF-8')?>">
      <button type="submit" class="btn btn-sm btn-warning">退出代登录</button>
    </form>
  </div>
</div>
<?php }?>

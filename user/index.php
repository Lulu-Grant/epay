<?php
include("../includes/common.php");

if(isset($_GET['invite'])){
    $invite_code = trim($_GET['invite']);
    $uid = get_invite_uid($invite_code);
    if($uid && is_numeric($uid)){
        $_SESSION['invite_uid'] = intval($uid);
    }
}

if($islogin2==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

if(empty($userrow['account']) || empty($userrow['username'])){
	exit("<script language='javascript'>window.location.href='./completeinfo.php';</script>");
}

if($userrow['status']==0){
	$status = '<font color="red">已封禁</font>';
}elseif($userrow['pay']==0 && $userrow['settle']==0){
	$status = '<font color="red">关闭支付、结算</font>';
}elseif($userrow['pay']==0){
	$status = '<font color="red">关闭支付</font>';
}elseif($userrow['settle']==0){
	$status = '<font color="red">关闭结算</font>';
}elseif($conf['cert_force']==1 && $userrow['cert']==0){
	$status = '<a href="certificate.php"><font color="red">未实名认证</font></a>';
}elseif($userrow['pay']==2){
	$status = '<font color="orange">待审核</font>';
}else{
	$status = '<font color="green">正常</font>';
}
$title='用户中心';
include './head.php';
?>
<?php
// 最近 9 笔已完成结算，按时间先后排列，用于结算走势图
$settle_rows = array_reverse($DB->getAll("SELECT money,addtime FROM pre_settle WHERE uid={$uid} AND status=1 ORDER BY id DESC LIMIT 9"));
$has_settle_data = count($settle_rows) > 0;

$list = $DB->getAll("SELECT * FROM pre_anounce WHERE status=1 ORDER BY sort ASC");

// 通道表格的表头和费率在服务端输出，异步只填金额，加载时表格高度不变
$dash_types = \lib\Channel::getTypes($uid, $userrow['gid']);
?>
 <div id="content" role="main">
		<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="welcome-dialog-title" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">关闭</span>
						</button>
						<h4 class="modal-title" id="welcome-dialog-title">欢迎回来</h4>
					</div>
					<div class="modal-body">
<?php echo $conf['modal']?>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-default" data-dismiss="modal">关闭</button>
					</div>
				</div>
			</div>
		</div>

<header class="lp-page-head">
  <h1>用户中心</h1>
  <small>欢迎使用<?php echo $conf['sitename']?></small>
</header>
<div class="container">
<div id="dashboard-data-status" class="sr-only" role="status" aria-live="polite">首页统计加载中</div>
<!-- stats -->
<?php
if($conf['cert_force']==1 && $userrow['cert']==0){
	echo '<div class="alert alert-danger"><span class="label label-danger">重要</span>&nbsp;请完成实名认证，否则您的商户无法正常收款！ <a href="./certificate.php" class="btn btn-default btn-xs">立即实名认证</a></div>';
}
if($conf['verifytype']==1 && empty($userrow['phone'])){
	echo '<div class="alert alert-warning"><span class="label label-warning">提示</span>&nbsp;您还没有绑定密保手机，请&nbsp;<a href="editinfo.php" class="btn btn-default btn-xs">尽快绑定</a></div>';
}elseif($conf['verifytype']==0 && empty($userrow['email'])){
	echo '<div class="alert alert-warning"><span class="label label-warning">提示</span>&nbsp;您还没有绑定密保邮箱，请&nbsp;<a href="editinfo.php" class="btn btn-default btn-xs">尽快绑定</a></div>';
}
if(empty($userrow['pwd'])){
	echo '<div class="alert alert-warning"><span class="label label-warning">提示</span>&nbsp;您还没有设置登录密码，请&nbsp;<a href="userinfo.php?mod=account" class="btn btn-default btn-xs">点此设置</a>，设置登录密码之后你就可以使用手机号/邮箱+密码登录</div>';
}
?>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label"><i class="fa fa-money"></i> 商户当前余额</div>
    <div class="stat-value"><small>￥</small><?php echo $userrow['money']?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label"><i class="fa fa-check-square-o"></i> 已结算余额</div>
    <div class="stat-value"><small>￥</small><span id="settle_money">加载中</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-label"><i class="fa fa-area-chart"></i> 订单总数</div>
    <div class="stat-value"><span id="orders">加载中</span><small>个</small></div>
  </div>
  <div class="stat-card">
    <div class="stat-label"><i class="fa fa-cart-plus"></i> 今日订单</div>
    <div class="stat-value"><span id="orders_today">加载中</span><small>个</small></div>
    <div class="stat-note">昨日 <span id="orders_lastday">加载中</span> 个</div>
  </div>
</div>
<div class="row">
  <div class="col-md-6">
    <div class="panel">
      <div class="panel-body profile-card">
        <img class="profile-avatar" src="<?php echo ($userrow['qq'])?'//q2.qlogo.cn/headimg_dl?bs=qq&dst_uin='.$userrow['qq'].'&src_uin='.$userrow['qq'].'&fid='.$userrow['qq'].'&spec=100&url_enc=0&referer=bu_interface&term_type=PC':'assets/img/user.png'?>" alt="商户头像" width="56" height="56">
        <div class="profile-main">
          <div class="profile-name">欢迎您，<?php echo $userrow['username']?></div>
          <div class="text-muted">商户状态：<?php echo $status;?></div>
        </div>
        <div class="profile-actions">
          <a class="btn btn-sm btn-default" href="./editinfo.php"><i class="fa fa-cog"></i> 修改资料</a>
          <a class="btn btn-sm btn-default" href="./userinfo.php?mod=api"><i class="fa fa-lock"></i> API信息</a>
        </div>
      </div>
      <div class="profile-income">
        <div><div class="profile-income-value" id="order_today_all"></div><span class="text-muted">今日收入</span></div>
        <div><div class="profile-income-value" id="order_lastday_all"></div><span class="text-muted">昨日收入</span></div>
      </div>
    </div>
    <div class="panel">
      <div class="panel-heading"><h3 class="panel-title">收入统计与通道费率</h3></div>
      <div class="table-responsive">
        <table class="table table-striped text-center">
          <thead><tr id="paytypes"><?php foreach($dash_types as $row){ ?><th class="text-center"><img src="/assets/icon/<?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8')?>.ico" width="18" height="18" alt="">&nbsp;<?php echo htmlspecialchars($row['showname'], ENT_QUOTES, 'UTF-8')?></th><?php } ?></tr></thead>
          <tbody>
            <tr id="order_today"><?php foreach($dash_types as $row){ ?><td>今日：<span data-channel="<?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8')?>">—</span> 元</td><?php } ?></tr>
            <tr id="order_lastday"><?php foreach($dash_types as $row){ ?><td>昨日：<span data-channel="<?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8')?>">—</span> 元</td><?php } ?></tr>
            <tr id="payrates"><?php foreach($dash_types as $row){ $rate = isset($row['rate']) && is_numeric($row['rate']) ? (float)$row['rate'] : 100.00; ?><td>费率：<?php echo round(100-$rate, 2)?> %</td><?php } ?></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="panel">
      <div class="panel-heading"><h3 class="panel-title">公告通知</h3></div>
      <div class="list-group">
<?php foreach($list as $row){?>
        <div class="list-group-item"><i class="fa fa-volume-up text-muted"></i> <font color="<?php echo $row['color']?$row['color']:null?>"><?php echo $row['content']?></font> <small class="text-muted"><?php echo $row['addtime']?></small></div>
<?php }?>
      </div>
    </div>
    <div class="panel">
      <div class="panel-heading panel-heading-flex"><h3 class="panel-title">结算走势</h3><a class="small" href="./settle.php">查看结算记录</a></div>
      <div class="panel-body">
<?php if($has_settle_data){
  // 服务端绘制的 SVG 折线图：y 轴取整刻度，每个结算点一列悬停区域（显示日期与金额）
  $w = 560; $h = 220; $pl = 52; $pr = 16; $pt = 16; $pb = 28;
  $max = max(array_map(function($r){ return (float)$r['money']; }, $settle_rows));
  $raw = $max > 0 ? $max / 4 : 1;
  $mag = pow(10, floor(log10($raw)));
  foreach([1, 2, 2.5, 5, 10] as $m){ $step = $m * $mag; if($step >= $raw) break; }
  $top = $step * max(1, ceil($max / $step));
  $n = count($settle_rows);
  $colw = ($w - $pl - $pr) / $n;
  $x = function($i) use ($pl, $colw){ return round($pl + $colw * ($i + 0.5), 1); };
  $y = function($v) use ($pt, $h, $pb, $top){ return round($pt + ($h - $pt - $pb) * (1 - $v / $top), 1); };
  $fmt = function($v) use ($step){ return number_format($v, $step < 1 ? 2 : 0); };
  $line = '';
  foreach($settle_rows as $i => $r) $line .= ($i ? ' L' : 'M').$x($i).' '.$y((float)$r['money']);
  $area = $line.' L'.$x($n - 1).' '.($h - $pb).' L'.$x(0).' '.($h - $pb).' Z';
?>
        <svg class="settle-chart" viewBox="0 0 <?php echo $w?> <?php echo $h?>" role="img" aria-label="最近 <?php echo $n?> 笔结算金额走势">
<?php for($t = 0; $t <= $top + $step / 2; $t += $step){ $ty = $y($t); ?>
          <line class="settle-chart-grid" x1="<?php echo $pl?>" x2="<?php echo $w - $pr?>" y1="<?php echo $ty?>" y2="<?php echo $ty?>"/>
          <text class="settle-chart-axis" x="<?php echo $pl - 8?>" y="<?php echo $ty + 4?>" text-anchor="end"><?php echo $fmt($t)?></text>
<?php } ?>
          <path class="settle-chart-area" d="<?php echo $area?>"/>
          <path class="settle-chart-line" d="<?php echo $line?>"/>
<?php foreach($settle_rows as $i => $r){ $px = $x($i); $py = $y((float)$r['money']); $date = date('m-d', strtotime($r['addtime'])); $money = '￥'.number_format((float)$r['money'], 2); ?>
          <g class="settle-chart-col" tabindex="0">
            <title><?php echo $date.' 结算 '.$money?></title>
            <rect class="settle-chart-hit" x="<?php echo round($px - $colw / 2, 1)?>" y="<?php echo $pt?>" width="<?php echo round($colw, 1)?>" height="<?php echo $h - $pt - $pb?>"/>
            <line class="settle-chart-cross" x1="<?php echo $px?>" x2="<?php echo $px?>" y1="<?php echo $pt?>" y2="<?php echo $h - $pb?>"/>
            <circle class="settle-chart-dot" cx="<?php echo $px?>" cy="<?php echo $py?>" r="4"/>
            <text class="settle-chart-axis" x="<?php echo $px?>" y="<?php echo $h - 8?>" text-anchor="middle"><?php echo $date?></text>
            <text class="settle-chart-tip" x="<?php echo $px?>" y="<?php echo max($pt + 12, $py - 12)?>" text-anchor="<?php echo $i == 0 ? 'start' : ($i == $n - 1 ? 'end' : 'middle')?>"><?php echo $money?></text>
          </g>
<?php } ?>
        </svg>
<?php }else{?>
        <div class="dashboard-empty-state" role="status"><strong>暂无结算记录</strong><p>完成结算后，这里会显示最近的结算趋势。</p></div>
<?php }?>
      </div>
    </div>
  </div>
</div>
</div>
    </div>
  

<?php include 'foot.php';?>
<script>
$(document).ready(function(){
	$.ajax({
		type : "GET",
		url : "ajax2.php?act=getcount",
		dataType : 'json',
		async: true,
		success : function(data) {
			$('#orders').html(data.orders);
			$('#orders_today').html(data.orders_today);
			$('#orders_lastday').html(data.orders_lastday);
			$('#settle_money').html(data.settle_money);
			$('#order_today_all').html(data.order_today_all);
			$('#order_lastday_all').html(data.order_lastday_all);
			var todayCells = $('#order_today [data-channel]'), lastdayCells = $('#order_lastday [data-channel]');
			$.each(data.channels, function (i, item) {
				var match = function(){ return this.getAttribute('data-channel') === item.name; };
				todayCells.filter(match).text(item.order_today);
				lastdayCells.filter(match).text(item.order_lastday);
			});
			$('#dashboard-data-status').text('首页统计已更新');
		},
		error : function() {
			$('#orders,#orders_today,#orders_lastday,#settle_money').text('加载失败');
			$('#dashboard-data-status').text('首页统计加载失败，请刷新页面重试。').addClass('text-danger');
		}
	});
	<?php if(!empty($conf['modal'])){?>
	$('#myModal').modal('show');
	<?php }?>
});
</script>

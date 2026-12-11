<?php
include("../includes/common.php");
if($islogin2==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title='使用说明';
include './head.php';
?>
<?php

?>
 <div id="content" role="main">
<header class="lp-page-head">
  <h1>使用说明</h1>
</header>
<div class="container">
<?php if(isset($msg)){?>
<div class="alert alert-info">
	<?php echo $msg?>
</div>
<?php }?>
	<div class="panel panel-default">
		<div class="panel-heading">
			使用说明
		</div>
		<div class="panel-body">
		<h3>1分钟读懂<?php echo $conf['sitename']?>交易规则</h3>
			<div><span> 
<p>
	<strong>一、交易即时到账</strong> 
</p>
<p>
	你的客户通过<?php echo $conf['sitename']?>中任意一种付款方式（支付宝、微信支付、财付通、QQ钱包）付款成功后均会时时到账于你的<?php echo $conf['sitename']?>账户，你可以在用户中心或订单记录中查看。
</p>
<p>
	<strong>二、T+1提现方案详解</strong> 
</p>
<p>
	1、星期一、<span>星期</span>二、<span>星期</span>三、<span>星期</span>四、<span>星期五、</span><span>星期</span><span>六、</span><span>星期</span><span>日</span>，0点~23点59分59秒间提现的资金将于次日23点前到账。
</p>
<!--p>
	<span>2、国家法定节假日期间提现的资金将于 节假日后第一个工作日23点前到账。</span> 
</p-->
<p>
	<strong>三、提现费率</strong> 
</p>
<table class="table table-striped table-condensed">
	<tbody>
		<tr class="info">
			<td>
				<p>
					<strong>单笔提现金额</strong> 
				</p>
			</td>
			<td>
				<p>
					<strong>提现费率</strong> 
				</p>
			</td>
		</tr>
		<tr>
			<td>
				<p>
					大于10元起提上不封顶
				</p>
			</td>
			<td>
				<p>
					0.5%（最高25元）
				</p>
			</td>
		</tr>
	</tbody>
</table>
<p>
	提现时手续费不足1元按1元收取
</p>
<p>
	<strong>四、多种结算方式</strong> 
</p>
<p>
	<span><?php echo $conf['sitename']?></span>官方企业支付宝 -&gt; 您的个人支付宝（小额）
</p>
<p>
	<span><?php echo $conf['sitename']?></span>官方对公账户 -&gt; 您的个人银行卡（大额）
</p>
</span></div>

		</div>
	</div>
</div>
    </div>
  

<?php include 'foot.php';?>
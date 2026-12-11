<?php
/**
 * 登录
**/
$is_defend=true;
include("../includes/common.php");

if(isset($_GET['logout'])){
	if(!checkRefererHost())exit();
	setcookie("user_token", "", time() - 2592000);
	@header('Content-Type: text/html; charset=UTF-8');
	exit("<script language='javascript'>alert('您已成功注销本次登录！');window.location.href='./login.php';</script>");
}elseif($islogin2==1){
	exit("<script language='javascript'>alert('您已登录！');window.location.href='./';</script>");
}
$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
$login_display_name = '乐跑商户登录';
$login_mode = isset($_GET['m']) && $_GET['m'] === 'key' ? 'key' : 'password';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8" />
<title>登录 | <?php echo $login_display_name?></title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="color-scheme" content="dark">
<link rel="stylesheet" href="/assets/css/lp-dark/tokens.css?v=c1">
<link rel="stylesheet" href="<?php echo $cdnpublic?>font-awesome/4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" href="/assets/css/console.css?v=c1" id="layuicss-layer">
</head>
<body>
<main class="lp-auth">
<div class="lp-auth-card">
<a class="lp-auth-brand" href="/"><img src="/assets/img/lp-brand/lpao-logo-login.webp" srcset="/assets/img/lp-brand/lpao-logo-login.webp 1x, /assets/img/lp-brand/lpao-logo@2x.webp 2x" alt="乐跑" width="160" height="72"></a>
<div class="panel">
<div class="panel-body">
<h1 class="lp-auth-title">商户登录</h1>
<form name="form" method="post" action="login.php">
<input type="hidden" name="csrf_token" value="<?php echo $csrf_token?>">
<?php if(!$conf['close_keylogin']){?>
<ul class="nav nav-tabs nav-justified lp-auth-tabs" aria-label="选择登录方式">
  <li class="<?php echo $login_mode!=='key'?'active':null;?>"><a href="./login.php" <?php echo $login_mode!=='key'?'aria-current="page"':null;?>>密码登录</a></li>
  <li class="<?php echo $login_mode==='key'?'active':null;?>"><a href="./login.php?m=key" <?php echo $login_mode==='key'?'aria-current="page"':null;?>>商户密钥登录</a></li>
</ul>
<?php }?>
<?php if($login_mode==='key'){?>
<input type="hidden" name="type" value="0"/>
<div class="form-group">
<label class="control-label" for="login-merchant-id">商户 ID</label>
<input id="login-merchant-id" type="text" name="user" placeholder="请输入商户 ID" value="" class="form-control input-lg" inputmode="numeric" autocomplete="username" required onkeydown="if(event.keyCode==13){$('#submit').click()}">
</div>
<div class="form-group">
<label class="control-label" for="login-merchant-key">商户密钥</label>
<input id="login-merchant-key" type="password" name="pass" placeholder="请输入商户密钥" value="" class="form-control input-lg" autocomplete="current-password" required onkeydown="if(event.keyCode==13){$('#submit').click()}">
</div>
<?php }else{?>
<input type="hidden" name="type" value="1"/>
<div class="form-group">
<label class="control-label" for="login-account">邮箱或手机号码</label>
<input id="login-account" type="text" name="user" placeholder="请输入邮箱或手机号码" value="" class="form-control input-lg" autocomplete="username" required onkeydown="if(event.keyCode==13){$('#submit').click()}">
</div>
<div class="form-group">
<label class="control-label" for="login-password">登录密码</label>
<input id="login-password" type="password" name="pass" placeholder="请输入登录密码" value="" class="form-control input-lg" autocomplete="current-password" required onkeydown="if(event.keyCode==13){$('#submit').click()}">
</div>
<?php }?>
<?php if($conf['captcha_open_login']==1){?>
<div class="form-group captcha" id="captcha">
  <div class="captcha-text" id="captcha_text">正在加载验证码</div>
  <div class="captcha-text" id="captcha_wait" hidden><span class="loading-dots"><i></i><i></i><i></i></span></div>
</div>
<div id="captchaform"></div>
<?php }?>
<button type="button" class="btn btn-lg btn-primary btn-block" id="submit">立即登录</button>
</form>
<div class="lp-auth-links">
<a href="findpwd.php"><i class="fa fa-unlock"></i> 找回密码</a>
<?php if($conf['reg_open']!=0){?><a href="reg.php"><i class="fa fa-user-plus"></i> 注册商户</a><?php }?>
</div>
<?php if(!isset($_GET['connect']) && ($conf['login_alipay']>0 || $conf['login_alipay']==-1 || $conf['login_qq']>0 || $conf['login_wx']>0 || $conf['login_wx']==-1)){?>
<div class="lp-auth-oauth">
<?php if($conf['login_alipay']>0 || $conf['login_alipay']==-1){?>
<button type="button" class="btn btn-default btn-icon" aria-label="支付宝快捷登录" title="支付宝快捷登录" onclick="connect('alipay')"><img src="../assets/icon/alipay.ico" alt="" width="18" height="18"></button>
<?php }?>
<?php if($conf['login_qq']>0){?>
<button type="button" class="btn btn-default btn-icon" aria-label="QQ快捷登录" title="QQ快捷登录" onclick="connect('qq')"><i class="fa fa-qq fa-lg text-qq" aria-hidden="true"></i></button>
<?php }?>
<?php if($conf['login_wx']>0 || $conf['login_wx']==-1){?>
<button type="button" class="btn btn-default btn-icon" aria-label="微信快捷登录" title="微信快捷登录" onclick="connect('wx')"><i class="fa fa-wechat fa-lg text-wx" aria-hidden="true"></i></button>
<?php }?>
</div>
<?php }?>
</div>
</div>
<div class="lp-auth-foot"><a href="/"><?php echo $login_display_name?></a> · &copy; 2016~<?php echo date("Y")?></div>
</div>
</main>
<script src="<?php echo $cdnpublic?>jquery/3.4.1/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.min.js"></script>
<script src="/assets/cdn/geetest/static/tools/gt.js"></script>
<script>
var captcha_open = 0;
var handlerEmbed = function (captchaObj) {
	captchaObj.appendTo('#captcha');
	captchaObj.onReady(function () {
		$("#captcha_wait").hide();
	}).onSuccess(function () {
		var result = captchaObj.getValidate();
		if (!result) {
			return alert('请完成验证');
		}
		$("#captchaform").html('<input type="hidden" name="geetest_challenge" value="'+result.geetest_challenge+'" /><input type="hidden" name="geetest_validate" value="'+result.geetest_validate+'" /><input type="hidden" name="geetest_seccode" value="'+result.geetest_seccode+'" />');
		$.captchaObj = captchaObj;
	});
};
$(document).ready(function(){
	if($("#captcha").length>0) captcha_open=1;
	$("#submit").click(function(){
		var type=$("input[name='type']").val();
		var user=$("input[name='user']").val();
		var pass=$("input[name='pass']").val();
		if(user=='' || pass==''){layer.alert(type==1?'账号和密码不能为空！':'ID和密钥不能为空！');return false;}
		submitLogin(type,user,pass);
	});
	if(captcha_open==1){
	$.ajax({
		url: "./ajax.php?act=captcha&t=" + (new Date()).getTime(),
		type: "get",
		dataType: "json",
		success: function (data) {
			$('#captcha_text').hide();
			$('#captcha_wait').show();
			initGeetest({
				gt: data.gt,
				challenge: data.challenge,
				new_captcha: data.new_captcha,
				product: "popup",
				width: "100%",
				offline: !data.success
			}, handlerEmbed);
		}
	});
	}
});
function submitLogin(type,user,pass){
	var csrf_token=$("input[name='csrf_token']").val();
	var data = {type:type, user:user, pass:pass, csrf_token:csrf_token};
	if(captcha_open == 1){
		var geetest_challenge = $("input[name='geetest_challenge']").val();
		var geetest_validate = $("input[name='geetest_validate']").val();
		var geetest_seccode = $("input[name='geetest_seccode']").val();
		if(geetest_challenge == ""){
			layer.alert('请先完成滑动验证！'); return false;
		}
		var adddata = {geetest_challenge:geetest_challenge, geetest_validate:geetest_validate, geetest_seccode:geetest_seccode};
	}
	var ii = layer.load();
	$.ajax({
		type: "POST",
		dataType: "json",
		data: Object.assign(data, adddata),
		url: "ajax.php?act=login",
		success: function (data, textStatus) {
			layer.close(ii);
			if (data.code == 0) {
				layer.msg(data.msg, {icon: 16,time: 10000,shade:[0.3, "#000"]});
				setTimeout(function(){ window.location.href=data.url }, 1000);
			}else{
				layer.alert(data.msg, {icon: 2});
				$.captchaObj.reset();
			}
		},
		error: function (data) {
			layer.msg('服务器错误', {icon: 2});
			return false;
		}
	});
}
function connect(type){
	var ii = layer.load();
	$.ajax({
		type : "POST",
		url : "ajax.php?act=connect",
		data : {type:type},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				window.location.href = data.url;
			}else{
				layer.alert(data.msg, {icon: 7});
			}
		} 
	});
}
</script>
</body>
</html>

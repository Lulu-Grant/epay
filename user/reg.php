<?php
$is_defend=true;
include("../includes/common.php");
if(isset($_GET['regok'])){
	exit("<script language='javascript'>alert('恭喜你，商户注册成功！');window.location.href='./login.php';</script>");
}
if($islogin2==1){
	exit("<script language='javascript'>alert('您已登录！');window.location.href='./';</script>");
}

if($conf['reg_open']==0)sysmsg('未开放商户申请');

if(isset($_GET['invite'])){
    $invite_code = trim($_GET['invite']);
    $uid = get_invite_uid($invite_code);
    if($uid && is_numeric($uid)){
        $_SESSION['invite_uid'] = intval($uid);
    }
}

$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8" />
<title>申请商户 | <?php echo $conf['sitename']?></title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="color-scheme" content="dark">
<link rel="stylesheet" href="/assets/css/lp-dark/tokens.css?v=c2">
<link rel="stylesheet" href="<?php echo $cdnpublic?>font-awesome/4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" href="/assets/css/console.css?v=c2" id="layuicss-layer">
</head>
<body>
<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="registration-notice-title" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">关闭</span></button>
        <h4 class="modal-title" id="registration-notice-title">注册须知</h4>
      </div>
      <div class="modal-body">
<?php echo $conf['zhuce']?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">关闭</button>
      </div>
    </div>
  </div>
</div>
<main class="lp-auth">
<div class="lp-auth-card">
<a class="lp-auth-brand" href="/"><img src="/assets/img/lp-brand/lpao-logo-login.webp" srcset="/assets/img/lp-brand/lpao-logo-login.webp 1x, /assets/img/lp-brand/lpao-logo@2x.webp 2x" alt="乐跑" width="160" height="72"></a>
<div class="panel">
<div class="panel-body">
<h1 class="lp-auth-title">自助申请商户</h1>
<form name="form"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token?>"><input type="hidden" name="verifytype" value="<?php echo $conf['verifytype']?>">
<?php if($conf['reg_pay']){?><p class="alert alert-info">商户申请价格为：<b><?php echo $conf['reg_pay_price']?></b>元</p><?php }?>
<?php if($conf['verifytype']==1){?>
<div class="form-group">
<label class="control-label" for="registration-phone">手机号码（登录账号）</label>
<input id="registration-phone" type="tel" name="phone" placeholder="请输入手机号码" class="form-control input-lg" inputmode="tel" autocomplete="tel" required>
</div>
<div class="form-group">
<label class="control-label" for="registration-code">短信验证码</label>
<div class="input-group">
<input id="registration-code" type="text" name="code" placeholder="请输入短信验证码" class="form-control input-lg" inputmode="numeric" autocomplete="one-time-code" required>
<button type="button" class="input-group-addon" id="sendcode">获取验证码</button>
</div>
</div>
<?php }else{?>
<div class="form-group">
<label class="control-label" for="registration-email">邮箱（登录账号）</label>
<input id="registration-email" type="email" name="email" placeholder="请输入邮箱" class="form-control input-lg" inputmode="email" autocomplete="email" required>
</div>
<div class="form-group">
<label class="control-label" for="registration-code">邮箱验证码</label>
<div class="input-group">
<input id="registration-code" type="text" name="code" placeholder="请输入邮箱验证码" class="form-control input-lg" inputmode="numeric" autocomplete="one-time-code" required>
<button type="button" class="input-group-addon" id="sendcode">获取验证码</button>
</div>
</div>
<?php }?>
<div class="form-group">
<label class="control-label" for="registration-password">登录密码</label>
<input id="registration-password" type="password" name="pwd" placeholder="请输入登录密码" class="form-control input-lg" autocomplete="new-password" required>
</div>
<div class="form-group">
<label class="control-label" for="registration-password-confirm">确认登录密码</label>
<input id="registration-password-confirm" type="password" name="pwd2" placeholder="请再次输入登录密码" class="form-control input-lg" autocomplete="new-password" required>
</div>
<?php if($conf['reg_open']==2){?>
<div class="form-group">
<label class="control-label" for="registration-invite">邀请码</label>
<input id="registration-invite" type="text" name="invitecode" placeholder="请输入邀请码" class="form-control input-lg" autocomplete="off" required>
</div>
<?php }?>
<div class="checkbox">
<label><input type="checkbox" checked required> 同意<a href="../agreement.html" target="_blank">我们的条款</a></label>
</div>
<button type="button" id="submit" class="btn btn-lg btn-primary btn-block">立即注册</button>
</form>
<div class="lp-auth-links"><a href="login.php"><i class="fa fa-angle-left"></i> 返回登录</a></div>
</div>
</div>
<div class="lp-auth-foot"><a href="/"><?php echo $conf['sitename']?></a> · &copy; 2016~<?php echo date("Y")?></div>
</div>
</main>
<script src="<?php echo $cdnpublic?>jquery/3.4.1/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script src="<?php echo $cdnpublic?>jquery-cookie/1.4.1/jquery.cookie.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.min.js"></script>
<script src="/assets/cdn/geetest/static/tools/gt.js"></script>
<script>
function invokeSettime(obj){
    var countdown=60;
    settime(obj);
    function settime(obj) {
        if (countdown == 0) {
            $(obj).attr("data-lock", "false");
			$(obj).attr("disabled",false);
            $(obj).text("获取验证码");
            countdown = 60;
            return;
        } else {
			$(obj).attr("data-lock", "true");
            $(obj).attr("disabled",true);
            $(obj).text("(" + countdown + ") s 重新发送");
            countdown--;
        }
        setTimeout(function() {
                    settime(obj) }
                ,1000)
    }
}
var handlerEmbed = function (captchaObj) {
	var sendto;
	captchaObj.onReady(function () {
		$("#wait").hide();
	}).onSuccess(function () {
		var result = captchaObj.getValidate();
		if (!result) {
			return alert('请完成验证');
		}
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$.ajax({
			type : "POST",
			url : "ajax.php?act=sendcode",
			data : {sendto:sendto,geetest_challenge:result.geetest_challenge,geetest_validate:result.geetest_validate,geetest_seccode:result.geetest_seccode},
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code == 0){
					new invokeSettime("#sendcode");
					layer.msg('发送成功，请注意查收！');
				}else{
					layer.alert(data.msg);
					captchaObj.reset();
				}
			} 
		});
	});
	$('#sendcode').click(function () {
		if ($(this).attr("data-lock") === "true") return;
		if($("input[name='verifytype']").val()=='1'){
			sendto=$("input[name='phone']").val();
			if(sendto==''){layer.alert('手机号码不能为空！');return false;}
			if(sendto.length!=11){layer.alert('手机号码不正确！');return false;}
		}else{
			sendto=$("input[name='email']").val();
			if(sendto==''){layer.alert('邮箱不能为空！');return false;}
			var reg = /^([a-zA-Z0-9_-])+@([a-zA-Z0-9_-])+(.[a-zA-Z0-9_-])+/;
			if(!reg.test(sendto)){layer.alert('邮箱格式不正确！');return false;}
		}
		captchaObj.verify();
	});
};
$(document).ready(function(){
	$("#submit").click(function(){
		if ($(this).attr("data-lock") === "true") return;
		var email=$("input[name='email']").val();
		var phone=$("input[name='phone']").val();
		var code=$("input[name='code']").val();
		var pwd=$("input[name='pwd']").val();
		var pwd2=$("input[name='pwd2']").val();
		var invitecode=$("input[name='invitecode']").val();
		if(email=='' || phone=='' || code=='' || pwd=='' || pwd2==''){layer.alert('请确保各项不能为空！');return false;}
		if($("input[name='invitecode']").length>0 && invitecode==''){layer.alert('邀请码不能为空！');return false;}
		if(pwd!=pwd2){layer.alert('两次输入密码不一致！');return false;}
		if($("input[name='verifytype']").val()=='1'){
			if(phone.length!=11){layer.alert('手机号码不正确！');return false;}
		}else{
			var reg = /^([a-zA-Z0-9_-])+@([a-zA-Z0-9_-])+(.[a-zA-Z0-9_-])+/;
			if(!reg.test(email)){layer.alert('邮箱格式不正确！');return false;}
		}
		var ii = layer.load();
		$(this).attr("data-lock", "true");
		var csrf_token=$("input[name='csrf_token']").val();
		$.ajax({
			type : "POST",
			url : "ajax.php?act=reg",
			data : {email:email,phone:phone,code:code,pwd:pwd,invitecode:invitecode,csrf_token:csrf_token},
			dataType : 'json',
			success : function(data) {
				$("#submit").attr("data-lock", "false");
				layer.close(ii);
				if(data.code == 1){
					layer.alert('恭喜你，商户申请成功！', {icon: 1}, function(){
						window.location.href="./login.php";
					});
				}else if(data.code == 2){
					var paymsg = '';
					$.each(data.paytype, function(key, value) {
						paymsg+='<button class="btn btn-default btn-block" onclick="window.location.href=\'../submit2.php?typeid='+key+'&trade_no='+data.trade_no+'\'" style="margin-top:10px;"><img width="20" src="../assets/icon/'+value.name+'.ico" class="logo">'+value.showname+'</button>';
					});
					layer.alert('<center><h2>￥ '+data.need+'</h2><hr>'+paymsg+'<hr>提示：支付完成后即可直接登录</center>',{
						btn:[],
						title:'支付确认页面',
						closeBtn: false
					});
				}else{
					layer.alert(data.msg);
				}
			}
		});
	});
	$.ajax({
		// 获取id，challenge，success（是否启用failback）
		url: "ajax.php?act=captcha&t=" + (new Date()).getTime(), // 加随机数防止缓存
		type: "get",
		dataType: "json",
		success: function (data) {
			console.log(data);
			// 使用initGeetest接口
			// 参数1：配置参数
			// 参数2：回调，回调的第一个参数验证码对象，之后可以使用它做appendTo之类的事件
			initGeetest({
				width: '100%',
				gt: data.gt,
				challenge: data.challenge,
				new_captcha: data.new_captcha,
				product: "bind", // 产品形式，包括：float，embed，popup。注意只对PC版验证码有效
				offline: !data.success // 表示用户后台检测极验服务器是否宕机，一般不需要关注
				// 更多配置参数请参见：http://www.geetest.com/install/sections/idx-client-sdk.html#config
			}, handlerEmbed);
		}
	});
	<?php if(!empty($conf['zhuce'])){?>
	$('#myModal').modal('show');
	<?php }?>
});
</script>
</body>
</html>

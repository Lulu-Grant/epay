<?php
/**
 * 登录
**/
$verifycode = 0;//管理域已有 HTTP 基础认证，关闭容易产生会话问题的图片验证码
$login_limit_count = 5;//同一IP 24小时内允许的登录失败次数

function checkLoginRequestHost(){
  if(checkRefererHost()) return true;
  if(empty($_SERVER['HTTP_ORIGIN'])) return false;
  $originHost = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
  $requestHost = $_SERVER['HTTP_HOST'];
  if(strpos($requestHost, ':') !== false) $requestHost = substr($requestHost, 0, strpos($requestHost, ':'));
  return is_string($originHost) && hash_equals(strtolower($requestHost), strtolower($originHost));
}

if(!function_exists("imagecreate") || !file_exists('code.php'))$verifycode=0;
include("../includes/common.php");

if(isset($_GET['act']) && $_GET['act']=='login'){
  if(!checkLoginRequestHost())exit('{"code":403}');
  $username = trim($_POST['username']);
  $password = trim($_POST['password']);
  $code = trim($_POST['code']);
  if(empty($username) || empty($password)){
    exit(json_encode(['code'=>-1,'msg'=>'用户名或密码不能为空']));
  }
  if($verifycode==1 && (!$code || strtolower($code) != $_SESSION['vc_code'])){
    exit(json_encode(['code'=>-1,'msg'=>'验证码错误']));
  }
  // 失败次数按来源IP计，存在缓存表里，不再用一个全站共享的锁文件
  $login_limit_key = 'alf_'.substr(md5((string)$clientip), 0, 24); // pre_cache.k 只有 32 位
  $login_limit = json_decode((string)$CACHE->read($login_limit_key), true);
  if(!is_array($login_limit) || ($login_limit['time'] ?? 0) <= time()-86400){
    $login_limit = ['count'=>0,'time'=>0];
  }
  if($login_limit['count']>=$login_limit_count){
    exit(json_encode(['code'=>-1,'msg'=>'多次登录失败，当前IP暂时禁止登录，请24小时后再试']));
  }
  if(hash_equals((string)$conf['admin_user'], $username) && adminPasswordVerify($password, $conf['admin_pwd'])){
    if(!adminPasswordIsHashed($conf['admin_pwd']) || password_needs_rehash($conf['admin_pwd'], PASSWORD_DEFAULT)){
      $conf['admin_pwd'] = password_hash($password, PASSWORD_DEFAULT);
      saveSetting('admin_pwd', $conf['admin_pwd']);
      $CACHE->clear();
    }
    $weak = adminPasswordWeakness($password, $conf);
    if(($conf['admin_pwd_weak'] ?? null) !== $weak){
      saveSetting('admin_pwd_weak', $weak);
      $CACHE->clear();
    }
    if($login_limit['count']>0) $CACHE->save($login_limit_key, '', 1);
    $DB->insert('log', ['uid'=>0, 'type'=>'登录后台', 'date'=>'NOW()', 'ip'=>$clientip]);
		$session=md5($username.$conf['admin_pwd'].$password_hash);
		$expiretime=time() + 2592000;
		$token=authcode("{$username}\t{$session}\t{$expiretime}", 'ENCODE', SYS_KEY);
		$adminCookiePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/admin/login.php'))), '/').'/';
		setcookie("admin_token", $token, ['expires'=>$expiretime,'path'=>$adminCookiePath,'secure'=>is_https(),'httponly'=>true,'samesite'=>(\lib\AdminSso::enabled($conf) && is_https())?'None':'Lax']);
    unset($_SESSION['vc_code']);
    exit(json_encode(['code'=>0]));
  }else{
    //$DB->insert('log', ['uid'=>0, 'type'=>'登录失败', 'date'=>'NOW()', 'ip'=>$clientip]);
    $login_limit['count']++;
    $login_limit['time']=time();
    $CACHE->save($login_limit_key, json_encode($login_limit), 86400);
    $retry_times = $login_limit_count-$login_limit['count'];
    unset($_SESSION['vc_code']);
    if($retry_times <= 0){
      exit(json_encode(['code'=>-1,'msg'=>'多次登录失败，当前IP暂时禁止登录，请24小时后再试','vcode'=>1]));
    }else{
      exit(json_encode(['code'=>-1,'msg'=>'用户名或密码错误，你还可以尝试'.$retry_times.'次','vcode'=>1]));
    }
  }
}elseif(isset($_GET['logout'])){
	if(!checkRefererHost())exit();
	try{ \lib\AdminSso::revokeIssuer($DB, (string)($_COOKIE['admin_token'] ?? '')); }catch(\Throwable $e){ error_log('Administrator merchant sessions could not be revoked during logout'); }
	$adminCookiePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/admin/login.php'))), '/').'/';
	setcookie("admin_token", "", ['expires'=>time()-2592000,'path'=>$adminCookiePath,'secure'=>is_https(),'httponly'=>true,'samesite'=>(\lib\AdminSso::enabled($conf) && is_https())?'None':'Lax']);
	exit("<script language='javascript'>window.location.href='./login.php';</script>");
}elseif($islogin==1){
	exit("<script language='javascript'>alert('您已登录！');window.location.href='./';</script>");
}
$title='管理员登录';
include './head.php';
?>
<main class="lp-auth">
  <div class="lp-auth-card">
    <a class="lp-auth-brand" href="./"><img src="/assets/img/lp-brand/lpao-logo.webp" alt="乐跑管理后台" width="150" height="67"></a>
    <div class="panel">
      <div class="panel-heading"><h1 class="panel-title">管理员登录</h1></div>
      <div class="panel-body">
        <form role="form" onsubmit="return submitlogin()">
          <div class="form-group">
            <label class="control-label" for="admin-login-user">管理员用户名</label>
            <div class="input-group">
              <span class="input-group-addon"><i class="fa fa-user"></i></span>
              <input id="admin-login-user" type="text" name="user" value="" class="form-control input-lg" placeholder="请输入管理员用户名" autocomplete="username" required="required"/>
            </div>
          </div>
          <div class="form-group">
            <label class="control-label" for="admin-login-password">管理员密码</label>
            <div class="input-group">
              <span class="input-group-addon"><i class="fa fa-lock"></i></span>
              <input id="admin-login-password" type="password" name="pass" class="form-control input-lg" placeholder="请输入管理员密码" autocomplete="current-password" required="required"/>
            </div>
          </div>
<?php if($verifycode==1){?>
          <div class="form-group">
            <div class="input-group">
              <span class="input-group-addon"><i class="fa fa-adjust"></i></span>
              <input type="text" class="form-control input-lg" name="code" placeholder="输入验证码" autocomplete="off" required>
              <span class="input-group-addon input-group-img"><img id="verifycode" src="./code.php?r=<?php echo time();?>" height="44" onclick="this.src='./code.php?r='+Math.random();" title="点击更换验证码" alt="验证码"></span>
            </div>
          </div>
<?php }?>
          <button type="submit" class="btn btn-primary btn-block btn-lg">立即登录</button>
        </form>
      </div>
    </div>
  </div>
</main>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.min.js"></script>
<script>
function adminLoginValue(name){
    var input = document.querySelector("input[name='" + name + "']");
    return input ? input.value : '';
}
function adminLoginNotice(message, type){
    if(window.layer){
        if(type === 'msg' && layer.msg){
            layer.msg(message);
            return;
        }
        if(layer.alert){
            layer.alert(message, type === 'error' ? {icon: 2} : undefined);
            return;
        }
    }
    alert(message);
}
function submitlogin(){
    var user = adminLoginValue('user');
    var pass = adminLoginValue('pass');
    var code = adminLoginValue('code');
    if(user=='' || pass==''){
        adminLoginNotice('用户名或密码不能为空！', 'error');
        return false;
    }
    var loading = null;
    if(window.layer && layer.load){
        loading = layer.load(2);
    }
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '?act=login', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
    xhr.onreadystatechange = function(){
        if(xhr.readyState !== 4) return;
        if(window.layer && layer.close && loading !== null){
            layer.close(loading);
        }
        if(xhr.status < 200 || xhr.status >= 300){
            adminLoginNotice('服务器错误', 'error');
            return;
        }
        var data = null;
        try{
            data = JSON.parse(xhr.responseText);
        }catch(e){
            adminLoginNotice('服务器返回异常', 'error');
            return;
        }
        if(data.code == 0){
            adminLoginNotice('登录成功，正在跳转', 'msg');
            window.location.href = './';
        }else{
            var verifycode = document.getElementById('verifycode');
            if(data.vcode == 1 && verifycode){
                verifycode.src = './code.php?r=' + Math.random();
            }
            adminLoginNotice(data.msg || '登录失败', 'error');
        }
    };
    xhr.send('username=' + encodeURIComponent(user) + '&password=' + encodeURIComponent(pass) + '&code=' + encodeURIComponent(code));
    return false;
}
</script>
</body>
</html>

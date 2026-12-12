<?php
function curl_get($url, $follow = false)
{
	global $conf;
	$redirects = $follow ? 3 : 0;
	$current_url = $url;
	$content = false;
	for($i = 0; $i <= $redirects; $i++){
		$ch=curl_init($current_url);
		if($conf['proxy'] == 1){
			$proxy_server = $conf['proxy_server'];
			$proxy_port = intval($conf['proxy_port']);
			$proxy_userpwd = $conf['proxy_user'].':'.$conf['proxy_pwd'];
			if($conf['proxy_type'] == 'https'){
				$proxy_type = CURLPROXY_HTTPS;
			}elseif($conf['proxy_type'] == 'sock4'){
				$proxy_type = CURLPROXY_SOCKS4;
			}elseif($conf['proxy_type'] == 'sock5'){
				$proxy_type = CURLPROXY_SOCKS5;
			}else{
				$proxy_type = CURLPROXY_HTTP;
			}
			curl_setopt($ch, CURLOPT_PROXYAUTH, CURLAUTH_BASIC);
			curl_setopt($ch, CURLOPT_PROXY, $proxy_server);
			curl_setopt($ch, CURLOPT_PROXYPORT, $proxy_port);
			curl_setopt($ch, CURLOPT_PROXYUSERPWD, $proxy_userpwd);
			curl_setopt($ch, CURLOPT_PROXYTYPE, $proxy_type);
		}
		$httpheader = [];
		$httpheader[] = "Accept: */*";
		$httpheader[] = "Accept-Language: zh-CN,zh;q=0.8";
		$httpheader[] = "Connection: close";
		curl_setopt($ch, CURLOPT_HTTPHEADER, $httpheader);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HEADER, $follow);
		curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/78.0.3904.108 Safari/537.36');
		curl_setopt($ch, CURLOPT_TIMEOUT, 5);
		$content=curl_exec($ch);
		if(!$follow || $content === false){
			curl_close($ch);
			return $content;
		}
		$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
		$header = substr($content, 0, $header_size);
		$body = substr($content, $header_size);
		curl_close($ch);
		if($http_code >= 300 && $http_code < 400 && preg_match('/^Location:\s*(.+)$/mi', $header, $match)){
			$current_url = get_redirect_url($current_url, trim($match[1]));
			continue;
		}
		return $body;
	}
	logMerchantNotifyHttpFailure('redirect_limit', $current_url, 0, 0, 'merchant notify redirect limit exceeded');
	return false;
}

function get_redirect_url($base_url, $location)
{
	if(parse_url($location, PHP_URL_SCHEME)){
		return $location;
	}
	$base = parse_url($base_url);
	$scheme = isset($base['scheme']) ? $base['scheme'] : 'http';
	$host = isset($base['host']) ? $base['host'] : '';
	$port = isset($base['port']) ? ':'.$base['port'] : '';
	if(substr($location, 0, 1) == '/'){
		return $scheme.'://'.$host.$port.$location;
	}
	$path = isset($base['path']) ? dirname($base['path']) : '';
	return $scheme.'://'.$host.$port.rtrim($path, '/').'/'.$location;
}
function get_curl($url, $post=0, $referer=0, $cookie=0, $header=0, $ua=0, $nobaody=0, $addheader=0, $location=0)
{
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
	$httpheader[] = "Accept: */*";
	$httpheader[] = "Accept-Encoding: gzip,deflate,sdch";
	$httpheader[] = "Accept-Language: zh-CN,zh;q=0.8";
	$httpheader[] = "Connection: close";
	if($addheader){
		$httpheader = array_merge($httpheader, $addheader);
	}
	curl_setopt($ch, CURLOPT_HTTPHEADER, $httpheader);
	if ($post) {
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
	}
	if ($header) {
		curl_setopt($ch, CURLOPT_HEADER, true);
	}
	if ($cookie) {
		curl_setopt($ch, CURLOPT_COOKIE, $cookie);
	}
	if($referer){
		curl_setopt($ch, CURLOPT_REFERER, $referer);
	}
	if ($ua) {
		curl_setopt($ch, CURLOPT_USERAGENT, $ua);
	}
	else {
		curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Linux; U; Android 4.0.4; es-mx; HTC_One_X Build/IMM76D) AppleWebKit/534.30 (KHTML, like Gecko) Version/4.0");
	}
	if ($nobaody) {
		curl_setopt($ch, CURLOPT_NOBODY, 1);
	}
	if ($location) {
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
	}
	curl_setopt($ch, CURLOPT_ENCODING, "gzip");
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	$ret = curl_exec($ch);
	curl_close($ch);
	return $ret;
}
function real_ip($type=0){
$ip = $_SERVER['REMOTE_ADDR'];
if($type<=0 && isset($_SERVER['HTTP_X_FORWARDED_FOR']) && preg_match_all('#\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}#s', $_SERVER['HTTP_X_FORWARDED_FOR'], $matches)) {
	foreach ($matches[0] AS $xip) {
		if (filter_var($xip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
			$ip = $xip;
			break;
		}
	}
} elseif ($type<=0 && isset($_SERVER['HTTP_CLIENT_IP']) && filter_var($_SERVER['HTTP_CLIENT_IP'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
	$ip = $_SERVER['HTTP_CLIENT_IP'];
} elseif ($type<=1 && isset($_SERVER['HTTP_CF_CONNECTING_IP']) && filter_var($_SERVER['HTTP_CF_CONNECTING_IP'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
	$ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
} elseif ($type<=1 && isset($_SERVER['HTTP_X_REAL_IP']) && filter_var($_SERVER['HTTP_X_REAL_IP'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
	$ip = $_SERVER['HTTP_X_REAL_IP'];
}
return $ip;
}
function get_ip_city($ip)
{
    $url = 'https://www.bt.cn/api/panel/get_ip_info?ip=' . $ip;
    $response = get_curl($url);
    $result = json_decode($response, true);
	if(isset($result[$ip])){
		$data = $result[$ip];
		if($data['country'] == '中国'){
			return $data['province'].$data['city'];
		}else{
			return $data['country'].$data['province'].$data['city'];
		}
	}
	return false;
}
function send_mail($to, $sub, $msg) {
	global $conf;
	if($conf['mail_cloud']==1){
		$mail = new \lib\mail\Sendcloud($conf['mail_apiuser'], $conf['mail_apikey']);
		return $mail->send($to, $sub, $msg, $conf['mail_name2'], $conf['sitename']);
	}elseif($conf['mail_cloud']==2){
		$mail = new \lib\mail\Aliyun($conf['mail_apiuser'], $conf['mail_apikey']);
		return $mail->send($to, $sub, $msg, $conf['mail_name2'], $conf['sitename']);
	}else{
		if(!$conf['mail_name'] || !$conf['mail_port'] || !$conf['mail_smtp'] || !$conf['mail_pwd'])return false;
		$port = intval($conf['mail_port']);
		$mail = new \lib\mail\PHPMailer\PHPMailer(true);
		try{
			$mail->SMTPDebug = 0;
			$mail->CharSet = 'UTF-8';
			$mail->Timeout = 5;
			$mail->isSMTP();
			$mail->Host = $conf['mail_smtp'];
			$mail->SMTPAuth = true;
			$mail->Username = $conf['mail_name'];
			$mail->Password = $conf['mail_pwd'];
			if($port == 587) $mail->SMTPSecure = 'tls';
			else if($port >= 465) $mail->SMTPSecure = 'ssl';
			else $mail->SMTPAutoTLS = false;
			$mail->Port = intval($conf['mail_port']);
			$mail->setFrom($conf['mail_name'], $conf['sitename']);
			$mail->addAddress($to);
			$mail->addReplyTo($conf['mail_name'], $conf['sitename']);
			$mail->isHTML(true);
			$mail->Subject = $sub;
			$mail->Body = $msg;
			$mail->send();
			return true;
		} catch (Exception $e) {
			return $mail->ErrorInfo;
		}
	}
}
function send_sms($phone, $code, $scope='reg'){
	global $conf;
	if($scope == 'reg'){
		$moban = $conf['sms_tpl_reg'];
	}elseif($scope == 'login'){
		$moban = $conf['sms_tpl_login'];
	}elseif($scope == 'find'){
		$moban = $conf['sms_tpl_find'];
	}elseif($scope == 'edit'){
		$moban = $conf['sms_tpl_edit'];
	}
	if($conf['sms_api']==1){
		$sms = new \lib\sms\Qcloud($conf['sms_appid'], $conf['sms_appkey']);
		$arr = $sms->send($phone, $moban, [$code], $conf['sms_sign']);
		if(isset($arr['result']) && $arr['result']==0){
			return true;
		}else{
			return $arr['errmsg'];
		}
	}elseif($conf['sms_api']==2){
		$sms = new \lib\sms\Aliyun($conf['sms_appid'], $conf['sms_appkey']);
		$arr = $sms->send($phone, $code, $moban, $conf['sms_sign'], $conf['sitename']);
		if(isset($arr['Code']) && $arr['Code']=='OK'){
			return true;
		}else{
			return $arr['Message'];
		}
	}elseif($conf['sms_api']==3){
		$app=$conf['sitename'];
		$url = 'https://api.topthink.com/sms/send';
		$param = ['appCode'=>$conf['sms_appkey'], 'signId'=>$conf['sms_sign'], 'templateId'=>$moban, 'phone'=>$phone, 'params'=>json_encode(['code'=>$code])];
		$data=get_curl($url, http_build_query($param));
		$arr=json_decode($data,true);
		if(isset($arr['code']) && $arr['code']==0){
			return true;
		}else{
			return $arr['message'];
		}
	}elseif($conf['sms_api']==4){
		$sms = new \lib\sms\SmsBao($conf['sms_appid'], $conf['sms_appkey']);
		return $sms->send($phone, $code, $moban, $conf['sms_sign']);
	}else{
		$app=$conf['sitename'];
		$url = 'http://sms.php.gs/sms/send/yzm';
		$param = ['appkey'=>$conf['sms_appkey'], 'phone'=>$phone, 'moban'=>$moban, 'code'=>$code, 'app'=>$app];
		$data=get_curl($url, http_build_query($param));
		$arr=json_decode($data,true);
		if($arr['status']=='200'){
			return true;
		}else{
			return $arr['error_msg_zh'];
		}
	}
}
function daddslashes($string) {
	if(is_array($string)) {
		foreach($string as $key => $val) {
			$string[$key] = daddslashes($val);
		}
	} else {
		$string = addslashes($string);
	}
	return $string;
}

/**
 * 管理员密码：数据库里存 password_hash 的结果；兼容旧版明文，登录成功后自动升级为哈希。
 */
function adminPasswordIsHashed($stored){
	return !empty(password_get_info((string)$stored)['algo']);
}
function adminPasswordVerify($password, $stored){
	$password = (string)$password;
	$stored = (string)$stored;
	if($stored === '' || $password === '') return false;
	if(adminPasswordIsHashed($stored)) return password_verify($password, $stored);
	return hash_equals($stored, $password);
}
/**
 * 弱密码检查只能在拿到明文时做（登录、改密码），结果存成 admin_pwd_weak：
 * 'default' 默认密码，'weak' 过于简单，'' 正常。
 */
function adminPasswordWeakness($password, $conf){
	$password = (string)$password;
	if($password === '123456') return 'default';
	if(strlen($password) < 6 || is_numeric($password) && strlen($password) <= 10
		|| $password === (string)($conf['kfqq'] ?? '') || $password === (string)($conf['admin_user'] ?? '')) return 'weak';
	return '';
}

/**
 * 列表"按字段搜索"的 SQL 条件：字段只认白名单（页面下拉框里的选项），值走参数绑定。
 * 字段不在白名单时返回恒假条件，请求参数不会被拼进 SQL。
 */
function listSearchCondition($column, $value, array $allowed, array &$params, $prefix = '', $like = false){
	if(!is_string($column) || !in_array($column, $allowed, true)) return ' AND 1=0';
	$value = is_scalar($value) ? (string)$value : '';
	$params[':search_value'] = $like ? '%'.$value.'%' : $value;
	return ' AND '.$prefix.'`'.$column.'`'.($like ? ' LIKE ' : '=').':search_value';
}

function strexists($string, $find) {
	return !(strpos($string, $find) === FALSE);
}

function dstrpos($string, $arr) {
	if(empty($string)) return false;
	foreach((array)$arr as $v) {
		if(strpos($string, $v) !== false) {
			return true;
		}
	}
	return false;
}

function checkmobile() {
	$useragent = strtolower($_SERVER['HTTP_USER_AGENT']);
	$ualist = array('android', 'midp', 'nokia', 'mobile', 'iphone', 'ipod', 'blackberry', 'windows phone');
	if((dstrpos($useragent, $ualist) || strexists($_SERVER['HTTP_ACCEPT'], "VND.WAP") || strexists($_SERVER['HTTP_VIA'],"wap")))
		return true;
	else
		return false;
}
function checkwechat(){
	if(strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger/') !== false && strpos($_SERVER['HTTP_USER_AGENT'], 'WindowsWechat') === false)
		return true;
	else
		return false;
}
function checkalipay(){
	if(strpos($_SERVER['HTTP_USER_AGENT'], 'AlipayClient/') !== false)
		return true;
	else
		return false;
}
function checkmobbileqq(){
	if(strpos($_SERVER['HTTP_USER_AGENT'], 'QQ/') !== false)
		return true;
	else
		return false;
}
function authcode($string, $operation = 'DECODE', $key = '', $expiry = 0) {
	$ckey_length = 4;
	$key = md5($key);
	$keya = md5(substr($key, 0, 16));
	$keyb = md5(substr($key, 16, 16));
	$keyc = $ckey_length ? ($operation == 'DECODE' ? substr($string, 0, $ckey_length): substr(md5(microtime()), -$ckey_length)) : '';
	$cryptkey = $keya.md5($keya.$keyc);
	$key_length = strlen($cryptkey);
	$string = $operation == 'DECODE' ? base64_decode(substr($string, $ckey_length)) : sprintf('%010d', $expiry ? $expiry + time() : 0).substr(md5($string.$keyb), 0, 16).$string;
	$string_length = strlen($string);
	$result = '';
	$box = range(0, 255);
	$rndkey = array();
	for($i = 0; $i <= 255; $i++) {
		$rndkey[$i] = ord($cryptkey[$i % $key_length]);
	}
	for($j = $i = 0; $i < 256; $i++) {
		$j = ($j + $box[$i] + $rndkey[$i]) % 256;
		$tmp = $box[$i];
		$box[$i] = $box[$j];
		$box[$j] = $tmp;
	}
	for($a = $j = $i = 0; $i < $string_length; $i++) {
		$a = ($a + 1) % 256;
		$j = ($j + $box[$a]) % 256;
		$tmp = $box[$a];
		$box[$a] = $box[$j];
		$box[$j] = $tmp;
		$result .= chr(ord($string[$i]) ^ ($box[($box[$a] + $box[$j]) % 256]));
	}
	if($operation == 'DECODE') {
		if(((int)substr($result, 0, 10) == 0 || (int)substr($result, 0, 10) - time() > 0) && substr($result, 10, 16) == substr(md5(substr($result, 26).$keyb), 0, 16)) {
			return substr($result, 26);
		} else {
			return '';
		}
	} else {
		return $keyc.str_replace('=', '', base64_encode($result));
	}
}

// 随机字符串（商户密钥、CSRF 令牌、签名随机数等），使用密码学安全的 random_int
function random($length, $numeric = 0) {
	$chars = $numeric ? '0123456789' : 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
	$max = strlen($chars) - 1;
	$hash = '';
	for($i = 0; $i < $length; $i++) {
		$hash .= $chars[random_int(0, $max)];
	}
	return $hash;
}
function showmsg($content = '未知的异常',$type = 4,$back = false)
{
switch($type)
{
case 1:
	$panel="success";
break;
case 2:
	$panel="info";
break;
case 3:
	$panel="warning";
break;
case 4:
	$panel="danger";
break;
}

echo '<div class="panel panel-'.$panel.'">
      <div class="panel-heading">
        <h3 class="panel-title">提示信息</h3>
        </div>
        <div class="panel-body">';
echo $content;

if ($back) {
	echo '<hr/><a href="'.$back.'"><< 返回上一页</a>';
}
else
    echo '<hr/><a href="javascript:history.back(-1)"><< 返回上一页</a>';

echo '</div>
    </div>';
	exit;
}
function sysmsg($msg = '未知的异常',$title = '站点提示信息') {
    ?>  
    <!DOCTYPE html>
    <html xmlns="http://www.w3.org/1999/xhtml" lang="zh-CN">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $title?></title>
        <style type="text/css">
html{background:#eee}body{background:#fff;color:#333;font-family:"微软雅黑","Microsoft YaHei",sans-serif;margin:2em auto;padding:1em 2em;max-width:700px;-webkit-box-shadow:10px 10px 10px rgba(0,0,0,.13);box-shadow:10px 10px 10px rgba(0,0,0,.13);opacity:.8}h1{border-bottom:1px solid #dadada;clear:both;color:#666;font:24px "微软雅黑","Microsoft YaHei",sans-serif;margin:30px 0 0 0;padding:0;padding-bottom:7px}#error-page{margin-top:50px}h3{text-align:center}#error-page p{font-size:9px;line-height:1.5;margin:25px 0 20px}#error-page code{font-family:Consolas,Monaco,monospace}ul li{margin-bottom:10px;font-size:9px}a{color:#21759B;text-decoration:none;margin-top:-10px}a:hover{color:#D54E21}.button{background:#f7f7f7;border:1px solid #ccc;color:#555;display:inline-block;text-decoration:none;font-size:9px;line-height:26px;height:28px;margin:0;padding:0 10px 1px;cursor:pointer;-webkit-border-radius:3px;-webkit-appearance:none;border-radius:3px;white-space:nowrap;-webkit-box-sizing:border-box;-moz-box-sizing:border-box;box-sizing:border-box;-webkit-box-shadow:inset 0 1px 0 #fff,0 1px 0 rgba(0,0,0,.08);box-shadow:inset 0 1px 0 #fff,0 1px 0 rgba(0,0,0,.08);vertical-align:top}.button.button-large{height:29px;line-height:28px;padding:0 12px}.button:focus,.button:hover{background:#fafafa;border-color:#999;color:#222}.button:focus{-webkit-box-shadow:1px 1px 1px rgba(0,0,0,.2);box-shadow:1px 1px 1px rgba(0,0,0,.2)}.button:active{background:#eee;border-color:#999;color:#333;-webkit-box-shadow:inset 0 2px 5px -3px rgba(0,0,0,.5);box-shadow:inset 0 2px 5px -3px rgba(0,0,0,.5)}table{table-layout:auto;border:1px solid #333;empty-cells:show;border-collapse:collapse}th{padding:4px;border:1px solid #333;overflow:hidden;color:#333;background:#eee}td{padding:4px;border:1px solid #333;overflow:hidden;color:#333}
        </style>
    </head>
    <body id="error-page">
        <?php echo '<h3>'.$title.'</h3>';
        echo $msg; ?>
    </body>
    </html>
    <?php
    exit;
}
function returnTemplate($return_url) {
	$url = base64_encode($return_url);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>支付成功跳转页面</title>
        <style type="text/css">
body{margin:0;padding:0}
p{position:absolute;left:50%;top:50%;height:35px;margin:-35px 0 0 -160px;padding:20px;font:bold 16px/30px "宋体",Arial;background:#f9fafc url(/assets/img/loading.gif) no-repeat 20px 20px;text-indent:40px;border:1px solid #c5d0dc}
#waiting{font-family:Arial}
        </style>
    </head>
    <body id="return-page">
        <p>支付成功，正在跳转请稍候...</p>
    </body>
	<script>window.location.href=window.atob("<?php echo $url?>");</script>
    </html>
    <?php
    exit;
}
function submitTemplate($html_text){
	?><!DOCTYPE html>
<html>
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>正在为您跳转到支付页面，请稍候...</title>
	<style type="text/css">
body{margin:0;padding:0}
#waiting{position:absolute;left:50%;top:50%;height:35px;margin:-35px 0 0 -160px;padding:20px;font:16px/30px "Helvetica Neue",Helvetica,Arial,sans-serif;background:#f9fafc url(/assets/img/loading.gif) no-repeat 20px 20px;text-indent:40px;border:1px solid #c5d0dc}
	</style>
</head>
<body>
<p id="waiting">正在为您跳转到支付页面，请稍候...</p>
<?php echo $html_text?>
</body>
</html>
	<?php
	exit;
}
function getSid() {
    return md5(uniqid(mt_rand(), true) . microtime());
}
function getMd5Pwd($pwd, $salt=null) {
    return md5(md5($pwd) . md5('1277180438'.$salt));
}

/**
 * 取中间文本
 * @param string $str
 * @param string $leftStr
 * @param string $rightStr
 */
function getSubstr($str, $leftStr, $rightStr)
{
	$left = strpos($str, $leftStr);
	$start = $left+strlen($leftStr);
	$right = strpos($str, $rightStr, $start);
	if($left < 0) return '';
	if($right>0){
		return substr($str, $start, $right-$start);
	}else{
		return substr($str, $start);
	}
}
function isNullOrEmpty($str){
	return $str === null || $str === '';
}

function getSetting($k, $force = false){
	global $DB,$CACHE;
	if($force) return $DB->getColumn("SELECT v FROM pre_config WHERE k=:k LIMIT 1", [':k'=>$k]);
	$cache = $CACHE->get($k);
	return $cache[$k];
}
function saveSetting($k, $v){
	global $DB;
	return $DB->exec("REPLACE INTO pre_config SET v=:v,k=:k", [':v'=>$v, ':k'=>$k]);
}
function checkGroupSettings($str){
	foreach(explode(',',$str) as $row){
		if(!strpos($row,':'))return false;
	}
	return true;
}
function isEmpty($value)
{
	return $value === null || trim($value) === '';
}

function creat_callback($data){
	global $DB,$conf;
	$type=$DB->getColumn("SELECT name FROM pre_type WHERE id='{$data['type']}' LIMIT 1");
	if($data['version'] == 1){
		$array=array('pid'=>$data['uid'],'trade_no'=>$data['trade_no'],'out_trade_no'=>$data['out_trade_no'],'type'=>$type,'name'=>$data['name'],'money'=>(float)$data['money'],'trade_status'=>'TRADE_SUCCESS');
		if(!empty($data['api_trade_no']))$array['api_trade_no']=$data['api_trade_no'];
		if(!empty($data['buyer']))$array['buyer']=$data['buyer'];
		if(!empty($data['param']))$array['param']=$data['param'];
		if($conf['notifyordername']==1)$array['name']='product';
		$array['timestamp'] = time().'';
		$array['sign_type'] = 'RSA';
		$array['sign'] = \lib\Payment::makeSign($array, '');
	}else{
		$key=$DB->getColumn("SELECT `key` FROM pre_user WHERE uid='{$data['uid']}' LIMIT 1");
		$array=array('pid'=>$data['uid'],'trade_no'=>$data['trade_no'],'out_trade_no'=>$data['out_trade_no'],'type'=>$type,'name'=>$data['name'],'money'=>(float)$data['money'],'trade_status'=>'TRADE_SUCCESS');
		if(!empty($data['param']))$array['param']=$data['param'];
		if($conf['notifyordername']==1)$array['name']='product';
		$array['sign'] = \lib\Payment::makeSign($array, $key);
		$array['sign_type'] = 'MD5';
	}
	$query_str = http_build_query($array);
	if(strpos($data['notify_url'],'?'))
		$url['notify']=$data['notify_url'].'&'.$query_str;
	else
		$url['notify']=$data['notify_url'].'?'.$query_str;
	if(strpos($data['return_url'],'?'))
		$url['return']=$data['return_url'].'&'.$query_str;
	else
		$url['return']=$data['return_url'].'?'.$query_str;
	if($data['tid']>0){
		$url['return']=$data['return_url'];
	}
	return $url;
}

function getdomain($url){
	$arr=parse_url($url);
	$host = $arr['host'];
	if(isset($arr['port']) && $arr['port']!=80 && $arr['port']!=443)$host .= ':'.$arr['port'];
	return $host;
}
function get_host($url){
	$arr=parse_url($url);
	return $arr['host'];
}

function get_main_host($url){
	$arr=parse_url($url);
	$host = $arr['host'];
	if(filter_var($host, FILTER_VALIDATE_IP))return $host;
	if(substr_count($host, '.')>1){
		$host = substr($host, strpos($host, '.')+1);
	}
	return $host;
}

function do_notify($url, $uid = null){
	$return = merchant_notify_request($url, $uid);
	if(merchantNotifyResponseSucceeded($return)){
		return true;
	}else{
		return false;
	}
}

function merchant_notify_request($url, $uid = null){
	$proxy = getMerchantNotifyProxyConfig();
	$force_direct = $uid !== null && in_array(intval($uid), $proxy['direct_uids'], true);
	if(!$proxy['enabled'] && !$force_direct){
		return curl_get($url, true);
	}
	$use_proxy = $proxy['enabled'] && !$force_direct;

	$redirects = 3;
	$current_url = $url;
	$content = false;
	for($i = 0; $i <= $redirects; $i++){
		$parts = parse_url($current_url);
		if(
			!is_array($parts) ||
			empty($parts['scheme']) ||
			empty($parts['host']) ||
			!in_array(strtolower($parts['scheme']), ['http', 'https'], true) ||
			isset($parts['user']) ||
			isset($parts['pass']) ||
			strpos($current_url, "\r") !== false ||
			strpos($current_url, "\n") !== false
		){
			logMerchantNotifyHttpFailure('invalid_url', $current_url, 0, 0, 'invalid merchant notify URL', $use_proxy);
			return false;
		}

		$ch = curl_init($current_url);
		$httpheader = [
			'Accept: */*',
			'Accept-Language: zh-CN,zh;q=0.8',
			'Connection: close',
		];
		curl_setopt($ch, CURLOPT_HTTPHEADER, $httpheader);
		if($use_proxy){
			curl_setopt($ch, CURLOPT_PROXYAUTH, CURLAUTH_BASIC);
			curl_setopt($ch, CURLOPT_PROXY, $proxy['server']);
			curl_setopt($ch, CURLOPT_PROXYPORT, $proxy['port']);
			curl_setopt($ch, CURLOPT_PROXYTYPE, defined('CURLPROXY_SOCKS5_HOSTNAME') ? CURLPROXY_SOCKS5_HOSTNAME : CURLPROXY_SOCKS5);
			if($proxy['user'] !== '' || $proxy['password'] !== ''){
				curl_setopt($ch, CURLOPT_PROXYUSERPWD, $proxy['user'].':'.$proxy['password']);
			}
		}else{
			curl_setopt($ch, CURLOPT_PROXY, '');
			curl_setopt($ch, CURLOPT_NOPROXY, '*');
		}
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $proxy['tls_verify']);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $proxy['tls_verify'] ? 2 : 0);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HEADER, true);
		curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/78.0.3904.108 Safari/537.36');
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $proxy['connect_timeout']);
		curl_setopt($ch, CURLOPT_TIMEOUT, $proxy['timeout']);
		$content = curl_exec($ch);
		$curl_errno = curl_errno($ch);
		$curl_error = curl_error($ch);
		$http_code = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
		$header_size = intval(curl_getinfo($ch, CURLINFO_HEADER_SIZE));
		if($content === false){
			logMerchantNotifyHttpFailure('request_failed', $current_url, $http_code, $curl_errno, $curl_error, $use_proxy);
			curl_close($ch);
			return false;
		}

		$header = substr($content, 0, $header_size);
		$body = substr($content, $header_size);
		curl_close($ch);
		if($http_code >= 300 && $http_code < 400 && preg_match('/^Location:\s*(.+)$/mi', $header, $match)){
			$current_url = get_redirect_url($current_url, trim($match[1]));
			continue;
		}
		return $body;
	}
	return $content;
}

function getMerchantNotifyProxyConfig(){
	static $config = null;
	if($config !== null){
		return $config;
	}

	$config = [
		'enabled' => false,
		'server' => '',
		'port' => 0,
		'user' => '',
		'password' => '',
		'connect_timeout' => 5,
		'timeout' => 10,
		'tls_verify' => true,
		'direct_uids' => [],
	];
	$path = getenv('EPAY_MERCHANT_NOTIFY_PROXY_FILE');
	if(empty($path)){
		$path = '/etc/epay/merchant-notify-proxy.ini';
	}
	if(!is_readable($path)){
		return $config;
	}

	$raw = @parse_ini_file($path, false, INI_SCANNER_RAW);
	if(!is_array($raw)){
		return $config;
	}
	$enabled = isset($raw['enabled']) && in_array(strtolower(trim((string)$raw['enabled'])), ['1', 'true', 'yes', 'on'], true);
	if(!$enabled){
		return $config;
	}

	$server = isset($raw['server']) ? trim((string)$raw['server']) : '';
	$port = isset($raw['port']) ? intval($raw['port']) : 0;
	if($server === '' || $port < 1 || $port > 65535 || preg_match('/[\r\n\/]/', $server)){
		error_log('[merchant-notify-http] invalid proxy configuration');
		return $config;
	}

	$config['enabled'] = true;
	$config['server'] = $server;
	$config['port'] = $port;
	$config['user'] = isset($raw['user']) ? (string)$raw['user'] : '';
	$config['password'] = isset($raw['password']) ? (string)$raw['password'] : '';
	if(isset($raw['connect_timeout'])){
		$config['connect_timeout'] = max(1, min(30, intval($raw['connect_timeout'])));
	}
	if(isset($raw['timeout'])){
		$config['timeout'] = max($config['connect_timeout'], min(60, intval($raw['timeout'])));
	}
	if(isset($raw['tls_verify'])){
		$config['tls_verify'] = in_array(strtolower(trim((string)$raw['tls_verify'])), ['1', 'true', 'yes', 'on'], true);
	}
	if(isset($raw['direct_uids'])){
		$direct_uids = preg_split('/[\s,]+/', trim((string)$raw['direct_uids']), -1, PREG_SPLIT_NO_EMPTY);
		foreach($direct_uids as $direct_uid){
			if(ctype_digit($direct_uid) && intval($direct_uid) > 0){
				$config['direct_uids'][] = intval($direct_uid);
			}
		}
		$config['direct_uids'] = array_values(array_unique($config['direct_uids']));
	}
	return $config;
}

function logMerchantNotifyHttpFailure($event, $url, $http_code, $curl_errno, $reason, $proxy = true){
	$host = parse_url($url, PHP_URL_HOST);
	$data = [
		'event' => preg_replace('/[^a-z0-9_.-]/i', '', (string)$event),
		'host' => $host ? $host : '',
		'http_code' => intval($http_code),
		'curl_errno' => intval($curl_errno),
		'reason' => str_replace(["\r", "\n"], ' ', substr((string)$reason, 0, 300)),
		'proxy' => (bool)$proxy,
	];
	error_log('[merchant-notify-http] '.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function merchantNotifyResponseSucceeded($response){
	return is_string($response) && (strpos($response,'success')!==false || strpos($response,'SUCCESS')!==false || strpos($response,'Success')!==false);
}

function paymentAmountToCents($value){
	$value = trim((string)$value);
	if(!preg_match('/^\d+(?:\.(\d{1,2}))?$/D', $value, $matches)){
		return false;
	}
	$parts = explode('.', $value, 2);
	if(strlen($parts[0]) > 12){
		return false;
	}
	$fraction = isset($parts[1]) ? str_pad($parts[1], 2, '0') : '00';
	return (int)$parts[0] * 100 + (int)$fraction;
}

function getMerchantNotifyRetryTime($endtime, $attempt, $now = null){
	$delays = [1=>1, 2=>3, 3=>20, 4=>60, 5=>120];
	$attempt = intval($attempt);
	if(!isset($delays[$attempt])){
		return false;
	}
	$now = $now === null ? time() : intval($now);
	$base = !empty($endtime) ? strtotime($endtime) : false;
	if($base === false){
		$base = $now;
	}
	$target = $base + $delays[$attempt] * 60;
	if($target < $now + 60){
		$target = $now + 60;
	}
	return date('Y-m-d H:i:s', $target);
}

function invalidateListReadCache($kind, $uid = null){
	try {
		\lib\ListCacheInvalidator::changed($kind, $uid === null ? null : (int)$uid);
	} catch (\Throwable $e) {
		// Standalone tools may not load the autoloader; cache failure never affects business writes.
	}
}

function scheduleMerchantNotifyRetry($order, $attempt){
	global $DB;
	if(!is_array($order) || empty($order['trade_no'])){
		return false;
	}
	$notifytime = getMerchantNotifyRetryTime(isset($order['endtime']) ? $order['endtime'] : null, $attempt);
	if($notifytime === false){
		return false;
	}
	$result = $DB->update('order', ['notify'=>intval($attempt), 'notifytime'=>$notifytime], ['trade_no'=>$order['trade_no']]);
	if($result !== false) invalidateListReadCache('payment', $order['uid'] ?? null);
	return $result;
}

function generate_trade_no(){
	// P5 keeps the LP prefix for all newly created system orders.
	return 'LP'.date('YmdHis').rand(11111, 99999);
}

function logPaymentCallbackEvent($event, $trade_no = null, $channel_id = null, $reason = null, $context = []){
	$data = [
		'event' => preg_replace('/[^a-z0-9_.-]/i', '', (string)$event),
		'trade_no' => preg_replace('/[^A-Za-z0-9]/', '', (string)$trade_no),
		'channel' => intval($channel_id),
		'reason' => str_replace(["\r", "\n"], ' ', (string)$reason),
	];
	// Explicit allowlist: never serialize a callback payload or channel credentials.
	foreach(['app_id', 'app_id_matches', 'sign_type', 'charset', 'notify_type', 'trade_status', 'total_amount', 'seller_id', 'stage', 'previous_channel', 'actual_channel'] as $field){
		if(!array_key_exists($field, $context))continue;
		$value = $context[$field];
		if(is_bool($value) || $value === null)$data[$field] = $value;
		elseif(is_scalar($value))$data[$field] = substr(preg_replace('/[\x00-\x1f\x7f]/', '', (string)$value), 0, 128);
	}
	error_log('[payment-callback] '.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
}

function checkBlockUser($openid, $trade_no){
	global $DB, $conf;
	$DB->update('order', ['buyer'=>$openid], ['trade_no'=>$trade_no]);
	invalidateListReadCache('payment');
	$black = $DB->find('blacklist', '*', ['type'=>0, 'content'=>$openid], null, 1);
	if($black){
		return ['type'=>'error','msg'=>'系统异常无法完成付款'];
	}
	if($conf['pay_userlimit'] > 0){
		$usercount = $DB->getColumn("select count(*) from pre_order where `buyer`=:buyer and `date`='".date('Y-m-d')."' and status>0", [':buyer'=>$openid]);
		if($usercount >= $conf['pay_userlimit']){
			sysmsg('你今天已无法再发起支付，请明天再试');
		}
	}
	return false;
}

function processReturn($order, $api_trade_no=null, $buyer=null){
	\lib\Payment::processOrder(false, $order, $api_trade_no, $buyer);
}

function processNotify($order, $api_trade_no=null, $buyer=null){
	\lib\Payment::processOrder(true, $order, $api_trade_no, $buyer);
}

/**
 * Complete a paid registration exactly once. The ledger, payer balance record,
 * merchant row and password are committed together so a retry cannot create a
 * second account or repeat the registration income.
 */
function completePaidRegistration($srow){
	global $DB,$CACHE,$conf;
	$tradeNo = isset($srow['trade_no']) ? (string)$srow['trade_no'] : '';
	if(!preg_match('/^(?:LP)?[0-9]{19}$/D', $tradeNo)) throw new \RuntimeException('注册订单号无效');

	if(!$DB->beginTransaction()) throw new \RuntimeException('无法开始付费注册事务');
	try{
		$stmt = $DB->query('INSERT IGNORE INTO pre_registration_completion (trade_no,status,created_at) VALUES (:trade_no,0,NOW())', [':trade_no'=>$tradeNo]);
		if($stmt === false) throw new \RuntimeException('无法创建注册完成记录');
		if($stmt->rowCount() === 0){
			$existing = $DB->getRow('SELECT uid,status FROM pre_registration_completion WHERE trade_no=:trade_no FOR UPDATE', [':trade_no'=>$tradeNo]);
			if($existing && (int)$existing['status'] === 1 && (int)$existing['uid'] > 0){
				$DB->commit();
				return (int)$existing['uid'];
			}
			throw new \RuntimeException('付费注册正在处理，请稍后重试');
		}

		$raw = $CACHE->read('reg_'.$tradeNo);
		$info = is_string($raw) ? @unserialize($raw, ['allowed_classes'=>false]) : false;
		if(!is_array($info) || !isset($info['verifytype'],$info['email'],$info['phone'],$info['pwd'],$info['upid'])){
			throw new \RuntimeException('付费注册资料已失效，需要人工核对');
		}

		$email = trim((string)$info['email']);
		$phone = trim((string)$info['phone']);
		if($email !== ''){
			$email = \lib\EmailAddress::normalize($email);
			\lib\EmailAddress::assertStorageCapacity($DB, $email, ['user.email']);
			if($DB->getRow('SELECT uid FROM pre_user WHERE email=:email LIMIT 1', [':email'=>$email])) throw new \RuntimeException('付费注册邮箱已被使用，需要人工核对');
		}
		if($phone !== '' && $DB->getRow('SELECT uid FROM pre_user WHERE phone=:phone LIMIT 1', [':phone'=>$phone])) throw new \RuntimeException('付费注册手机号已被使用，需要人工核对');

		$addmoney = (float)$srow['getmoney'];
		if($addmoney > 0){
			$payerUid = (int)$srow['uid'];
			$oldmoney = $DB->getColumn('SELECT money FROM pre_user WHERE uid=:uid LIMIT 1 FOR UPDATE', [':uid'=>$payerUid]);
			if($oldmoney === false || $oldmoney === null) throw new \RuntimeException('注册收款商户不存在');
			$newmoney = round((float)$oldmoney + $addmoney, 2);
			$stmt = $DB->query('UPDATE pre_user SET money=:money WHERE uid=:uid', [':money'=>$newmoney, ':uid'=>$payerUid]);
			if($stmt === false || $stmt->rowCount() !== 1) throw new \RuntimeException('注册订单入账失败');
			if($DB->insert('record', ['uid'=>$payerUid, 'action'=>1, 'money'=>$addmoney, 'oldmoney'=>$oldmoney, 'newmoney'=>$newmoney, 'type'=>'订单收入', 'trade_no'=>$tradeNo, 'date'=>'NOW()']) === false){
				throw new \RuntimeException('注册订单资金记录写入失败');
			}
		}

		$key = random(32);
		$paystatus = $conf['user_review']==1?2:1;
		$uid = $DB->insert('user', ['upid'=>(int)$info['upid'], 'key'=>$key, 'money'=>'0.00', 'email'=>$email, 'phone'=>$phone, 'addtime'=>'NOW()', 'pay'=>$paystatus, 'settle'=>1, 'keylogin'=>0, 'apply'=>0, 'status'=>1]);
		if($uid === false) throw new \RuntimeException('付费注册商户创建失败');
		$uid = (int)$uid;
		$pwd = getMd5Pwd((string)$info['pwd'], $uid);
		$stmt = $DB->query('UPDATE pre_user SET pwd=:pwd WHERE uid=:uid', [':pwd'=>$pwd, ':uid'=>$uid]);
		if($stmt === false || $stmt->rowCount() !== 1) throw new \RuntimeException('付费注册密码写入失败');
		if($email !== '') \lib\EmailAddress::assertUserStored($DB, $uid, $email);

		if(isset($info['invitecodeid']) && (int)$info['invitecodeid'] > 0){
			if($DB->update('invitecode', ['status'=>1, 'uid'=>$uid, 'usetime'=>'NOW()'], ['id'=>(int)$info['invitecodeid']]) === false){
				throw new \RuntimeException('付费注册邀请码更新失败');
			}
		}

		$stmt = $DB->query('UPDATE pre_registration_completion SET uid=:uid,status=1,completed_at=NOW() WHERE trade_no=:trade_no AND status=0', [':uid'=>$uid, ':trade_no'=>$tradeNo]);
		if($stmt === false || $stmt->rowCount() !== 1) throw new \RuntimeException('付费注册完成状态写入失败');
		if(!$DB->commit()) throw new \RuntimeException('提交付费注册事务失败');
		invalidateListReadCache('ledger', $srow['uid']);
	}catch(\Throwable $e){
		try{ $DB->rollBack(); }catch(\Throwable $ignored){}
		throw $e;
	}

	$CACHE->delete('reg_'.$tradeNo);
	if($email !== ''){
		$sub = $conf['sitename'].' - 注册成功通知';
		$msg = '<h2>商户注册成功通知</h2>感谢您注册'.$conf['sitename'].'！<br/>您的登录账号：'.$email.'<br/>您的商户ID：'.$uid.'<br/>您的商户秘钥：'.$key.'<br/>'.$conf['sitename'].'官网：<a href="http://'.$_SERVER['HTTP_HOST'].'/" target="_blank">'.$_SERVER['HTTP_HOST'].'</a><br/>【<a href="http://'.$_SERVER['HTTP_HOST'].'/user/" target="_blank">商户管理后台</a>】';
		send_mail($email, $sub, $msg);
	}
	if($paystatus == 2) \lib\MsgNotice::send('regaudit', 0, ['uid'=>$uid, 'account'=>$email !== '' ? $email : $phone]);
	return $uid;
}

/**
 * 订单支付成功：把订单改成已支付并入账，两件事在同一个事务里完成。
 * 只有真正把订单从未支付改成已支付的那次调用会入账，并发回调、重复补单返回 false。
 * 入账任何一步失败都会回滚订单状态并抛出异常，支付平台重发回调时可以重新处理。
 * 商户通知、消息推送、注册开户等事务外的操作在提交之后执行。
 */
function markOrderPaid($order, array $data = [], $notify = true, $deferNotify = false){
	global $DB;
	if(!$DB->beginTransaction()) throw new \RuntimeException('无法开始订单入账事务');
	try{
		$stmt = $DB->query('UPDATE pre_order SET status=1 WHERE trade_no=:trade_no AND status IN (0,4)', [':trade_no'=>$order['trade_no']]);
		if($stmt === false) throw new \RuntimeException('订单状态更新失败');
		if($stmt->rowCount() !== 1){
			$DB->rollBack();
			return false;
		}
		if($data && $DB->update('order', $data, ['trade_no'=>$order['trade_no']]) === false) throw new \RuntimeException('订单信息更新失败');
		$uids = processOrderLedger($order);
		if(!$DB->commit()) throw new \RuntimeException('订单入账事务提交失败');
	}catch(\Throwable $e){
		try{ $DB->rollBack(); }catch(\Throwable $ignored){}
		error_log('order_paid_failed trade_no='.$order['trade_no'].' '.$e->getMessage());
		throw $e;
	}
	invalidateListReadCache('payment', $order['uid']);
	foreach(array_unique($uids) as $uid) invalidateListReadCache('ledger', $uid);
	processOrderAfterPaid($order, $notify, $deferNotify);
	return true;
}

/**
 * 订单入账：利润、商户余额、用户组、邀请返现、分账记录。
 * 只在 markOrderPaid 的事务里调用，任何一步失败都抛异常。返回余额有变动的商户ID。
 */
function processOrderLedger($srow){
	global $DB,$conf,$channel;
	$tid = (int)$srow['tid'];
	$addmoney = $srow['getmoney'];
	$reducemoney = round($srow['realmoney']-$srow['getmoney'], 2);
	if($reducemoney<0)$reducemoney=0;

	$profitmoney = $reducemoney;
	if(!empty($channel['costrate']) && $channel['costrate'] > 0){
		$profitmoney = round($profitmoney - $srow['realmoney'] * $channel['costrate'] / 100, 2);
	}
	if($DB->update('order', ['profitmoney'=>$profitmoney], ['trade_no'=>$srow['trade_no']]) === false) throw new \RuntimeException('订单利润写入失败');

	$uids = [];
	if($tid==2){ //充值余额
		changeUserMoney($srow['uid'], $addmoney, true, '余额充值', $srow['trade_no']);
		$uids[] = $srow['uid'];
	}elseif($tid==4){ //购买用户组
		$param = json_decode($srow['param'], true);
		if(changeUserGroup($srow['uid'], $param['gid'], $param['endtime']) === false) throw new \RuntimeException('用户组变更失败');
	}elseif($tid!=1){ //普通订单、聚合收款码（商户注册在事务提交后单独处理）
		if($channel['mode']==1){
			changeUserMoney($srow['uid'], $reducemoney, false, $tid==3 ? '在线收款服务费' : '订单服务费', $srow['trade_no']);
		}else{
			changeUserMoney($srow['uid'], $addmoney, true, $tid==3 ? '在线收款' : '订单收入', $srow['trade_no']);
		}
		$uids[] = $srow['uid'];
	}

	if($tid==0 || $tid==3){ //邀请返现，按邀请人所在用户组的配置
		$upid = $DB->findColumn('user', 'upid', ['uid'=>$srow['uid']]);
		if($upid > 0){
			$inviteConf = array_merge($conf, getGroupConfig($DB->findColumn('user', 'gid', ['uid'=>$upid])));
			if($inviteConf['invite_open'] == 1 && !empty($inviteConf['invite_rate'])){
				$invite_money = round($srow['money'] * $inviteConf['invite_rate'] / 100, 2);
				if($invite_money > $reducemoney) $invite_money = $reducemoney;
				if($invite_money > 0){
					changeUserMoney($upid, $invite_money, true, '邀请返现', $srow['trade_no']);
					$uids[] = $upid;
				}
			}
		}
	}

	if($srow['profits']>0){ //订单分账处理
		$psreceiver = $DB->find('psreceiver', '*', ['id'=>$srow['profits']]);
		if($psreceiver){
			$psmoney = round(floor($srow['realmoney'] * $psreceiver['rate']) / 100, 2);
			if($DB->insert('psorder', ['rid'=>$psreceiver['id'], 'trade_no'=>$srow['trade_no'], 'api_trade_no'=>$srow['api_trade_no'], 'money'=>$psmoney, 'status'=>0, 'addtime'=>'NOW()']) === false){
				throw new \RuntimeException('分账记录写入失败');
			}
		}
	}
	return $uids;
}

/**
 * 入账提交之后的操作：通道单日限额、商城订单同步、商户异步通知、订单消息、付费注册开户。
 * 前几项失败只记日志；付费注册失败会抛异常，回调重发时 Payment::processOrder 会再次尝试开户。
 * $deferNotify 为 true 时（支付平台异步回调），通知商户放到响应支付平台之后再做；
 * 通知前已登记重试，进程中途退出也会由计划任务补发。
 */
function processOrderAfterPaid($srow, $notify=true, $deferNotify=false){
	global $DB,$channel;
	$tid = (int)$srow['tid'];
	try{
		addChannelDayMoney($channel, $srow['realmoney']);
	}catch(\Throwable $e){
		error_log('通道单日限额统计失败 trade_no='.$srow['trade_no'].' '.$e->getMessage());
	}

	if(!in_array($tid, [1,2,3,4], true)){
		if(\lib\Shop\OrderService::isShopPaymentOrder($srow) || \lib\Shop\ConfigService::shouldRecordMerchant($srow['uid'])){
			try{
				\lib\Shop\OrderService::reconcilePaymentOrder($srow['trade_no']);
			}catch(\Throwable $e){
				error_log('商城订单状态同步失败 trade_no='.$srow['trade_no'].' '.$e->getMessage());
			}
		}
		$url=creat_callback($srow);
		if($notify==true && !scheduleMerchantNotifyRetry($srow, 1)){
			logPaymentCallbackEvent('merchant_notify_schedule_failed', $srow['trade_no'], $srow['channel'], 'initial retry could not be scheduled');
		}
		$sendNotify = function() use ($url, $srow){
			global $DB;
			if(do_notify($url['notify'], $srow['uid'])){
				$DB->update('order', ['notify'=>0, 'notifytime'=>null], ['trade_no'=>$srow['trade_no']]);
				invalidateListReadCache('payment', $srow['uid']);
			}
		};
		if($deferNotify) runAfterResponse($sendNotify);
		else $sendNotify();
	}

	if($tid==0 || $tid==3){
		try{
			\lib\MsgNotice::send('order', $srow['uid'], ['trade_no'=>$srow['trade_no'], 'out_trade_no'=>$srow['out_trade_no'], 'name'=>$srow['name'], 'money'=>$srow['money'], 'type'=>$srow['typeshowname'], 'time'=>date('Y-m-d H:i:s')]);
		}catch(\Throwable $e){
			error_log('订单消息通知失败 trade_no='.$srow['trade_no'].' '.$e->getMessage());
		}
	}

	if($tid==1){ //商户注册：自带事务和完成记录，可以安全重试
		completePaidRegistration($srow);
	}
}

/**
 * 在响应发给客户端之后执行任务：php-fpm 下先用 fastcgi_finish_request 结束响应。
 * 不支持提前结束响应的环境下在脚本结束时执行，和原来同步执行的效果一样。
 */
function runAfterResponse(callable $task){
	static $tasks = null;
	if($tasks === null){
		$tasks = [];
		register_shutdown_function(function() use (&$tasks){
			if(function_exists('fastcgi_finish_request')) fastcgi_finish_request();
			elseif(function_exists('litespeed_finish_request')) litespeed_finish_request();
			foreach($tasks as $task){
				try{ $task(); }catch(\Throwable $e){ error_log('after_response_task_failed '.$e->getMessage()); }
			}
		});
	}
	$tasks[] = $task;
}

/**
 * 通道单日收款累计（原子累加），达到限额后暂停该通道。
 */
function addChannelDayMoney($channel, $money){
	global $DB;
	if(empty($channel['daytop']) || $channel['daytop'] <= 0) return;
	$key = 'daytop'.$channel['id'].date('Ymd');
	$money = round((float)$money, 2);
	$DB->exec('INSERT INTO pre_cache (k,v,expire) VALUES (:k,:v,:expire) ON DUPLICATE KEY UPDATE v=ROUND(v+:add,2)', [':k'=>$key, ':v'=>$money, ':expire'=>time()+86400, ':add'=>$money]);
	$nowmoney = (float)$DB->getColumn('SELECT v FROM pre_cache WHERE k=:k LIMIT 1', [':k'=>$key]);
	if($nowmoney >= $channel['daytop']){
		$DB->exec('UPDATE pre_channel SET daystatus=1 WHERE id=:id', [':id'=>$channel['id']]);
	}
}

/**
 * 变更商户余额并写资金明细，读余额时锁定商户行。
 * $keep 不为 null 时是扣款后至少要留下的余额，不够则不扣并返回 false（用于提现、代付等先查后扣的场景）。
 * 在外层事务里调用时并入该事务，数据库写入失败抛异常，由外层回滚；
 * 单独调用时自己开事务，失败回滚、记日志并返回 false。成功返回 true。
 */
function changeUserMoney($uid, $money, $add=true, $type=null, $orderid=null, $keep=null){
	global $DB;
	$money = round((float)$money, 2);
	if($money<=0) return true;
	$ownTransaction = !$DB->inTransaction();
	if($ownTransaction && !$DB->beginTransaction()){
		error_log('change_user_money_failed uid='.$uid.' 无法开始事务');
		return false;
	}
	try{
		$oldmoney = $DB->getColumn("SELECT money FROM pre_user WHERE uid=:uid LIMIT 1 FOR UPDATE", [':uid'=>$uid]);
		if($oldmoney === false || $oldmoney === null) throw new \RuntimeException('商户不存在');
		$newmoney = $add ? round($oldmoney+$money, 2) : round($oldmoney-$money, 2);
		if(!$add && $keep !== null && $newmoney < round((float)$keep, 2)){
			if($ownTransaction) $DB->rollBack();
			return false;
		}
		$stmt = $DB->query("UPDATE pre_user SET money=:money WHERE uid=:uid", [':money'=>$newmoney, ':uid'=>$uid]);
		if($stmt === false) throw new \RuntimeException('余额更新失败');
		if($DB->insert('record', ['uid'=>$uid, 'action'=>$add ? 1 : 2, 'money'=>$money, 'oldmoney'=>$oldmoney, 'newmoney'=>$newmoney, 'type'=>$type, 'trade_no'=>$orderid, 'date'=>'NOW()']) === false){
			throw new \RuntimeException('资金明细写入失败');
		}
		if($ownTransaction && !$DB->commit()) throw new \RuntimeException('事务提交失败');
	}catch(\Throwable $e){
		if(!$ownTransaction) throw $e;
		try{ $DB->rollBack(); }catch(\Throwable $ignored){}
		error_log('change_user_money_failed uid='.$uid.' type='.$type.' '.$e->getMessage());
		return false;
	}
	invalidateListReadCache('ledger', $uid);
	return true;
}

/**
 * 扣商户余额并写一张业务单据（结算单等），两者在同一个事务里。
 * 扣完后余额会低于 $keep 时什么都不做，返回 false；写单据失败整体回滚并抛异常。成功返回单据ID。
 */
function deductUserMoneyAndInsert($uid, $money, $type, $keep, $table, array $data){
	global $DB;
	if(!$DB->beginTransaction()) throw new \RuntimeException('无法开始扣款事务');
	try{
		if(!changeUserMoney($uid, $money, false, $type, null, $keep)){
			$DB->rollBack();
			return false;
		}
		$id = $DB->insert($table, $data);
		if($id === false) throw new \RuntimeException($table.' 写入失败');
		if(!$DB->commit()) throw new \RuntimeException('扣款事务提交失败');
	}catch(\Throwable $e){
		try{ $DB->rollBack(); }catch(\Throwable $ignored){}
		error_log('deduct_user_money_failed uid='.$uid.' type='.$type.' '.$e->getMessage());
		throw $e;
	}
	invalidateListReadCache('ledger', $uid);
	return $id;
}

function changeUserGroup($uid, $gid, $endtime = null){
	global $DB;
	return $DB->update('user', ['gid'=>$gid, 'endtime'=>$endtime?$endtime:null], ['uid'=>$uid]);
}

function checkIfActive($string) {
	$array=explode(',',$string);
	$php_self=substr($_SERVER['REQUEST_URI'],strrpos($_SERVER['REQUEST_URI'],'/')+1,strrpos($_SERVER['REQUEST_URI'],'.')-strrpos($_SERVER['REQUEST_URI'],'/')-1);
	if (in_array($php_self,$array)){
		return 'active';
	}else
		return null;
}

//通用转账
function transfer_do($type, $channel, $out_biz_no, $payee_account, $payee_real_name, $money){
	return \lib\Transfer::submit($type, $channel, $out_biz_no, $payee_account, $payee_real_name, $money);
}
//转账回调处理
function processTransfer($out_biz_no, $status, $errmsg = null){
	\lib\Transfer::processNotify($out_biz_no, $status, $errmsg);
}

function ordername_replace($name,$oldname,$uid,$order,$outorder=null){
	global $DB;
	if(strpos($name,'[name]')!==false){
		$name = str_replace('[name]', $oldname, $name);
	}
	if(strpos($name,'[order]')!==false){
		$name = str_replace('[order]', $order, $name);
	}
	if(strpos($name,'[outorder]')!==false && $outorder){
		$name = str_replace('[outorder]', $outorder, $name);
	}
	if(strpos($name,'[qq]')!==false || strpos($name,'[phone]')!==false){
		$userrow = $DB->find('user', 'qq,phone', ['uid'=>$uid]);
		$name = str_replace('[qq]', $userrow['qq'], $name);
		$name = str_replace('[phone]', $userrow['phone'], $name);
	}
	if(strpos($name,'[time]')!==false){
		$name = str_replace('[time]', time(), $name);
	}
	return $name;
}

function is_idcard( $id )
{
	$id = strtoupper($id);
	$regx = "/(^\d{17}([0-9]|X)$)/";
	$arr_split = array();
	if(strlen($id)!=18 || !preg_match($regx, $id))
	{
		return false;
	}
	$regx = "/^(\d{6})+(\d{4})+(\d{2})+(\d{2})+(\d{3})([0-9]|X)$/";
	@preg_match($regx, $id, $arr_split);
	$dtm_birth = $arr_split[2] . '/' . $arr_split[3]. '/' .$arr_split[4];
	if(!strtotime($dtm_birth)) //检查生日日期是否正确
	{
		return false;
	}
	else
	{
		//检验18位身份证的校验码是否正确。
		//校验位按照ISO 7064:1983.MOD 11-2的规定生成，X可以认为是数字10。
		$arr_int = array(7, 9, 10, 5, 8, 4, 2, 1, 6, 3, 7, 9, 10, 5, 8, 4, 2);
		$arr_ch = array('1', '0', 'X', '9', '8', '7', '6', '5', '4', '3', '2');
		$sign = 0;
		for ( $i = 0; $i < 17; $i++ )
		{
			$b = (int) $id[$i];
			$w = $arr_int[$i];
			$sign += $b * $w;
		}
		$n = $sign % 11;
		$val_num = $arr_ch[$n];
		if ($val_num != substr($id,17, 1))
		{
			return false;
		}
		else
		{
			return true;
		}
	}
}

function checkRefererHost(){
	if(!$_SERVER['HTTP_REFERER'])return false;
	$url_arr = parse_url($_SERVER['HTTP_REFERER']);
	$http_host = $_SERVER['HTTP_HOST'];
	if(strpos($http_host,':'))$http_host = substr($http_host, 0, strpos($http_host, ':'));
	return $url_arr['host'] === $http_host;
}
function randFloat($min=0, $max=1){
	return $min + mt_rand()/mt_getrandmax() * ($max-$min);
}

function check_cert($idcard, $name, $phone){
	global $conf;
	$appcode = $conf['cert_appcode'];
	$url = 'http://phone3.market.alicloudapi.com/phonethree';
	$post = ['idcard'=>$idcard, 'phone'=>$phone, 'realname'=>$name];
	$data = get_curl($url.'?'.http_build_query($post), 0,0,0,0,0,0, ['Authorization: APPCODE '.$appcode, 'Content-Type: application/x-www-form-urlencoded; charset=UTF-8']);
	$arr=json_decode($data,true);
	if(array_key_exists('code',$arr) && $arr['code']==200){
		return ['code'=>0, 'msg'=>$arr['msg']];
	}elseif(array_key_exists('msg',$arr)){
		return ['code'=>-1, 'msg'=>$arr['msg']];
	}else{
		return ['code'=>-2, 'msg'=>'返回结果解析失败'];
	}
}
function check_corp_cert($companyName, $creditNo, $legalPerson){
	global $conf;
	$appcode = $conf['cert_appcode2'];
	$url = 'http://companythree.shumaidata.com/companythree/check';
	$post = ['companyName'=>$companyName, 'creditNo'=>$creditNo, 'legalPerson'=>$legalPerson];
	$data = get_curl($url.'?'.http_build_query($post), 0, 0,0,0,0,0, ['Authorization: APPCODE '.$appcode, 'Content-Type: application/x-www-form-urlencoded; charset=UTF-8']);
	$arr=json_decode($data,true);
	if(array_key_exists('code',$arr) && $arr['code']==200){
		if($arr['data']['result']==0){
			return ['code'=>0, 'msg'=>$arr['data']['desc']];
		}else{
			return ['code'=>-1, 'msg'=>$arr['data']['desc']=='不一致'?'公司与法人信息不一致':$arr['data']['desc']];
		}
	}elseif(array_key_exists('msg',$arr)){
		return ['code'=>-1, 'msg'=>$arr['msg']];
	}else{
		return ['code'=>-2, 'msg'=>'返回结果解析失败'];
	}
}
function show_cert_type($certtype){
	if($certtype == 1){
		return '企业实名认证';
	}else{
		return '个人实名认证';
	}
}
function show_cert_method($certmethod){
	if($certmethod == 1){
		return '微信快捷认证';
	}elseif($certmethod == 2){
		return '手机号三要素认证';
	}elseif($certmethod == 3){
		return '人工审核认证';
	}else{
		return '支付宝快捷认证';
	}
}

function randomFloat($min = 0, $max = 1) {
	$num = $min + mt_rand() / mt_getrandmax() * ($max - $min);
	return sprintf("%.2f",$num);
}

function wx_get_access_token($appid, $secret) {
	global $DB;
	$row = $DB->getRow("SELECT id FROM pre_weixin WHERE appid='{$appid}' LIMIT 1");
	if($row) return $row['id'];
	return false;
}

function wxminipay_jump_scheme($wid, $orderid){
	global $conf, $order, $siteurl;
	if($conf['wxminipay_path']) {
		$path = $conf['wxminipay_path'];
		$query = 'orderid='.$orderid.'&sign='.md5(SYS_KEY.$orderid.SYS_KEY);
	}else{
		$jump_url = $siteurl.'pay/wxminipay/'.$orderid.'/';
		$path = 'pages/pay/pay';
		$query = 'money='.$order['realmoney'].'&url='.$jump_url;
	}
	$wechat = new \lib\wechat\WechatAPI($wid);
	return $wechat->generate_scheme($path, $query);
}

function checkDomain($domain){
	if(empty($domain) || !preg_match('/^[-$a-z0-9_*.]{2,512}$/i', $domain) || (stripos($domain, '.') === false) || substr($domain, -1) == '.' || substr($domain, 0 ,1) == '.' || substr($domain, 0 ,1) == '*' && substr($domain, 1 ,1) != '.' || substr_count($domain, '*')>1 || strpos($domain, '*')>0 || strlen($domain)<4) return false;
	return true;
}

//微信合单支付，返回所有子单金额
function combinepay_submoneys($money){
	global $conf;
	if(!$conf['wxcombine_open'] || !$conf['wxcombine_minmoney']) return false;
	if($money >= intval($conf['wxcombine_minmoney']*100)){
		$subnum = 3;
		$submoney = intval($money/$subnum);
		while($submoney > intval($conf['wxcombine_submoney']*100)){
			$subnum++;
			$submoney = intval($money/$subnum);
			if($subnum==50)break;
		}
		$submoneys = [];
		for($i=0;$i<$subnum;$i++){
			$submoneys[] = $submoney;
		}
		$mod = $money%$subnum;
		if($mod > 0){
			for($i=0;$i<$mod;$i++){
				$submoneys[$i] += 1;
			}
		}
		return $submoneys;
	}
	return false;
}

function get_invite_code($uid){
	$str = (string)$uid;
	$tmp = '';
	for($i=0;$i<strlen($str);$i++){
		$tmp.=substr($str,$i,1) ^ substr(SYS_KEY,$i,1);
	}
	return str_replace('=','',base64_encode($tmp));
}

function get_invite_uid($code){
	$str = base64_decode($code);
	$tmp = '';
	for($i=0;$i<strlen($str);$i++){
		$tmp.=substr($str,$i,1) ^ substr(SYS_KEY,$i,1);
	}
	return $tmp;
}

function currency_convert($from, $to, $amount){
	$param = [
		'from' => $from,
		'to' => $to,
		'amount' => $amount
	];
	$url = 'https://api.exchangerate.host/convert?'.http_build_query($param);
	$data = get_curl($url);
	$arr = json_decode($data, true);
	if($arr['success']===true){
		return $arr['result'];
	}else{
		throw new Exception('汇率转换失败');
	}
}

function checkPayVerifyOpen($pid){
	global $DB, $conf, $clientip;
	if($conf['pay_verify'] == 3) return true;
	elseif($conf['pay_verify'] == 2){
		$uid_arr = explode('|', $conf['pay_verify_check_uid']);
		if(in_array($pid, $uid_arr)) return true;
	}
	elseif($conf['pay_verify'] == 1){
		$second = intval($conf['pay_verify_check_second']);
		$count = intval($conf['pay_verify_check_count']);
		$sucrate = floatval($conf['pay_verify_check_rate']);
		if($second>0 || $count>0 || $sucrate>0){
			$total_num=$DB->getColumn("SELECT count(*) FROM pre_order WHERE uid='$pid' AND addtime>=DATE_SUB(NOW(), INTERVAL {$second} SECOND)");
			$succ_num=$DB->getColumn("SELECT count(*) FROM pre_order WHERE uid='$pid' AND addtime>=DATE_SUB(NOW(), INTERVAL {$second} SECOND) AND status>0");
			if($total_num >= $count){
				$succ_rate = round($succ_num * 100 / $total_num, 2);
				if($succ_rate < $sucrate){
					return true;
				}
			}
		}
		$ipcheck = intval($conf['pay_verify_check_ip']);
		if($ipcheck>0){
			$orders = $DB->getAll("SELECT status FROM pre_order WHERE `ip`='$clientip' AND addtime>=DATE_SUB(NOW(), INTERVAL 3600 SECOND) ORDER BY addtime DESC LIMIT {$ipcheck}");
			$fail_num = 0;
			foreach($orders as $row){
				if($row['status'] == 0) $fail_num++;
			}
			if($fail_num>=$ipcheck){
				return true;
			}
		}
	}
	return false;
}

function showPayVerifyPage($defend_key, $query_arr){
	global $conf, $cdnpublic;
	if($conf['pay_verify_type'] == 0){
		$key = time().$defend_key.rand(111111,999999);
		include PAYPAGE_ROOT.'verify_jump.php';
	}elseif($conf['pay_verify_type'] == 1){
		include PAYPAGE_ROOT.'verify_invisible.php';
	}elseif($conf['pay_verify_type'] == 2){
		include PAYPAGE_ROOT.'verify_slide.php';
	}
	exit;
}

function getDefendKey($pid, $trade_no){
	return md5(SYS_KEY.$pid.'_'.$trade_no.SYS_KEY);
}

//极验3.0服务端验证
function verify_captcha($user_id = 'public'){
	global $conf, $clientip;
	$GtSdk = new \lib\GeetestLib($conf['captcha_id'], $conf['captcha_key']);
	$data = array(
		'user_id' => $user_id,
		'client_type' => "web",
		'ip_address' => $clientip
	);
	if ($_SESSION['gtserver'] == 1) {   //服务器正常
		return $GtSdk->success_validate($_POST['geetest_challenge'], $_POST['geetest_validate'], $_POST['geetest_seccode'], $data);
	}else{  //服务器宕机,走failback模式
		return $GtSdk->fail_validate($_POST['geetest_challenge'],$_POST['geetest_validate'],$_POST['geetest_seccode']);
	}
}

//极验4.0服务端验证
function verify_captcha4(){
    if(!isset($_POST['captcha_id']) || !isset($_POST['lot_number']) || !isset($_POST['pass_token']) || !isset($_POST['gen_time']) || !isset($_POST['captcha_output'])) return false;
    $real_ip = real_ip();
    $url = 'http://gt4.geetest.com/demov4/demo/login';
    $param = ['captcha_id'=>$_POST['captcha_id'], 'lot_number'=>$_POST['lot_number'], 'pass_token'=>$_POST['pass_token'], 'gen_time'=>$_POST['gen_time'], 'captcha_output'=>$_POST['captcha_output']];
    $referer = 'http://gt4.geetest.com/demov4/invisible-bind-zh.html';
    $httpheader[] = "X-Real-IP: ".$real_ip;
	$httpheader[] = "X-Forwarded-For: ".$real_ip;
    $data = get_curl($url.'?'.http_build_query($param),0,$referer,0,0,0,0,$httpheader);
    $arr = json_decode($data, true);
    if(isset($arr['result']) && $arr['result'] == 'success'){
        return true;
    }
    return false;
}

function getGroupConfig($gid){
	global $DB;
	$input_key = ['settle_rate', 'transfer_rate', 'invite_rate'];
	$grouprow=$DB->getRow("SELECT config FROM pre_group WHERE gid='{$gid}' LIMIT 1");
	if(!$grouprow)$grouprow=$DB->getRow("SELECT config FROM pre_group WHERE gid=0 LIMIT 1");
	$config = [];
	if(!$grouprow) return $config;
	if($grouprow['config']){
		$arr = json_decode($grouprow['config'], true);
		foreach($arr as $key=>$value){
			if(in_array($key, $input_key) && !isNullOrEmpty($value) || !in_array($key, $input_key) && $value>0){
				if($key == 'settle_type') $value = $value-1;
				$config[$key] = $value;
			}
		}
	}
	return $config;
}

function get_alipay_userid(){
	global $conf;
	if($conf['login_alipay']==0) throw new Exception('未开启支付宝快捷登录');
	$channel = \lib\Channel::get($conf['login_alipay']);
	if(!$channel) throw new Exception('当前支付通道信息不存在');
	$alipay_config = require(PLUGIN_ROOT.$channel['plugin'].'/inc/config.php');
	try{
		$oauth = new \Alipay\AlipayOauthService($alipay_config);
		if(isset($_GET['auth_code'])){
			$result = $oauth->getToken($_GET['auth_code']);
			if(!empty($result['user_id'])){
				$user_id = $result['user_id'];
				$user_type = 'userid';
			}else{
				$user_id = $result['open_id'];
				$user_type = 'openid';
			}
			return [$user_type, $user_id];
		}else{
			$redirect_uri = (is_https() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
			$oauth->oauth($redirect_uri);
		}
	}catch(Exception $e){
		throw new Exception('支付宝快捷登录失败！'.$e->getMessage());
	}
}

function getBankCardInfo($cardno){
	$url = 'http://api.cccyun.cc/bankcard.php?cardno='.$cardno;
	$data = get_curl($url);
	$arr = json_decode($data, true);
	if(isset($arr['code']) && $arr['code']==0){
		return $arr['data'];
	}else{
		throw new Exception($arr['msg']?$arr['msg']:'银行卡信息查询失败');
	}
}

function convert_channel_data(){
	global $DB;
	$data_list = $DB->getAll("SELECT * FROM pre_channel WHERE config IS NULL");
	foreach($data_list as $row){
		$config = [];
		if($row['appid']) $config['appid'] = $row['appid'];
		if($row['appkey']) $config['appkey'] = $row['appkey'];
		if($row['appsecret']) $config['appsecret'] = $row['appsecret'];
		if($row['appurl']) $config['appurl'] = $row['appurl'];
		if($row['appmchid']) $config['appmchid'] = $row['appmchid'];
		if($row['appswitch']) $config['appswitch'] = $row['appswitch'];
		$configstr = json_encode($config);
		$DB->update('channel', ['config'=>$configstr], ['id'=>$row['id']]);
	}
	if(file_exists(TEMPLATE_ROOT.'index1/doc.php')){
		unlink(TEMPLATE_ROOT.'index1/doc.php');
	}
}

function generate_key_pair(){
	$config = [
		"private_key_bits" => 2048,
	];
	$res = openssl_pkey_new($config);
	$privateKey = '';
	openssl_pkey_export($res, $privateKey, null, $config);
	$pubKey = openssl_pkey_get_details($res);
	openssl_pkey_free($res);
	return ['public_key'=>pemToBase64($pubKey["key"]), 'private_key'=>pemToBase64($privateKey)];
}

function pemToBase64($data){
	$line = explode("\n", $data);
	$base64 = '';
	foreach($line as $row){
		if(strpos($row, '-----BEGIN')!==false || strpos($row, '-----END')!==false) continue;
		$base64 .= trim($row);
	}
	return $base64;
}

function base64ToPem($data, $type){
	if(empty($data) || strpos($data, '-----BEGIN')!==false) return $data;
	$pem = "-----BEGIN ".$type."-----\n" .
        wordwrap($data, 64, "\n", true) .
        "\n-----END ".$type."-----";
    return $pem;
}

function echojson($array){
	@header('Content-Type: application/json; charset=UTF-8');
	exit(json_encode($array, JSON_UNESCAPED_UNICODE));
}

function echojsonmsg($msg, $code = -1){
	echojson(['code'=>$code, 'msg'=>$msg]);
}

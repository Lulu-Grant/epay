<?php
// PHP 8.4 CLI. The second invocation deliberately omits Composer to exercise encoder failure.
if (PHP_SAPI !== 'cli') exit(1);
define('IN_PLUGIN', true);
require dirname(__DIR__).'/includes/lib/AlipayInlineQr.php';
$missingEncoder = in_array('--missing-encoder', $argv, true);
if (!$missingEncoder) require dirname(__DIR__).'/includes/vendor/autoload.php';

function ensure($value, $reason) {
    if (!$value) throw new RuntimeException($reason);
}
function page(string $url, string $plugin = 'alipay', string $type = 'qrcode'): string {
    $GLOBALS['channel'] = ['plugin'=>$plugin];
    $order = ['trade_no'=>'LP0123','realmoney'=>'1.00','name'=>'Fixture','addtime'=>''];
    $GLOBALS['siteurl'] = 'https://fixture.invalid/';
    $conf = [];
    $cdnpublic = '/assets/cdn/';
    $result = ['type'=>$type];
    $code_url = $url;
    ob_start();
    include dirname(__DIR__).'/includes/pages/alipay_qrcode.php';
    return ob_get_clean();
}
function checkPage(string $url, bool $inline, string $plugin = 'alipay', string $type = 'qrcode') {
    $html = page($url, $plugin, $type);
    ensure(substr_count($html, '<svg ') === (int)$inline, 'Unexpected inline SVG count');
    ensure(substr_count($html, 'jquery.qrcode.min.js') === (int)!$inline, 'Unexpected fallback script count');
    ensure(substr_count($html, "('#qrcode').qrcode(") === (int)!$inline, 'Unexpected fallback call count');
    ensure(preg_match('/var code_url = ([^\r\n]+);/', $html, $matches)
        && json_decode($matches[1]) === $url, 'Original URL changed');
}
$prefix = 'https://qr.alipay.com/';
$url = $prefix.'a?x=%2F&b=2';
if ($missingEncoder) {
    checkPage($url, false);
    echo "Encoder unavailable: original URL and single fallback verified.\n";
    exit;
}
$limit = str_pad($prefix, 96, 'a');
foreach ([$limit, $url, 'https://fixture.invalid/pay/submitwap/LP0123/'] as $value) checkPage($value, true);
foreach ([$limit.'a', 'data:image/png;base64,AA==', 'https://fixture.invalid/pay/submitwap/LP0124/',
    'https://another.invalid/pay/submitwap/LP0123/', 'https://qr.alipay.com.example.invalid/a',
    'http://qr.alipay.com/a', 'https://qr.alipay.com:2443/a', 'https://qr.alipay.com/a#b',
    'alipays://platformapi/startapp?appId=1', $prefix."a\nb", $prefix."a'</script>"] as $value) checkPage($value, false);
checkPage($url, false, 'another_plugin');
checkPage($url, false, 'alipay', 'scheme');
$times = []; $maxGzip = 0;
for ($i=0; $i<50; $i++) {
    $payload = substr($prefix.hash('sha512', (string)$i), 0, 96);
    $start = hrtime(true);
    $svg = \lib\AlipayInlineQr::render($payload, 'LP0123', []);
    $times[] = (hrtime(true) - $start) / 1e6;
    ensure($svg !== null, 'Missing benchmark SVG');
    $maxGzip = max($maxGzip, strlen(gzencode($svg, 6)));
}
sort($times);
printf("50 distinct 96-byte links: render P95 %.2f ms; largest gzipped SVG %d bytes.\n", $times[47], $maxGzip);
ensure($times[47] <= 80 && $maxGzip <= 4096, 'Inline rendering exceeded the release budget');

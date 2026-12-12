<?php
// 检查管理后台 / 商户中心用到的 Font Awesome 图标都在子集 assets/css/lp-icons.css 里，
// 且页面预加载的字体版本与样式一致。新增图标后运行 python3 tools/icons/build.py 重新生成。
declare(strict_types=1);

$root = dirname(__DIR__);
$subsetCss = (string)file_get_contents($root.'/assets/css/lp-icons.css');
$fullCss = (string)file_get_contents($root.'/assets/cdn/font-awesome/4.7.0/css/font-awesome.min.css');
$consoleCss = (string)file_get_contents($root.'/assets/css/console.css');
$errors = [];

preg_match_all('/\.fa-([a-z0-9-]+):before/', $fullCss, $m);
$allIcons = array_flip($m[1]);
preg_match_all('/\.fa-([a-z0-9-]+):before/', $subsetCss, $m);
$subsetIcons = array_flip($m[1]);

$used = [];
foreach (['admin', 'user', 'assets/js', 'includes', 'plugins'] as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root.'/'.$dir, FilesystemIterator::SKIP_DOTS),
        static fn($f) => !$f->isDir() || !in_array($f->getFilename(), ['vendor', 'cdn', 'kindeditor'], true)
    ));
    foreach ($it as $file) {
        if (!preg_match('/\.(php|js|html)$/', $file->getFilename())) continue;
        preg_match_all('/\bfa-([a-z0-9-]+)/', (string)file_get_contents($file->getPathname()), $m);
        foreach ($m[1] as $name) $used[$name][] = substr($file->getPathname(), strlen($root) + 1);
    }
}
foreach ($used as $name => $files) {
    if (isset($allIcons[$name]) && !isset($subsetIcons[$name])) {
        $errors[] = "图标 fa-$name 不在子集里（".implode(', ', array_unique($files))."）";
    }
}

preg_match_all('/content:\s*"\\\\(f[0-9a-f]{3})"/', $consoleCss, $m);
preg_match('/glyphs: ([0-9a-f ]+)/', $subsetCss, $gm);
$subsetGlyphs = array_flip(explode(' ', trim($gm[1] ?? '')));
foreach (array_unique($m[1]) as $cp) {
    if (!isset($subsetGlyphs[$cp])) $errors[] = "console.css 引用的图标字符 \\$cp 不在字体子集里";
}

if (!preg_match("/lp-icons\\.woff2\\?v=([0-9a-f]{8})/", $subsetCss, $vm)) {
    $errors[] = 'lp-icons.css 里没有带版本号的字体地址';
} else {
    foreach (['admin/head.php', 'user/head.php', 'user/connect.php', 'user/findpwd.php', 'user/login.php', 'user/oauth.php', 'user/reg.php', 'user/test.php', 'user/wxlogin.php'] as $page) {
        $html = (string)file_get_contents($root.'/'.$page);
        if (strpos($html, 'font-awesome.min.css') !== false) $errors[] = "$page 仍在加载完整的 font-awesome.min.css";
        if (strpos($html, 'lp-icons.woff2?v='.$vm[1]) === false) $errors[] = "$page 预加载的字体版本与 lp-icons.css 不一致";
        if (strpos($html, 'lp-icons.css?v='.$vm[1]) === false) $errors[] = "$page 引用的 lp-icons.css 版本不是最新";
    }
}

if ($errors) {
    fwrite(STDERR, implode("\n", $errors)."\n请运行 python3 tools/icons/build.py 重新生成图标子集。\n");
    exit(1);
}
echo 'icon subset ok: '.count($subsetIcons)." icons\n";

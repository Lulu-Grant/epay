<?php
if (PHP_SAPI !== 'cli') exit(1);
$nosession = true;
$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['REQUEST_URI'] ??= '/';
require dirname(__DIR__).'/includes/common.php';

\lib\AdminSso::origin($conf, 'merchant');
\lib\Complain\NoticeInstaller::install($DB);
$CACHE->clear();
echo "Merchant complaint notification capture is ready.\n";

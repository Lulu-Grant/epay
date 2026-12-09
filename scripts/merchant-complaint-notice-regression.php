<?php
// PHP 8.4 CLI, disposable loopback MariaDB, in-memory Telegram transport.
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/fixtures/merchant-defense-db.php';
use lib\Complain\NoticeInstaller;
use lib\Complain\NoticeHistory;
use lib\Telegram\QueueHelper;
define('DBQZ', 'pay');
final class ComplaintTestBot {
    public array $calls = [];
    public string $mode = 'ok';
    public function sendMessage($chat, $message) { $this->calls[] = [(string)$chat,$message]; return $this->mode==='ok'; }
    public function isDeterministicFormatError() { return false; }
    public function isDeliveryUncertain() { return $this->mode==='uncertain'; }
    public function getLastError() { return 'fixture'; }
}
final class ComplaintTestAlipaySdk {
    public static array $info;
    public static int $calls = 0;
    public function query($id) { self::$calls++; return self::$info; }
}
function verify($ok, $label) {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    ++$checks;
}
$checks = 0;
$pdo = defenseFixtureConnection();
$database = 'epay_notice_'.bin2hex(random_bytes(8)).'_test';
$fixture = sys_get_temp_dir().'/'.$database;
$pdo->exec("CREATE DATABASE {$database} CHARACTER SET utf8mb4");
try {
    $pdo->exec("USE {$database}");
    $DB = defenseFixtureWrapper($pdo);
    $CACHE = new class { function save(...$args) {} };
    $pdo->exec("CREATE TABLE pay_config (k VARCHAR(32) PRIMARY KEY,v TEXT) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE pay_order (trade_no VARCHAR(32) PRIMARY KEY,uid INT,out_trade_no VARCHAR(64),money DECIMAL(10,2)) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE pay_complain (id INT UNSIGNED PRIMARY KEY,uid INT,trade_no VARCHAR(32),status VARCHAR(30),paytype INT,
        addtime DATETIME,edittime DATETIME,source INT DEFAULT 0,channel INT DEFAULT 0,subchannel INT DEFAULT 0,
        thirdid VARCHAR(100),title VARCHAR(100),content TEXT) ENGINE=InnoDB");
    defenseFixtureSql($pdo,file_get_contents(dirname(__DIR__).'/install/addon_telegram.sql'));
    $pdo->exec("INSERT INTO pay_config VALUES ('telegram_notice','1')");
    $pdo->exec("INSERT INTO pay_telegram_bind(uid,chat_id,status,notify_complain) VALUES (10,'10001',1,1),(20,'20002',1,1),(30,'30003',1,0)");
    $pdo->exec("INSERT INTO pay_order VALUES ('a',10,'PRIVATE-ABC123',28.00),('b',20,'B-BB2222',1.00),('c',30,'C-CC3333',2.00)");
    function createComplaint($id, $uid, $trade, $date='NOW()') {
        global $pdo;
        $pdo->prepare("INSERT INTO pay_complain(id,uid,trade_no,status,paytype,addtime,edittime) VALUES (?,?,?,'0',1,{$date},{$date})")->execute([$id,$uid,$trade]);
    }
    function countQueue() {
        global $pdo;
        return (int)$pdo->query('SELECT COUNT(*) FROM pay_telegram_notify_queue')->fetchColumn();
    }
    createComplaint(1,10,'a',"NOW()-INTERVAL 2 DAY");
    $pdo->exec("INSERT INTO pay_config VALUES ('telegram_complaint_history_curso','0'),('telegram_complaint_events_instal','1')");
    NoticeInstaller::install($DB);
    $cutover=$pdo->query("SELECT v FROM pay_config WHERE k='telegram_complaint_events_since'")->fetchColumn();
    NoticeInstaller::install($DB);
    verify($cutover===$pdo->query("SELECT v FROM pay_config WHERE k='telegram_complaint_events_since'")->fetchColumn(), 'Reinstall reset cutover');
    verify((int)$pdo->query("SELECT COUNT(*) FROM pay_config WHERE k IN ('tg_complaint_history_cursor','tg_complaint_installed')")->fetchColumn()===2 &&
        !(int)$pdo->query("SELECT COUNT(*) FROM pay_config WHERE k IN ('telegram_complaint_history_curso','telegram_complaint_events_instal')")->fetchColumn(),
        'Upgrade migrates truncated config keys on a 32-character schema');
    $conf=['telegram_notice'=>1,'telegram_bot_token'=>'fixture','telegram_complaint_events_since'=>$cutover,
        'admin_sso_merchant_origin'=>'https://merchant.invalid'];
    // Advance the fixture clock past baseline; keep PHP and database in the same zone.
    usleep(1050000);
    createComplaint(2,10,'a');
    createComplaint(3,30,'c');
    createComplaint(4,0,'a');
    createComplaint(5,20,'a');
    createComplaint(6,99,'missing');
    createComplaint(7,20,'b',"NOW()-INTERVAL 2 DAY");
    verify(countQueue()===1,'New, baseline, muted, missing and mismatched ownership');
    $pdo->beginTransaction();
    $pdo->exec("UPDATE pay_complain SET status='1',edittime=NOW() WHERE id=2");
    $pdo->rollBack();
    verify(countQueue()===1,'Rolled back complaint must not enqueue');
    $pdo->exec("UPDATE pay_complain SET status='1',edittime=NOW() WHERE id=1");
    $pdo->exec("UPDATE pay_complain SET status='1',edittime=NOW() WHERE id=1");
    verify(countQueue()===2,'Existing complaint status transition once');
    $now=date('Y-m-d H:i:s');
    $reply=['type'=>'user','time'=>$now,'content'=>'private customer message','id'=>'first'];
    $history=['id'=>2,'reply_detail_infos'=>[
        ['type'=>'user','time'=>$now,'content'=>'发起投诉'],
        ['type'=>'merchat','time'=>$now,'content'=>'merchant response'],
        ['type'=>'user','time'=>'2020-01-01','content'=>'baseline'],
        $reply,
    ]];
    for ($i=0;$i<3;$i++) NoticeHistory::observeDetail($history,false);
    verify(countQueue()===3,'Callback, polling and detail refresh deduplicated');
    $history['reply_detail_infos'][]=array_merge($reply,['id'=>'second']);
    NoticeHistory::observeDetail($history,false);
    verify(countQueue()===4,'Second customer reply with unchanged status');
    $bot=new ComplaintTestBot();
    $sent=QueueHelper::processQueue(50,$bot);
    verify($sent['success']===4 && count($bot->calls)===4,'Queue delivery');
    foreach ($bot->calls as [$chat,$text]) {
        verify($chat==='10001' && str_contains($text,'https://merchant.invalid/user/complain_info.php?id=') && str_contains($text,'ABC123')
            && !str_contains($text,'PRIVATE-') && !str_contains($text,'private customer'), 'Private message, tenant and link');
    }
    verify(str_contains($bot->calls[1][1],'待处理 → 处理中') && str_contains($bot->calls[2][1],'客户追加留言'),'Distinct event wording');
    createComplaint(8,20,'b');
    $pdo->exec("UPDATE pay_telegram_bind SET notify_complain=0 WHERE uid=20");
    $pdo->exec("UPDATE pay_telegram_bind SET notify_complain=1 WHERE uid=20");
    QueueHelper::processQueue(50,$bot);
    verify(count($bot->calls)===4,'Do not backfill after unmuting');
    createComplaint(9,10,'a');
    $pdo->exec("UPDATE pay_telegram_bind SET status=0 WHERE uid=10");
    $pdo->exec("INSERT INTO pay_telegram_bind(uid,chat_id,status,notify_complain) VALUES(10,'10009',1,1)");
    QueueHelper::processQueue(50,$bot);
    verify(count($bot->calls)===4,'Rebinding drops old pending notification');
    usleep(1050000);
    createComplaint(10,10,'a');
    $bot->mode='uncertain';
    QueueHelper::processQueue(50,$bot); QueueHelper::processQueue(50,$bot);
    verify(count($bot->calls)===5 && $bot->calls[4][0]==='10009','Delivery uncertainty is terminal');
    createComplaint(11,20,'b');
    $bot->mode='rejected';
    QueueHelper::processQueue(50,$bot);
    verify(count($bot->calls)===6 && $bot->calls[5][0]==='20002','Independent merchant B and deterministic failure');
    $pdo->exec("UPDATE pay_telegram_notify_queue SET next_attempt=NOW() WHERE status=0");
    $bot->mode='ok'; QueueHelper::processQueue(50,$bot);
    verify(count($bot->calls)===7 && $bot->calls[6][0]==='20002','Confirmed rejection retried');
    // Drive the real official Alipay adapter through all three entry points with one offline upstream.
    createComplaint(12,10,'a');
    $pdo->exec("UPDATE pay_complain SET thirdid='fixture-alipay' WHERE id=12");
    $adapter=new ReflectionClass(\lib\Complain\Alipay::class);
    $alipay=$adapter->newInstanceWithoutConstructor();
    $service=new class {
        public array $info;
        function query($id) {return $this->info;}
        function batchQuery(...$args) {return ['total_num'=>1,'total_page_num'=>1,'trade_complain_infos'=>[$this->info]];}
    };
    $created=$pdo->query("SELECT edittime FROM pay_complain WHERE id=12")->fetchColumn();
    $first=['reply_id'=>'initial','replier_role'=>'USER','replier_name'=>'fixture','gmt_create'=>$created,'content'=>'initial','images'=>[]];
    $service->info=['complain_event_id'=>'fixture-alipay','merchant_order_no'=>'a','status'=>'MERCHANT_PROCESSING',
        'gmt_modified'=>$created,'trade_amount'=>'28.00','images'=>[],
        'reply_detail_infos'=>[array_merge($first,['reply_id'=>'followup','content'=>'private followup']),$first]];
    $adapter->getProperty('service')->setValue($alipay,$service);
    $adapter->getProperty('channel')->setValue($alipay,['id'=>0]);
    $before=countQueue();
    verify($alipay->refreshNewList(1)['code']===0 && $alipay->refreshNewInfo('fixture-alipay'),'Real list and callback');
    $detail=$alipay->getNewInfo(12,true);
    verify(countQueue()===$before+1 && !isset($detail['data']['reply_detail_infos'][0]['_notice']), 'One reply across list, callback, history poll');
    $service->info['status']='PLATFORM_PROCESSING';
    $service->info['gmt_modified']=date('Y-m-d H:i:s',time()+10);
    $alipay->getNewInfo(12,true);
    verify((int)$pdo->query('SELECT status FROM pay_complain WHERE id=12')->fetchColumn()===0, 'Polling does not apply order actions or status writes');
    $unbound=['id'=>3,'reply_detail_infos'=>[$reply]];
    NoticeHistory::observeDetail($unbound,false);
    verify(countQueue()===$before+1,'Muted merchant reply skipped');
    $pdo->exec("UPDATE pay_telegram_notify_queue SET status=3,claimtime=NOW()-INTERVAL 11 MINUTE,sendstarttime=NOW() WHERE status=0");
    $calls=count($bot->calls);
    QueueHelper::processQueue(50,$bot);
    verify(count($bot->calls)===$calls && !(int)$pdo->query('SELECT COUNT(*) FROM pay_telegram_notify_queue WHERE status=3')->fetchColumn(), 'Worker interruption after sending never replays');
    // Let the normal cron channel factory construct an offline SDK for the priority + round-robin scan.
    mkdir($fixture.'/alipay/inc',0700,true);
    file_put_contents($fixture.'/alipay/inc/config.php','<?php return [];');
    define('PLUGIN_ROOT',$fixture.'/');
    class_alias(ComplaintTestAlipaySdk::class,'Alipay\\AlipayComplainService');
    $pdo->exec("CREATE TABLE pay_channel(id INT PRIMARY KEY, name VARCHAR(20),mode INT,type INT,plugin VARCHAR(20),
        apptype VARCHAR(12),appwxmp INT,appwxa INT,costrate INT,daytop INT,config TEXT)");
    $pdo->exec("INSERT INTO pay_channel VALUES (0,'fixture',0,1,'fixture','',0,0,0,0,'{}'),(7,'alipay',0,1,'alipay','3',0,0,0,0,'{}')");
    $pdo->exec("UPDATE pay_complain SET channel=7 WHERE id=12");
    ComplaintTestAlipaySdk::$info=$service->info;
    array_unshift(ComplaintTestAlipaySdk::$info['reply_detail_infos'], array_merge($first,['reply_id'=>'third','content'=>'another reply']));
    NoticeHistory::request(12);
    NoticeHistory::request(12);
    $before=countQueue();
    verify(NoticeHistory::poll(20)===0 && ComplaintTestAlipaySdk::$calls===1,'Priority callback and round-robin share one upstream read');
    verify(countQueue()===$before+1 && !(int)$pdo->query('SELECT COUNT(*) FROM pay_complain_notice_pending')->fetchColumn(),
        'Cron captures the new reply and acknowledges the pending check');
    verify(NoticeHistory::poll(20)===0 && countQueue()===$before+1,'Repeated sweep is idempotent');
    $readCursor = fn() => (int)$pdo->query("SELECT v FROM pay_config WHERE k='tg_complaint_history_cursor'")->fetchColumn();
    NoticeHistory::poll(1);
    $pageOne = $readCursor();
    NoticeHistory::poll(1);
    verify($pageOne>0 && $readCursor()>$pageOne, 'Consecutive batches advance the persisted cursor');
    $pdo->exec("CREATE TABLE pay_user(uid INT PRIMARY KEY,status INT)");
    $pdo->exec("INSERT INTO pay_user VALUES (30,1),(40,1)");
    $pdo->exec("INSERT INTO pay_telegram_bind_code(uid,code,status,addtime,expiretime) VALUES
        (30,'REBOUND',0,NOW(),NOW()+INTERVAL 5 MINUTE),(40,'NEWBIND',0,NOW(),NOW()+INTERVAL 5 MINUTE)");
    $bindings=new \lib\Telegram\BotService($DB,$conf);
    verify($bindings->bindMerchantByCode('30009','REBOUND')['success'] &&
        (int)$pdo->query("SELECT notify_complain FROM pay_telegram_bind WHERE chat_id='30009'")->fetchColumn()===0,
        'Actual merchant rebinding preserves opt-out');
    verify($bindings->bindMerchantByCode('40004','NEWBIND')['success'] &&
        (int)$pdo->query("SELECT notify_complain FROM pay_telegram_bind WHERE chat_id='40004'")->fetchColumn()===1,
        'Actual new merchant binding defaults on');
    $before=countQueue();
    $pdo->exec("UPDATE pay_complain SET status='2' WHERE id=1");
    $pdo->exec("UPDATE pay_complain SET status='0' WHERE id=1");
    verify(countQueue()===$before+2,'Resolved and reopened transitions captured even without new upstream edit time');
    $pdo->exec("UPDATE pay_order SET uid=20 WHERE trade_no='a'");
    $calls=count($bot->calls);
    QueueHelper::processQueue(50,$bot);
    verify(count($bot->calls)===$calls,'Changing ownership before delivery never routes the old event to either merchant');
    $conf['telegram_admin_chat_id']='90000';
    verify(QueueHelper::addToQueue('complain',0,[])===false && QueueHelper::addToQueue('complain',20,[])===false,
        'No legacy duplicate or administrator fallback');
    $image=['type'=>'user','time'=>date('Y-m-d H:i:s'),'content'=>'','images'=>['https://fixture.invalid/media/image1?expires=1']];
    $attachment=['id'=>11,'reply_detail_infos'=>[$image]];
    $before=countQueue();
    NoticeHistory::observe($attachment);
    $attachment['reply_detail_infos'][0]['images'][0]='https://fixture.invalid/media/image1?expires=2';
    NoticeHistory::observe($attachment);
    verify(countQueue()===$before+1,'An attachment-only reply survives a renewed media URL without duplicating');
    QueueHelper::processQueue(50,$bot);
    $pdo->exec("UPDATE pay_telegram_notify_queue SET addtime=NOW()-INTERVAL 9 DAY WHERE status=1");
    QueueHelper::cleanOldNotifications(7);
    $before=countQueue();
    NoticeHistory::observe($attachment);
    verify(countQueue()===$before,'Removing sent queue entries cannot replay previously observed history');
    echo "Merchant complaint notifications: {$checks} checks passed.\n";
} finally {
    defenseFixtureConnection()->exec("DROP DATABASE {$database}");
    if (is_file($fixture.'/alipay/inc/config.php')) unlink($fixture.'/alipay/inc/config.php');
    foreach ([$fixture.'/alipay/inc',$fixture.'/alipay',$fixture] as $dir) if (is_dir($dir)) rmdir($dir);
}

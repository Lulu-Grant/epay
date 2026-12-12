<?php
/**
 * 资金流程回归测试：支付入账、并发回调、冻结解冻、退款、提现扣款。
 *
 * 会写数据库（自建 uid 9900xx 的商户、id 9900x 的通道，结束时清理），只能对测试库运行：
 *   EPAY_LEDGER_TEST=1 php scripts/ledger-regression.php
 */
if (PHP_SAPI !== 'cli') exit(1);
if (getenv('EPAY_LEDGER_TEST') !== '1') {
    fwrite(STDERR, "refusing to run: set EPAY_LEDGER_TEST=1 and point config.php at a test database\n");
    exit(1);
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$nosession = true;
chdir(dirname(__DIR__));
require dirname(__DIR__).'/includes/common.php';

const MERCHANT = 990001;
const INVITER = 990002;
const POOR = 990003;
const CH_NORMAL = 99001;
const CH_FEE = 99002;
const CH_DAYTOP = 99003;
const REG_EMAIL = 'ledger-regression@example.com';

function ledger_cleanup()
{
    global $DB;
    $uids = implode(',', [MERCHANT, INVITER, POOR]);
    $DB->exec("DELETE FROM pre_record WHERE uid IN ($uids) OR trade_no LIKE 'T9L%' OR trade_no LIKE 'LP99%'");
    $DB->exec("DELETE FROM pre_settle WHERE uid IN ($uids)");
    $DB->exec("DELETE FROM pre_refundorder WHERE trade_no LIKE 'T9L%'");
    $DB->exec("DELETE FROM pre_registration_completion WHERE trade_no LIKE 'LP99%'");
    $DB->exec("DELETE FROM pre_order WHERE trade_no LIKE 'T9L%' OR trade_no LIKE 'LP99%'");
    $DB->exec("DELETE FROM pre_user WHERE uid IN ($uids) OR email='".REG_EMAIL."'");
    $DB->exec('DELETE FROM pre_channel WHERE id IN ('.CH_NORMAL.','.CH_FEE.','.CH_DAYTOP.')');
    $DB->exec("DELETE FROM pre_cache WHERE k LIKE 'daytop9900%' OR k LIKE 'reg_LP99%'");
}

function ledger_money($uid)
{
    global $DB;
    return (float)$DB->getColumn('SELECT money FROM pre_user WHERE uid=:uid', [':uid'=>$uid]);
}

function ledger_records($tradeNo, $type = null)
{
    global $DB;
    $sql = 'SELECT count(*) FROM pre_record WHERE trade_no=:t';
    $params = [':t'=>$tradeNo];
    if ($type !== null) { $sql .= ' AND type=:ty'; $params[':ty'] = $type; }
    return (int)$DB->getColumn($sql, $params);
}

function ledger_order($tradeNo)
{
    global $DB;
    return $DB->getRow('SELECT A.*,B.name typename,B.showname typeshowname FROM pre_order A LEFT JOIN pre_type B ON A.type=B.id WHERE trade_no=:t', [':t'=>$tradeNo]);
}

function ledger_new_order($tradeNo, $uid, $channelId, $tid = 0, $money = 100, $getmoney = 97)
{
    global $DB;
    $DB->exec('DELETE FROM pre_order WHERE trade_no=:t', [':t'=>$tradeNo]);
    $DB->insert('order', ['trade_no'=>$tradeNo, 'out_trade_no'=>'O'.$tradeNo, 'uid'=>$uid, 'tid'=>$tid, 'type'=>1, 'channel'=>$channelId, 'name'=>'回归测试', 'money'=>$money, 'realmoney'=>$money, 'getmoney'=>$getmoney, 'notify_url'=>'', 'return_url'=>'', 'addtime'=>'NOW()', 'status'=>0]);
    return ledger_order($tradeNo);
}

function ledger_pay($tradeNo, $apiTradeNo)
{
    global $channel;
    $order = ledger_order($tradeNo);
    $channel = \lib\Channel::get($order['channel']);
    \lib\Payment::processOrder(true, $order, $apiTradeNo, 'buyer');
}

// 并发子进程
$mode = $argv[1] ?? 'main';
if ($mode === 'child-pay') { ledger_pay($argv[2], 'RACE'.getmypid()); exit(0); }
if ($mode === 'child-freeze') { echo \lib\Order::freeze($argv[2])['code'], "\n"; exit(0); }
if ($mode === 'child-deduct') {
    $id = deductUserMoneyAndInsert(POOR, (float)$argv[2], '手动提现', 0, 'settle', ['uid'=>POOR, 'type'=>1, 'account'=>'a', 'username'=>'b', 'money'=>$argv[2], 'realmoney'=>$argv[2], 'addtime'=>'NOW()', 'status'=>0]);
    echo $id === false ? "rejected\n" : "ok\n";
    exit(0);
}

function ledger_parallel($n, array $args)
{
    $procs = [];
    for ($i = 0; $i < $n; $i++) {
        $cmd = array_merge([PHP_BINARY, __FILE__], $args);
        $procs[] = proc_open($cmd, [1=>['pipe','w'], 2=>['pipe','w']], $pipes[$i]);
    }
    $out = [];
    foreach ($procs as $i => $proc) {
        $out[] = trim(stream_get_contents($pipes[$i][1]));
        $err = trim(stream_get_contents($pipes[$i][2]));
        if ($err !== '') fwrite(STDERR, $err."\n");
        proc_close($proc);
    }
    return $out;
}

$failed = 0;
function ledger_check($cond, $label)
{
    global $failed;
    echo ($cond ? 'PASS ' : 'FAIL ').$label."\n";
    if (!$cond) $failed++;
}

ledger_cleanup();
try {
    $DB->insert('user', ['uid'=>MERCHANT, 'key'=>random(32), 'money'=>'1000.00', 'addtime'=>'NOW()', 'pay'=>1, 'settle'=>1, 'status'=>1, 'upid'=>0]);
    $DB->insert('user', ['uid'=>INVITER, 'key'=>random(32), 'money'=>'0.00', 'addtime'=>'NOW()', 'pay'=>1, 'settle'=>1, 'status'=>1]);
    $DB->insert('user', ['uid'=>POOR, 'key'=>random(32), 'money'=>'50.00', 'addtime'=>'NOW()', 'pay'=>1, 'settle'=>1, 'status'=>1]);
    $DB->insert('channel', ['id'=>CH_NORMAL, 'type'=>1, 'plugin'=>'alipay', 'name'=>'回归-普通', 'rate'=>97, 'mode'=>0, 'daytop'=>0, 'status'=>1]);
    $DB->insert('channel', ['id'=>CH_FEE, 'type'=>1, 'plugin'=>'alipay', 'name'=>'回归-扣费', 'rate'=>97, 'mode'=>1, 'daytop'=>0, 'status'=>1]);
    $DB->insert('channel', ['id'=>CH_DAYTOP, 'type'=>1, 'plugin'=>'alipay', 'name'=>'回归-限额', 'rate'=>97, 'mode'=>0, 'daytop'=>150, 'daystatus'=>0, 'status'=>1]);

    // 支付回调：改状态 + 入账 + 利润
    $stale = ledger_new_order('T9L0001', MERCHANT, CH_NORMAL);
    $m0 = ledger_money(MERCHANT);
    ledger_pay('T9L0001', 'API1');
    $row = ledger_order('T9L0001');
    ledger_check($row['status'] == 1 && $row['api_trade_no'] === 'API1' && $row['endtime'], '回调后订单为已支付');
    ledger_check(abs(ledger_money(MERCHANT) - $m0 - 97) < 0.001 && ledger_records('T9L0001', '订单收入') === 1, '商户入账 97');
    ledger_check((float)$row['profitmoney'] === 3.0, '利润 3.00');
    \lib\Payment::processOrder(true, $stale, 'API1', null);
    ledger_check(abs(ledger_money(MERCHANT) - $m0 - 97) < 0.001 && ledger_records('T9L0001') === 1, '用过期的订单数据重复回调不会重复入账');

    // 入账失败（商户不存在）：订单回滚为未支付，并抛异常让支付平台重发
    ledger_new_order('T9L0002', 999999999, CH_NORMAL);
    $threw = false;
    try { ledger_pay('T9L0002', 'API2'); } catch (\Throwable $e) { $threw = true; }
    ledger_check($threw && ledger_order('T9L0002')['status'] == 0, '入账失败时抛异常且订单保持未支付');
    ledger_check(!$DB->inTransaction(), '没有遗留未结束的事务');

    // 扣费模式
    ledger_new_order('T9L0003', MERCHANT, CH_FEE);
    $m0 = ledger_money(MERCHANT);
    ledger_pay('T9L0003', 'API3');
    ledger_check(abs($m0 - ledger_money(MERCHANT) - 3) < 0.001 && ledger_records('T9L0003', '订单服务费') === 1, '扣费模式扣 3 元服务费');

    // 邀请返现，不污染全局 $conf
    $DB->exec('UPDATE pre_user SET upid=:up WHERE uid=:uid', [':up'=>INVITER, ':uid'=>MERCHANT]);
    $conf['invite_open'] = 1;
    $conf['invite_rate'] = 2;
    $confBefore = $conf;
    ledger_new_order('T9L0004', MERCHANT, CH_NORMAL);
    ledger_pay('T9L0004', 'API4');
    ledger_check(abs(ledger_money(INVITER) - 2) < 0.001 && ledger_records('T9L0004', '邀请返现') === 1, '邀请人返现 2 元');
    ledger_check($conf === $confBefore, '全局 $conf 未被用户组配置覆盖');
    $DB->exec('UPDATE pre_user SET upid=0 WHERE uid=:uid', [':uid'=>MERCHANT]);

    // 通道单日限额
    ledger_new_order('T9L0005', MERCHANT, CH_DAYTOP);
    ledger_pay('T9L0005', 'API5');
    ledger_check($DB->getColumn('SELECT daystatus FROM pre_channel WHERE id=:id', [':id'=>CH_DAYTOP]) == 0, '单日累计 100 未达限额');
    ledger_new_order('T9L0006', MERCHANT, CH_DAYTOP);
    ledger_pay('T9L0006', 'API6');
    ledger_check((float)$DB->getColumn('SELECT v FROM pre_cache WHERE k=:k', [':k'=>'daytop'.CH_DAYTOP.date('Ymd')]) === 200.0
        && $DB->getColumn('SELECT daystatus FROM pre_channel WHERE id=:id', [':id'=>CH_DAYTOP]) == 1, '单日累计 200 后暂停通道');

    // 并发回调同一订单
    ledger_new_order('T9L0007', MERCHANT, CH_NORMAL);
    $m0 = ledger_money(MERCHANT);
    ledger_parallel(8, ['child-pay', 'T9L0007']);
    ledger_check(abs(ledger_money(MERCHANT) - $m0 - 97) < 0.001 && ledger_records('T9L0007') === 1, '8 个并发回调只入账一次');

    // 冻结 / 解冻
    $m0 = ledger_money(MERCHANT);
    $codes = ledger_parallel(6, ['child-freeze', 'T9L0007']);
    ledger_check(count(array_filter($codes, function ($c) { return $c === '0'; })) === 1 && abs($m0 - ledger_money(MERCHANT) - 97) < 0.001, '6 个并发冻结只成功一次');
    $r = \lib\Order::unfreeze('T9L0007');
    ledger_check($r['code'] == 0 && abs(ledger_money(MERCHANT) - $m0) < 0.001 && ledger_order('T9L0007')['status'] == 1, '解冻恢复余额和状态');

    // 退款：同一订单累计扣商户不超过到账金额
    $recordRefund = new ReflectionMethod('\lib\Order', 'recordRefund');
    $order = ledger_order('T9L0001');
    $m0 = ledger_money(MERCHANT);
    $d1 = $recordRefund->invoke(null, $order, 'R1', 'R1', 30, 30, 1);
    $d2 = $recordRefund->invoke(null, $order, 'R2', 'R2', 70, 70, 1);
    $d3 = $recordRefund->invoke(null, $order, 'R3', 'R3', 10, 10, 1);
    ledger_check($d1 == 30 && $d2 == 67 && $d3 == 0 && abs($m0 - ledger_money(MERCHANT) - 97) < 0.001, '部分退款扣 30+67+0，累计封顶 97');
    ledger_check((float)ledger_order('T9L0001')['refundmoney'] === 110.0, '订单累计退款金额按锁定后的值累加');
    $m0 = ledger_money(MERCHANT);
    $r = \lib\Order::refund('R4', 'T9L0003', 100, 0);
    ledger_check($r['code'] == 0 && $r['reducemoney'] == 0 && abs(ledger_money(MERCHANT) - $m0) < 0.001 && ledger_order('T9L0003')['status'] == 2, '扣费模式订单退款不扣商户余额');
    ledger_check(\lib\Order::refund('R5', 'T9L0003', 100, 0)['code'] == -1, '已退款订单不能再退');

    // 余额扣款
    ledger_check(changeUserMoney(POOR, 51, false, '测试', null, 0) === false && abs(ledger_money(POOR) - 50) < 0.001, '余额不足不扣款');
    ledger_check(changeUserMoney(999999999, 1, true, '测试') === false, '商户不存在返回 false');
    $outcomes = ledger_parallel(6, ['child-deduct', '20']);
    $okCount = count(array_filter($outcomes, function ($o) { return $o === 'ok'; }));
    ledger_check($okCount === 2 && abs(ledger_money(POOR) - 10) < 0.001 && (int)$DB->getColumn('SELECT count(*) FROM pre_settle WHERE uid=:u', [':u'=>POOR]) === 2, '6 个并发提现各 20，余额 50 只成功 2 笔');
    $threw = false;
    try { deductUserMoneyAndInsert(POOR, 1, '手动提现', 0, 'settle', ['no_such_column'=>1]); } catch (\Throwable $e) { $threw = true; }
    ledger_check($threw && abs(ledger_money(POOR) - 10) < 0.001, '结算单写入失败时扣款回滚');
    ledger_check(!$DB->inTransaction(), '没有遗留未结束的事务');

    // 付费注册：入账提交后开户，重发回调不重复开户
    $tradeNo = 'LP9900000000000000001';
    ledger_new_order($tradeNo, MERCHANT, CH_NORMAL, 1, 10, 9.5);
    $CACHE->save('reg_'.$tradeNo, serialize(['verifytype'=>0, 'email'=>REG_EMAIL, 'phone'=>'', 'pwd'=>'abc12345', 'upid'=>0]), 3600);
    $m0 = ledger_money(MERCHANT);
    ledger_pay($tradeNo, 'REG1');
    ledger_pay($tradeNo, 'REG1');
    ledger_check((int)$DB->getColumn('SELECT count(*) FROM pre_user WHERE email=:e', [':e'=>REG_EMAIL]) === 1 && abs(ledger_money(MERCHANT) - $m0 - 9.5) < 0.001, '付费注册开户一次、入账一次');
} finally {
    ledger_cleanup();
}

echo $failed ? "ledger regression: {$failed} failed\n" : "ledger regression: ok\n";
exit($failed ? 1 : 0);

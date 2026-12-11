<?php
namespace lib\Complain;

class CommUtil
{
    public static $plugins = ['alipay','alipaysl','alipayd','wxpayn','wxpaynp','huifu','kuaiqian','huolian','yeepay','epayn','dinpay','fuiou2','passpay'];

    public static function syncFailure($error, $fetched, $inserted, $updated, $unchanged, $skipped){
        return [
            'code'=>-1,
            'msg'=>'投诉同步中断，请按诊断编号排查',
            'error'=>$error,
            'partial'=>($inserted + $updated) > 0,
            'counts'=>[
                'fetched'=>$fetched,
                'inserted'=>$inserted,
                'updated'=>$updated,
                'unchanged'=>$unchanged,
                'skipped_unmatched'=>$skipped,
                'failed'=>1
            ]
        ];
    }

    public static function supports($channel, $source = 0){
        if(!is_array($channel) || !isset($channel['plugin'], $channel['type'])) return false;
        $plugin = $channel['plugin'];
        $type = intval($channel['type']);
        if(in_array($plugin, ['alipay','alipaysl','alipayd'], true)) return $type === 1 && in_array($source, [0,1], true);
        if($source !== 0) return false;
        if(in_array($plugin, ['kuaiqian','yeepay','epayn'], true)) return in_array($type, [1,2], true);
        if(in_array($plugin, ['wxpayn','wxpaynp','huifu','huolian','dinpay','fuiou2','passpay'], true)) return $type === 2;
        return false;
    }

    public static function getModel($channel){
        if(!$channel) return false;
        $channel['source'] = $channel['source'] ?? 0;
        if($channel['plugin'] == 'alipay' || $channel['plugin'] == 'alipaysl' || $channel['plugin'] == 'alipayd'){
            if($channel['source'] == 1){
                return new AlipayRisk($channel);
            }else{
                return new Alipay($channel);
            }
        }elseif($channel['plugin'] == 'wxpayn' || $channel['plugin'] == 'wxpaynp'){
            return new Wxpay($channel);
        }elseif($channel['plugin'] == 'huifu' && $channel['type']==2){
            return new HuifuWxpay($channel);
        }elseif($channel['plugin'] == 'kuaiqian' && $channel['type']==2){
            return new KuaiqianWxpay($channel);
        }elseif($channel['plugin'] == 'kuaiqian' && $channel['type']==1){
            return new KuaiqianAlipay($channel);
        }elseif($channel['plugin'] == 'huolian' && $channel['type']==2){
            return new HuolianWxpay($channel);
        }elseif($channel['plugin'] == 'yeepay' && $channel['type']==1){
            return new YeepayAlipay($channel);
        }elseif($channel['plugin'] == 'yeepay' && $channel['type']==2){
            return new YeepayWxpay($channel);
        }elseif($channel['plugin'] == 'epayn' && $channel['type']==1){
            return new EpayAlipay($channel);
        }elseif($channel['plugin'] == 'epayn' && $channel['type']==2){
            return new EpayWxpay($channel);
        }elseif($channel['plugin'] == 'dinpay' && $channel['type']==2){
            return new DinpayWxpay($channel);
        }elseif($channel['plugin'] == 'fuiou2' && $channel['type']==2){
            return new FuiouWxpay($channel);
        }elseif($channel['plugin'] == 'passpay' && $channel['type']==2){
            return new PasspayWxpay($channel);
        }
        return false;
    }

    public static function getChannel($row){
        global $DB;
        $channel = \lib\Channel::get($row['channel']);
        if(!$channel) return false;
        if($row['subchannel'] > 0){
            $channel = \lib\Channel::getSub($row['subchannel']);
        }
        elseif($channel['plugin'] == 'alipaysl' && substr($channel['appmchid'],0,1)=='['){
            $channelinfo = $DB->findColumn('user','channelinfo',['uid'=>$row['uid']]);
            if($channelinfo){
                $channel = \lib\Channel::get($row['channel'], $channelinfo);
            }
        }
        return $channel;
    }

    public static function autoHandle($trade_no, $status){
        global $DB, $conf;
        if(empty($trade_no)) return;
        if(class_exists('\\lib\\Defense\\Runtime'))\lib\Defense\Runtime::complaintsForTrade($trade_no);

        //自动冻结订单
        if($conf['complain_freeze_order']==1){
            if($status < 2){ //冻结订单
                \lib\Order::freeze($trade_no);
            }elseif($status == 2){ //解冻订单
                \lib\Order::unfreeze($trade_no);
            }
        }

        //自动拉黑支付账号
        $order = $DB->find('order', 'buyer,realmoney,status,ip', ['trade_no'=>$trade_no]);
        if(!$order) return;
        if($status < 2 && $conf['complain_auto_black'] == 1 && !empty($order['buyer'])){
            if(!$DB->getRow("select * from pre_blacklist where type=:type and content=:content limit 1", [':type'=>0, ':content'=>$order['buyer']])){
                $DB->insert('blacklist', ['type'=>0, 'content'=>$order['buyer'], 'addtime'=>'NOW()', 'remark'=>'投诉自动拉黑']);
                //$DB->insert('blacklist', ['type'=>1, 'content'=>$order['ip'], 'addtime'=>'NOW()', 'remark'=>'投诉自动拉黑']);
            }
        }

        //自动退款
        if($status == 0 && $conf['complain_auto_refund'] == 1 && (empty($conf['complain_auto_refund_money']) || $conf['complain_auto_refund_money']>=$order['realmoney']) && ($order['status'] == 1 || $order['status'] == 3)){
            $params = ['trade_no'=>$trade_no, 'money'=>$order['realmoney'], 'key'=>md5($trade_no.SYS_KEY.$trade_no)];
            get_curl($conf['localurl'].'api.php?act=refundapi', http_build_query($params));
            //\lib\Order::refund($trade_no, $order['realmoney'], 1);
        }
    }

    public static function sendmsg($msgtype, $thirdid){
        global $DB, $conf;
        $row = $DB->getRow("SELECT A.id,A.uid,A.trade_no,A.title,A.content,A.addtime,B.name ordername,B.money FROM pre_complain A LEFT JOIN pre_order B ON A.trade_no=B.trade_no WHERE thirdid=:thirdid", [':thirdid'=>$thirdid]);
        if (!$row) return;
        if (!empty($conf['telegram_complaint_events_since']) && !empty($conf['telegram_notice']) && $row['uid'] > 0) {
            try {
                NoticeHistory::request((int)$row['id']);
            } catch (\Throwable $e) {
                error_log('Complaint history check deferred for '.(int)$row['id']);
            }
        }
        \lib\MsgNotice::send('complain', $row['uid'], ['trade_no'=>$row['trade_no'], 'title'=>$row['title'], 'content'=>$row['content'], 'type'=>$msgtype, 'name'=>$row['ordername'], 'money'=>$row['money'], 'time'=>$row['addtime']]);
    }
}

<?php
namespace lib;

class Order
{
    public static function freeze($trade_no){
        global $DB;
        $row = $DB->find('order', 'uid,getmoney,status', ['trade_no'=>$trade_no]);
        if(!$row)
            return ['code'=>-1, 'msg'=>'当前订单不存在！'];
        if($row['status']!=1)
            return ['code'=>-1, 'msg'=>'只支持冻结已支付状态的订单'];
        if($row['getmoney']>0 && !self::switchStatusWithMoney($trade_no, 1, 3, $row['uid'], $row['getmoney'], false, '订单冻结')){
            return ['code'=>-1, 'msg'=>'冻结失败，订单状态可能已变化，请刷新后重试'];
        }
        return ['code'=>0, 'msg'=>'已成功从UID:'.$row['uid'].'冻结'.$row['getmoney'].'元余额'];
    }

    public static function unfreeze($trade_no){
        global $DB;
        $row = $DB->find('order', 'uid,getmoney,status', ['trade_no'=>$trade_no]);
        if(!$row)
            return ['code'=>-1, 'msg'=>'当前订单不存在！'];
        if($row['status']!=3)
            return ['code'=>-1, 'msg'=>'只支持解冻已冻结状态的订单'];
        if($row['getmoney']>0 && !self::switchStatusWithMoney($trade_no, 3, 1, $row['uid'], $row['getmoney'], true, '订单解冻')){
            return ['code'=>-1, 'msg'=>'解冻失败，订单状态可能已变化，请刷新后重试'];
        }
        return ['code'=>0, 'msg'=>'已成功为UID:'.$row['uid'].'恢复'.$row['getmoney'].'元余额'];
    }

    // 订单状态从 $from 改为 $to，同时变更商户余额；在一个事务里完成，并发请求只有一个会成功
    private static function switchStatusWithMoney($trade_no, $from, $to, $uid, $money, $add, $type){
        global $DB;
        if(!$DB->beginTransaction()) return false;
        try{
            $stmt = $DB->query('UPDATE pre_order SET status=:to WHERE trade_no=:trade_no AND status=:from', [':to'=>$to, ':trade_no'=>$trade_no, ':from'=>$from]);
            if($stmt === false || $stmt->rowCount() !== 1){
                $DB->rollBack();
                return false;
            }
            changeUserMoney($uid, $money, $add, $type, $trade_no);
            if(!$DB->commit()) throw new \RuntimeException('事务提交失败');
        }catch(\Throwable $e){
            try{ $DB->rollBack(); }catch(\Throwable $ignored){}
            error_log('order_status_money_failed trade_no='.$trade_no.' type='.$type.' '.$e->getMessage());
            return false;
        }
        invalidateListReadCache('payment', $uid);
        invalidateListReadCache('ledger', $uid);
        return true;
    }

    public static function refund_info($trade_no, $api = 0, $uid = 0){
        global $DB;
        $where = ['trade_no'=>$trade_no];
        if($uid > 0) $where['uid'] = $uid;
        $order = $DB->find('order', '*', $where);
        if(!$order)
            return ['code'=>-1, 'msg'=>'当前订单不存在！'];
        if(!in_array($order['status'], [1,2,3]))
            return ['code'=>-1, 'msg'=>'该订单状态不支持退款！'];
        if($order['status'] == 2 && empty($order['refundmoney'])) return ['code'=>-1, 'msg'=>'该订单已退款！'];
        if($order['refundmoney'] > 0 && $order['refundmoney'] >= $order['realmoney']) return ['code'=>-1, 'msg'=>'该订单已全额退款！'];
        $money = !empty($order['refundmoney']) ? round($order['realmoney'] - $order['refundmoney'], 2) : $order['realmoney'];

        if($api==1){
            if(!$order['api_trade_no']) return ['code'=>-1, 'msg'=>'接口订单号不存在'];
            $channel = \lib\Channel::get($order['channel']);
            if(!$channel) return ['code'=>-1, 'msg'=>'当前支付通道信息不存在'];
            if(\lib\Plugin::isrefund($channel['plugin'])==false){
                return ['code'=>-1, 'msg'=>'当前支付通道不支持API退款'];
            }
        }

        return ['code'=>0, 'money'=>$money];
    }

    public static function refund($refund_no, $trade_no, $money, $api = 0, $uid = 0, $out_refund_no = null){
        global $DB, $order;

        $where = ['trade_no'=>$trade_no];
        if($uid > 0) $where['uid'] = $uid;
        $order = $DB->find('order', '*', $where);
        if(!$order)
            return ['code'=>-1, 'msg'=>'当前订单不存在！'];
        if(!in_array($order['status'], [1,2,3]))
            return ['code'=>-1, 'msg'=>'该订单状态不支持退款！'];
        if($money>$order['realmoney']) return ['code'=>-1, 'msg'=>'退款金额不能大于订单金额'];
        if(!$order['api_trade_no']) return ['code'=>-1, 'msg'=>'接口订单号不存在'];
        if($order['status'] == 2 && empty($order['refundmoney'])) return ['code'=>-1, 'msg'=>'该订单已退款！'];
        if($order['refundmoney'] > 0 && $order['refundmoney'] >= $order['realmoney']) return ['code'=>-1, 'msg'=>'该订单已全额退款！'];
        if($order['refundmoney'] > 0 && $money > round($order['realmoney'] - $order['refundmoney'], 2)) return ['code'=>-1, 'msg'=>'退款金额不能超过该订单剩余可退款金额！'];

        if(!$out_refund_no) $out_refund_no = $refund_no;

        $mode = $DB->findColumn('channel', 'mode', ['id'=>$order['channel']]);
        if($order['status'] == 3 || $mode == 1){
            $reducemoney = 0;
        }elseif($money == $order['money'] || $money >= $order['getmoney']){
            $reducemoney = $order['getmoney'];
        }else{
            $reducemoney = $money;
        }

        if($uid > 0 && $reducemoney > 0){
            $usermoney = $DB->findColumn('user', 'money', ['uid'=>$uid]);
            if($reducemoney > $usermoney){
                return ['code'=>-1, 'msg'=>'商户余额不足，请先充值'];
            }
        }

        if($api == 1){
            $message = null;
            if(!\lib\Plugin::refund($refund_no, $trade_no, $money, $message)){
                return ['code'=>-1, 'msg'=>'退款失败：'.$message];
            }
        }
        try{
            $reducemoney = self::recordRefund($order, $refund_no, $out_refund_no, $money, $reducemoney, $api);
        }catch(\Throwable $e){
            error_log('refund_record_failed trade_no='.$trade_no.' refund_no='.$refund_no.' '.$e->getMessage());
            return ['code'=>-1, 'msg'=>($api == 1 ? '支付平台已退款，但' : '').'退款记账失败，请联系管理员核对'];
        }

        return ['code'=>0, 'refund_no'=>$refund_no, 'out_refund_no'=>$out_refund_no, 'trade_no'=>$trade_no, 'out_trade_no'=>$order['out_trade_no'], 'uid'=>$order['uid'], 'money'=>$money, 'reducemoney'=>$reducemoney];
    }

    /**
     * 退款记账：扣商户余额、改订单状态、写退款单，在一个事务里并锁定订单行，同一订单的并发退款会排队。
     * 同一订单累计从商户扣回的金额不超过商户当初到账的金额（getmoney），部分退款可多次扣，重复退款不会多扣。
     * 返回实际扣商户的金额。
     */
    private static function recordRefund($order, $refund_no, $out_refund_no, $money, $reducemoney, $api){
        global $DB;
        $trade_no = $order['trade_no'];
        if(!$DB->beginTransaction()) throw new \RuntimeException('无法开始退款事务');
        try{
            $locked = $DB->getRow('SELECT refundmoney FROM pre_order WHERE trade_no=:trade_no LIMIT 1 FOR UPDATE', [':trade_no'=>$trade_no]);
            if(!$locked) throw new \RuntimeException('订单不存在');
            if($reducemoney > 0){
                $deducted = (float)$DB->getColumn("SELECT IFNULL(SUM(money),0) FROM pre_record WHERE type='订单退款' AND trade_no=:trade_no", [':trade_no'=>$trade_no]);
                $reducemoney = max(0, min(round((float)$reducemoney, 2), round($order['getmoney'] - $deducted, 2)));
                changeUserMoney($order['uid'], $reducemoney, false, '订单退款', $trade_no);
            }
            if($api == 1){
                $refundmoney = round((float)$locked['refundmoney'] + $money, 2);
                if($DB->update('order', ['status'=>2, 'refundmoney'=>$refundmoney], ['trade_no'=>$trade_no]) === false) throw new \RuntimeException('订单退款状态更新失败');
                if($DB->insert('refundorder', ['refund_no'=>$refund_no, 'out_refund_no'=>$out_refund_no, 'trade_no'=>$trade_no, 'uid'=>$order['uid'], 'money'=>$money, 'reducemoney'=>$reducemoney, 'addtime'=>date('Y-m-d H:i:s'), 'endtime'=>date('Y-m-d H:i:s'), 'status'=>1]) === false){
                    throw new \RuntimeException('退款单写入失败');
                }
            }else{
                if($DB->update('order', ['status'=>2], ['trade_no'=>$trade_no]) === false) throw new \RuntimeException('订单退款状态更新失败');
            }
            if(!$DB->commit()) throw new \RuntimeException('退款事务提交失败');
        }catch(\Throwable $e){
            try{ $DB->rollBack(); }catch(\Throwable $ignored){}
            throw $e;
        }
        invalidateListReadCache('payment', $order['uid']);
        invalidateListReadCache('ledger', $order['uid']);
        return $reducemoney;
    }
}

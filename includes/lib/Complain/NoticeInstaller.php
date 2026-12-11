<?php
namespace lib\Complain;

/** Run once from CLI after the complaint and Telegram addons have been installed. */
final class NoticeInstaller
{
    public static function install($db): void
    {
        $engines = $db->getColumn("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
            AND TABLE_NAME IN ('pre_complain','pre_order','pre_telegram_bind','pre_telegram_notify_queue') AND ENGINE='InnoDB'");
        if ((int)$engines !== 4) throw new \RuntimeException('Complaint, order, binding and queue tables must exist and use InnoDB');
        // Inspect the dependencies before enabling any capture trigger.
        foreach ([
            'SELECT id,status,trade_no,uid,edittime FROM pre_complain LIMIT 0',
            'SELECT trade_no,uid,out_trade_no,money FROM pre_order LIMIT 0',
            'SELECT id,uid,chat_id,status,notify_complain FROM pre_telegram_bind LIMIT 0',
            'SELECT dedupe_key,next_attempt,sendstarttime FROM pre_telegram_notify_queue LIMIT 0',
        ] as $sql) {
            $stmt = $db->query($sql);
            if ($stmt === false) throw new \RuntimeException('Complaint or Telegram schema is not ready');
            $stmt->closeCursor();
        }

        if (!$db->getRow("SHOW COLUMNS FROM pre_telegram_bind LIKE 'complain_since'")) {
            self::execute($db, "ALTER TABLE pre_telegram_bind ADD complain_since DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)");
        }
        self::execute($db, "CREATE TABLE IF NOT EXISTS pre_complain_notice_reply (
            complaint_id INT UNSIGNED NOT NULL, fingerprint CHAR(64) CHARACTER SET ascii NOT NULL,
            occurred_at DATETIME NOT NULL, PRIMARY KEY (complaint_id,fingerprint)
        ) ENGINE=InnoDB");
        self::execute($db, "CREATE TABLE IF NOT EXISTS pre_complain_notice_pending (
            complaint_id INT UNSIGNED NOT NULL PRIMARY KEY, requested_at DATETIME(6) NOT NULL,
            next_attempt DATETIME NOT NULL, KEY due (next_attempt)
        ) ENGINE=InnoDB");

        self::trigger($db, 'pre_complain_binding_epoch', "BEFORE UPDATE ON pre_telegram_bind FOR EACH ROW
            SET NEW.complain_since=IF(OLD.uid<>NEW.uid OR OLD.status<>NEW.status OR OLD.chat_id<>NEW.chat_id
                OR OLD.notify_complain<>NEW.notify_complain,CURRENT_TIMESTAMP(6),OLD.complain_since)");
        self::trigger($db, 'pre_complain_notice_insert', 'AFTER INSERT ON pre_complain FOR EACH ROW '.
            self::enqueue('NEW', 'created', 'NULL', 'NEW.addtime', 'pre_order o', '1=1'));
        self::trigger($db, 'pre_complain_notice_status', 'AFTER UPDATE ON pre_complain FOR EACH ROW '.
            self::enqueue('NEW', 'status', 'OLD.status', 'NOW(6)', 'pre_order o',
                'OLD.status<>NEW.status AND OLD.uid=NEW.uid AND OLD.trade_no=NEW.trade_no
                 AND (OLD.edittime IS NULL OR NEW.edittime IS NULL OR NEW.edittime>=OLD.edittime)'));
        self::trigger($db, 'pre_complain_notice_message', 'AFTER INSERT ON pre_complain_notice_reply FOR EACH ROW '.
            self::enqueue('c', 'reply', 'NULL', 'NEW.occurred_at', 'pre_complain c JOIN pre_order o ON o.trade_no=c.trade_no', 'c.id=NEW.complaint_id'));
        // Older permissive databases silently stored only the first 32 characters.
        foreach (['telegram_complaint_history_cursor'=>'tg_complaint_history_cursor',
                  'telegram_complaint_events_installed'=>'tg_complaint_installed'] as $old => $short) {
            $truncated = substr($old, 0, 32);
            if (!$db->getRow("SELECT k FROM pre_config WHERE k='{$short}'")) {
                self::execute($db, "UPDATE pre_config SET k='{$short}' WHERE k IN ('{$old}','{$truncated}')
                    ORDER BY CHAR_LENGTH(k) DESC LIMIT 1");
            }
        }
        self::execute($db, "INSERT INTO pre_config (k,v) VALUES ('tg_complaint_installed','1')
            ON DUPLICATE KEY UPDATE v=VALUES(v)");
        // This is the cutover: pre-existing cases and upstream history do not produce a backlog.
        self::execute($db, "INSERT INTO pre_config (k,v) VALUES ('telegram_complaint_events_since',CURRENT_TIMESTAMP(6))
            ON DUPLICATE KEY UPDATE k=VALUES(k)");
    }

    private static function enqueue(string $c, string $kind, string $from, string $time, string $tables, string $when): string
    {
        // Part of the complaint/reply write transaction. Capture the eligible binding, never call Telegram here.
        // Historic messages have only second precision. At a consent boundary, avoid replaying an older message.
        $cutoff = $kind === 'reply' ? 'CAST(activation.v AS DATETIME(6))' : "DATE_FORMAT(activation.v,'%Y-%m-%d %H:%i:%s')";
        $bound = $kind === 'reply' ? 'b.complain_since' : "DATE_FORMAT(b.complain_since,'%Y-%m-%d %H:%i:%s')";
        return "INSERT INTO pre_telegram_notify_queue (uid,scene,param,status,retry_count,addtime,next_attempt)
            SELECT b.uid,'complaint_event',JSON_OBJECT('id',{$c}.id,'kind','{$kind}','from',{$from},'to',{$c}.status,
                'time',DATE_FORMAT({$time},'%Y-%m-%d %H:%i:%s'),'bind_id',b.id,'epoch',CAST(b.complain_since AS CHAR),
                'paytype',{$c}.paytype,'tail',RIGHT(o.out_trade_no,6),'money',o.money),0,0,NOW(),NOW()
            FROM {$tables} JOIN pre_telegram_bind b ON b.uid=o.uid AND b.status=1 AND b.notify_complain=1
            JOIN pre_config activation ON activation.k='telegram_complaint_events_since'
            JOIN pre_config enabled ON enabled.k='telegram_notice' AND enabled.v='1'
            WHERE o.trade_no={$c}.trade_no AND o.uid={$c}.uid AND o.uid>0 AND {$when}
                AND {$time}>={$cutoff} AND {$time}>={$bound}
                AND NOT EXISTS (SELECT 1 FROM pre_telegram_bind other WHERE other.uid=b.uid AND other.status=1 AND other.id<>b.id)";
    }

    private static function trigger($db, string $name, string $definition): void
    {
        if (!$db->getColumn("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME='{$name}'")) {
            self::execute($db, "CREATE TRIGGER {$name} {$definition}");
        }
    }

    private static function execute($db, string $sql): void
    {
        if ($db->exec($sql) === false) throw new \RuntimeException('Complaint notice installation failed: '.$db->error());
    }
}

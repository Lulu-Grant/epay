<?php
namespace lib\Complain;

interface HistorySource
{
    // Polling reads upstream history without applying status changes or running order actions.
    public function getNewInfo($id, bool $historyOnly = false);
}

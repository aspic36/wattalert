<?php

namespace App\Contracts;

use App\Models\AlertNotification;

interface NotificationSender
{
    public function send(AlertNotification $notification): bool;
}

<?php

namespace App\Helpers;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;

class NotificationHelper
{

    public static function createNotification($title, $subtitle = null, $img = 'avator.png', $color = 'default', $type = 'crm')
    {
        return Notification::create([
            'title' => $title,
            'subtitle' => $subtitle,
            'img' => $img,
            'color' => $color,
            'type' => $type
        ]);
    }

    public static function createAdminNotification($title, $subtitle = null, $img = 'avator.png', $color = 'default', $type = 'admin')
    {
        return Notification::create([
            'title' => $title,
            'subtitle' => $subtitle,
            'img' => $img,
            'color' => $color,
            'type' => $type
        ]);
    }

}

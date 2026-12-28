<?php

namespace App\Support;

use App\Models\Notice;
use App\Models\User;

/** إشعارات داخلية بسيطة */
class Notify
{
    public static function users(iterable $userIds, string $title, string $url): void
    {
        foreach ($userIds as $id) {
            Notice::create(['user_id' => $id, 'title' => $title, 'url' => $url]);
        }
    }

    public static function role(string $role, string $title, string $url): void
    {
        self::users(User::where('role', $role)->where('is_active', true)->pluck('id'), $title, $url);
    }
}

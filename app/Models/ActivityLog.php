<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const ACTIONS = ['created' => 'إضافة', 'updated' => 'تعديل', 'deleted' => 'حذف', 'login' => 'دخول'];

    protected $fillable = ['user_id', 'action', 'subject', 'subject_id', 'details', 'ip'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}

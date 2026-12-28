<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public const CATEGORIES = ['salaries' => 'رواتب', 'supplies' => 'مستلزمات', 'maintenance' => 'صيانة', 'utilities' => 'فواتير خدمية', 'rent' => 'إيجار', 'other' => 'أخرى'];

    protected $fillable = ['title', 'category', 'amount', 'spent_on', 'notes'];

    protected $casts = ['spent_on' => 'date:Y-m-d'];
}

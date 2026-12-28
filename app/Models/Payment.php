<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const METHODS = ['cash' => 'نقداً', 'card' => 'بطاقة', 'transfer' => 'تحويل'];

    protected $fillable = ['amount', 'method', 'received_by'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

}

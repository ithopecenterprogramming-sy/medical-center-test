<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicineBatch extends Model
{
    protected $fillable = ['batch_number', 'expiry_date', 'quantity'];

    protected $casts = ['expiry_date' => 'date:Y-m-d'];

    public function scopeUsable($query)
    {
        return $query->where('quantity', '>', 0)
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()));
    }
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

}

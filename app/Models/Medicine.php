<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    protected $fillable = ['name', 'unit', 'price', 'min_stock'];

    public function batches()
    {
        return $this->hasMany(MedicineBatch::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    /** يضيف العمود stock: الكمية الصالحة (غير منتهية الصلاحية) */
    public function scopeWithStock($query)
    {
        return $query->withSum(['batches as stock' => fn ($q) => $q->usable()], 'quantity');
    }

    public function usableStock(): int
    {
        return (int) $this->batches()->usable()->sum('quantity');
    }
}

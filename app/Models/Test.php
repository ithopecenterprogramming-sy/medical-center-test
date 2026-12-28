<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Test extends Model
{
    public const TYPES = ['lab' => 'تحليل مخبري', 'radiology' => 'صورة أشعة'];

    protected $fillable = ['type', 'name', 'price'];

    public function parameters()
    {
        return $this->hasMany(TestParameter::class);
    }
}

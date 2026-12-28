<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Clinic extends Model
{
    protected $fillable = ['department_id', 'name', 'location'];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}

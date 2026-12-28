<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorLeave extends Model
{
    protected $fillable = ['doctor_id', 'from_date', 'to_date', 'reason'];

    protected $casts = ['from_date' => 'date:Y-m-d', 'to_date' => 'date:Y-m-d'];

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

}

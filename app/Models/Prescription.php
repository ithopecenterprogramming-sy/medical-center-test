<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prescription extends Model
{
    protected $fillable = ['medicine', 'dosage', 'frequency', 'duration', 'instructions', 'medicine_id', 'quantity', 'dispensed_at', 'dispensed_by'];

    protected $casts = ['dispensed_at' => 'datetime'];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function drug()
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }
}

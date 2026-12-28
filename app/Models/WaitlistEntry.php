<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitlistEntry extends Model
{
    protected $fillable = ['patient_id', 'doctor_id', 'from_date', 'to_date', 'notes', 'status'];

    protected $casts = ['from_date' => 'date:Y-m-d', 'to_date' => 'date:Y-m-d'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /** المنتظرون المناسبون لطبيب في تاريخ */
    public function scopeMatching($query, int $doctorId, string $date)
    {
        return $query->where('status', 'waiting')->where('doctor_id', $doctorId)
            ->whereDate('from_date', '<=', $date)->whereDate('to_date', '>=', $date)->oldest('id');
    }

    /** عند حجز موعد للمنتظر يخرج من القائمة */
    public static function fulfil(Appointment $a): void
    {
        self::matching($a->doctor_id, $a->date->format('Y-m-d'))->where('patient_id', $a->patient_id)->update(['status' => 'booked']);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalReport extends Model
{
    public const TYPES = ['report' => 'تقرير طبي', 'sick_leave' => 'إجازة مرضية', 'referral' => 'إحالة'];

    protected $fillable = ['type', 'content', 'from_date', 'days'];

    protected $casts = ['from_date' => 'date:Y-m-d'];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

}

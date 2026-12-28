<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    public const STATUSES = [
        'pending' => 'طلب عن بعد',
        'booked' => 'محجوز',
        'waiting' => 'في الانتظار',
        'with_doctor' => 'لدى الطبيب',
        'completed' => 'منتهي',
        'cancelled' => 'ملغى',
        'no_show' => 'لم يحضر',
    ];

    protected $fillable = [
        'patient_id', 'doctor_id', 'clinic_id', 'date', 'time', 'slot_key', 'status', 'source', 'notes', 'arrived_at',
        'blood_pressure', 'temperature', 'pulse', 'weight', 'diagnosis', 'doctor_notes', 'queue_number', 'tracking_code',
        'visit_type', 'duration_minutes', 'rescheduled_at', 'reminded_at', 'confirmed_at', 'called_at', 'call_note', 'is_overbook',
    ];

    protected $casts = ['date' => 'date:Y-m-d', 'arrived_at' => 'datetime',
        'reminded_at' => 'datetime', 'rescheduled_at' => 'datetime', 'confirmed_at' => 'datetime', 'called_at' => 'datetime', 'is_overbook' => 'boolean'];

    public const VISIT_TYPES = ['short' => 'معاينة قصيرة', 'long' => 'زيارة طويلة (موعدان متتاليان)'];

    /** المريض لا يحجز مرتين عند الطبيب نفسه في اليوم، ولا عند طبيبين في الوقت نفسه */
    public static function conflictFor(int $patientId, int $doctorId, string $date, string $time, ?int $ignoreId = null): ?string
    {
        $same = self::where('patient_id', $patientId)->whereDate('date', $date)
            ->whereIn('status', ['pending', 'booked', 'waiting', 'with_doctor'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        if ($same->firstWhere('doctor_id', $doctorId)) {
            return 'للمريض موعد قائم لدى هذا الطبيب في اليوم نفسه.';
        }

        return $same->first(fn ($a) => $a->hhmm() === substr($time, 0, 5)) ? 'للمريض موعد آخر في الوقت نفسه.' : null;
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }

    public function orders()
    {
        return $this->hasMany(TestOrder::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function reports()
    {
        return $this->hasMany(MedicalReport::class);
    }

    /** يستطيع المريض الإلغاء قبل وقت الموعد فقط */
    public function cancellableByPatient(): bool
    {
        return in_array($this->status, ['pending', 'booked'], true)
            && $this->date->copy()->setTimeFromTimeString($this->time)->isFuture();
    }

    public function hhmm(): string
    {
        return substr($this->time, 0, 5);
    }
}

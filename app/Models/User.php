<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    public const ROLES = [
        'admin' => 'مدير النظام',
        'receptionist' => 'الاستقبال',
        'nurse' => 'التمريض',
        'doctor' => 'طبيب',
        'radiology_tech' => 'فني أشعة',
        'lab_tech' => 'فني مخبر',
        'pharmacist' => 'صيدلي',
        'accountant' => 'محاسب',
    ];

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'is_active', 'consultation_fee'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roleName(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function specialties()
    {
        return $this->belongsToMany(Specialty::class);
    }

    public function leaves()
    {
        return $this->hasMany(DoctorLeave::class, 'doctor_id');
    }

    public function schedules()
    {
        return $this->hasMany(DoctorSchedule::class, 'doctor_id');
    }

    /** هل لهذا الطبيب موعد (غير ملغى) مع المريض */
    public function treats(int $patientId): bool
    {
        return Appointment::where('doctor_id', $this->id)
            ->where('patient_id', $patientId)
            ->where('status', '!=', 'cancelled')
            ->exists();
    }

    public function scopeDoctors($query)
    {
        return $query->where('role', 'doctor')->where('is_active', true)->orderBy('name');
    }
}

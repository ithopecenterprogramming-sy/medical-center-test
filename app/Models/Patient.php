<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    public const GENDERS = ['male' => 'ذكر', 'female' => 'أنثى'];

    protected $fillable = ['name', 'phone', 'gender', 'birth_date', 'address',
        'blood_type', 'allergies', 'chronic_diseases', 'insurance_company_id', 'insurance_number'];

    public const BLOOD_TYPES = ['A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-', 'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-'];

    protected $casts = ['birth_date' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (Patient $patient) {
            $patient->name_key = Text::key($patient->name);
        });
    }

    public function insurer()
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }

    public function files()
    {
        return $this->hasMany(PatientFile::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}

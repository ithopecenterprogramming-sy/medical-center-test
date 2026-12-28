<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientFile extends Model
{
    protected $fillable = ['patient_id', 'title', 'path', 'uploaded_by'];
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

}

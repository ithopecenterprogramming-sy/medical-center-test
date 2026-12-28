<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestOrder extends Model
{
    public const STATUSES = ['pending' => 'بانتظار التنفيذ', 'in_progress' => 'قيد التنفيذ', 'completed' => 'مكتمل'];

    protected $fillable = ['test_id', 'notes', 'status', 'result', 'result_file', 'technician_id', 'completed_at'];

    protected $casts = ['completed_at' => 'datetime'];

    /** ملخص النتيجة: قيم المعايير والنص */
    public function summary(): string
    {
        if ($this->status !== 'completed') {
            return 'بانتظار النتيجة';
        }

        return $this->results->map(fn ($r) => "$r->name ".(float) $r->value." $r->unit")
            ->push($this->result)->filter()->join('، ');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function results()
    {
        return $this->hasMany(OrderResult::class);
    }

    public function test()
    {
        return $this->belongsTo(Test::class);
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public const STATUSES = ['unpaid' => 'غير مدفوعة', 'partial' => 'مدفوعة جزئياً', 'paid' => 'مدفوعة', 'cancelled' => 'ملغاة'];

    protected $fillable = ['patient_id', 'appointment_id', 'coverage_percent', 'insurance_company_id', 'discount', 'status', 'created_by'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function insurer()
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }

    /** الفواتير التي بقي عليها مبلغ */
    public function scopeOutstanding($query)
    {
        return $query->where('status', '!=', 'cancelled')->whereColumn('total', '>', 'paid');
    }

    public function due(): float
    {
        return $this->status === 'cancelled' ? 0.0 : round((float) $this->total - (float) $this->paid, 2);
    }

    /** إعادة حساب المجاميع والحالة من البنود والدفعات */
    public function recalculate(): void
    {
        $subtotal = round($this->items()->get()->sum(fn ($i) => $i->quantity * (float) $i->unit_price), 2);
        $discount = min((float) $this->discount, $subtotal);
        $insurance = round(($subtotal - $discount) * $this->coverage_percent / 100, 2);
        $total = round($subtotal - $discount - $insurance, 2);
        $paid = round((float) $this->payments()->sum('amount'), 2);

        $this->forceFill([
            'subtotal' => $subtotal,
            'discount' => $discount,
            'insurance_amount' => $insurance,
            'total' => $total,
            'paid' => $paid,
            'status' => $this->status === 'cancelled' ? 'cancelled'
                : ($paid >= $total && $subtotal > 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid')),
        ])->save();
    }
}

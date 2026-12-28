<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use Illuminate\Support\Facades\DB;

class Billing
{
    /** فاتورة جديدة تأخذ نسبة تغطية تأمين المريض */
    public static function open(Patient $patient, ?int $appointmentId = null): Invoice
    {
        $invoice = Invoice::create([
            'patient_id' => $patient->id,
            'appointment_id' => $appointmentId,
            'insurance_company_id' => $patient->insurer?->id,
            'coverage_percent' => $patient->insurer?->coverage_percent ?? 0,
            'created_by' => auth()->id(),
        ]);

        return $invoice->refresh();
    }

    /** الفاتورة القائمة للزيارة أو فاتورة جديدة */
    public static function forAppointment(Appointment $appointment): Invoice
    {
        return Invoice::where('appointment_id', $appointment->id)->where('status', '!=', 'cancelled')->latest('id')->first()
            ?? self::open($appointment->patient, $appointment->id);
    }

    /** يضيف الكشفية والتحاليل والصور التي لم تُفوتر بعد */
    public static function billVisit(Appointment $appointment): Invoice
    {
        return DB::transaction(function () use ($appointment) {
            $lines = [];
            if ((float) $appointment->doctor->consultation_fee > 0) {
                $lines["visit:$appointment->id"] = ["كشفية {$appointment->doctor->name}", $appointment->doctor->consultation_fee];
            }
            foreach ($appointment->orders()->with('test')->get() as $order) {
                if ((float) $order->test->price > 0) {
                    $lines["order:$order->id"] = [$order->test->name, $order->test->price];
                }
            }

            $billed = InvoiceItem::whereIn('source_key', array_keys($lines))->pluck('source_key')->all();
            $invoice = self::forAppointment($appointment);

            foreach ($lines as $key => [$description, $price]) {
                if (! in_array($key, $billed, true)) {
                    $invoice->items()->create(['description' => $description, 'unit_price' => $price, 'source_key' => $key]);
                }
            }
            $invoice->recalculate();

            return $invoice;
        });
    }
}

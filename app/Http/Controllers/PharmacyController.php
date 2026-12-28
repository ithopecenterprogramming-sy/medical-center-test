<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Prescription;
use App\Support\Billing;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyController extends Controller
{
    /** الوصفات بانتظار الصرف وتنبيهات المخزون */
    public function index()
    {
        $pending = Prescription::with('appointment.patient', 'appointment.doctor', 'drug')
            ->whereNotNull('medicine_id')->whereNull('dispensed_at')
            ->whereHas('appointment', fn ($q) => $q->where('status', 'completed'))
            ->oldest('id')->get()->groupBy('appointment_id');

        $low = Medicine::withStock()->orderBy('name')->get()->filter(fn ($m) => (int) $m->stock <= $m->min_stock);

        $expiring = MedicineBatch::with('medicine')
            ->where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', today()->addDays(90))
            ->orderBy('expiry_date')->get();

        return view('pharmacy.index', compact('pending', 'low', 'expiring'));
    }

    /** صرف دواء: الأقرب انتهاءً أولاً ثم إضافته للفاتورة */
    public function dispense(Request $request, Prescription $prescription)
    {
        DB::transaction(function () use ($request, $prescription) {
            $rx = Prescription::lockForUpdate()->findOrFail($prescription->id);
            abort_if($rx->dispensed_at || ! $rx->medicine_id, 422, 'لا يمكن صرف هذا الدواء.');
            abort_unless($rx->appointment->status === 'completed', 422, 'الزيارة لم تنته بعد.');

            $medicine = $rx->drug;
            $batches = $medicine->batches()->usable()
                ->orderByRaw('expiry_date is null')->orderBy('expiry_date')
                ->lockForUpdate()->get();

            if ($batches->sum('quantity') < $rx->quantity) {
                throw ValidationException::withMessages(['stock' => "الكمية غير كافية من {$medicine->name}."]);
            }

            $remaining = $rx->quantity;
            foreach ($batches as $batch) {
                $take = min($batch->quantity, $remaining);
                $batch->decrement('quantity', $take);
                if (! $remaining -= $take) {
                    break;
                }
            }

            $medicine->movements()->create(['quantity' => -$rx->quantity, 'reason' => "صرف وصفة #$rx->id", 'user_id' => $request->user()->id]);
            $rx->update(['dispensed_at' => now(), 'dispensed_by' => $request->user()->id]);

            if ((float) $medicine->price > 0) {
                $invoice = Billing::forAppointment($rx->appointment);
                $invoice->items()->create(['description' => $medicine->name, 'quantity' => $rx->quantity, 'unit_price' => $medicine->price, 'source_key' => "rx:$rx->id"]);
                $invoice->recalculate();
            }

            if ($medicine->usableStock() <= $medicine->min_stock) {
                Notify::role('pharmacist', "مخزون منخفض: {$medicine->name}", route('medicines.stock', $medicine->id, false));
            }
        });

        return back()->with('success', 'تم صرف الدواء.');
    }

    public function stock(Medicine $medicine)
    {
        $batches = $medicine->batches()->where('quantity', '>', 0)->orderByRaw('expiry_date is null')->orderBy('expiry_date')->get();
        $movements = $medicine->movements()->with('user')->latest('id')->limit(50)->get();

        return view('pharmacy.stock', compact('medicine', 'batches', 'movements'));
    }

    public function addBatch(Request $request, Medicine $medicine)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'between:1,1000000'],
            'batch_number' => ['nullable', 'string', 'max:50'],
            'expiry_date' => ['nullable', 'date_format:Y-m-d', 'after:today'],
        ]);

        DB::transaction(function () use ($medicine, $data, $request) {
            $medicine->batches()->create($data);
            $medicine->movements()->create(['quantity' => $data['quantity'], 'reason' => 'إدخال دفعة', 'user_id' => $request->user()->id]);
        });

        return back()->with('success', 'تمت إضافة الكمية.');
    }

    /** إتلاف دفعة (منتهية أو تالفة) */
    public function discard(Request $request, MedicineBatch $batch)
    {
        DB::transaction(function () use ($request, $batch) {
            $locked = MedicineBatch::lockForUpdate()->findOrFail($batch->id);
            abort_unless($locked->quantity > 0, 422);
            $locked->medicine->movements()->create(['quantity' => -$locked->quantity, 'reason' => 'إتلاف دفعة', 'user_id' => $request->user()->id]);
            $locked->update(['quantity' => 0]);
        });

        return back()->with('success', 'تم إتلاف الدفعة.');
    }
}

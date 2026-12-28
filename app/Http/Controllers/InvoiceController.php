<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Service;
use App\Support\Billing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([...array_keys(Invoice::STATUSES), 'due'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $invoices = Invoice::with('patient')
            ->when($filters['status'] ?? null, fn ($q, $v) => $v === 'due' ? $q->outstanding() : $q->where('status', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('id', ctype_digit(ltrim($v, '#')) ? (int) ltrim($v, '#') : 0)
                ->orWhereHas('patient', fn ($p) => $p->where(fn ($x) => $x->where('name', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")))))
            ->latest('id')->paginate(20)->withQueryString();

        $outstanding = Invoice::where('status', '!=', 'cancelled')->selectRaw('coalesce(sum(total - paid), 0) as due')->value('due');

        return view('invoices.index', compact('invoices', 'outstanding'));
    }

    /** فاتورة يدوية لمريض */
    public function store(Request $request)
    {
        $data = $request->validate(['patient_id' => ['required', 'integer', 'exists:patients,id']]);
        // لا تتكرر الفواتير الفارغة عند تكرار الضغط
        $invoice = Invoice::where('patient_id', $data['patient_id'])->whereNull('appointment_id')
            ->where('status', '!=', 'cancelled')->whereDoesntHave('items')->first()
            ?? Billing::open(Patient::findOrFail($data['patient_id']));
        if (! $invoice->wasRecentlyCreated) {
            // الفاتورة الفارغة المعاد استخدامها تأخذ تأمين المريض الحالي
            $insurer = $invoice->patient->insurer;
            $invoice->update(['insurance_company_id' => $insurer?->id, 'coverage_percent' => $insurer?->coverage_percent ?? 0]);
        }

        return redirect()->route('invoices.show', $invoice);
    }

    /** فوترة الزيارة: الكشفية والفحوصات */
    public function fromVisit(Appointment $appointment)
    {
        abort_unless(in_array($appointment->status, ['waiting', 'with_doctor', 'completed'], true), 422, 'لا يمكن فوترة موعد لم يحضر صاحبه.');

        return redirect()->route('invoices.show', Billing::billVisit($appointment));
    }

    public function show(Invoice $invoice)
    {
        $invoice->load('patient', 'items', 'payments.receiver', 'insurer');
        $services = Service::orderBy('name')->get();

        return view('invoices.show', compact('invoice', 'services'));
    }

    public function print(Invoice $invoice)
    {
        $invoice->load('patient', 'items', 'payments', 'insurer');

        return view('print.invoice', compact('invoice'));
    }

    public function addItem(Request $request, Invoice $invoice)
    {
        $this->ensureOpen($invoice);
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'quantity' => ['required', 'integer', 'between:1,1000'],
        ]);
        $service = Service::findOrFail($data['service_id']);
        $invoice->items()->create(['description' => $service->name, 'unit_price' => $service->price, 'quantity' => $data['quantity']]);
        $invoice->recalculate();

        return back()->with('success', 'تمت إضافة البند.');
    }

    public function removeItem(InvoiceItem $item)
    {
        $invoice = $item->invoice;
        $this->ensureOpen($invoice);
        abort_if($invoice->payments()->exists(), 422, 'لا يمكن حذف بند بعد استلام دفعة.');
        abort_if(str_starts_with((string) $item->source_key, 'rx:'), 422, 'بند دواء مصروف، لا يمكن حذفه.');
        $item->delete();
        $invoice->recalculate();

        return back()->with('success', 'تم حذف البند.');
    }

    public function discount(Request $request, Invoice $invoice)
    {
        $this->ensureOpen($invoice);
        abort_if($invoice->payments()->exists(), 422, 'لا يمكن تعديل الخصم بعد استلام دفعة.');
        $data = $request->validate(['discount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:'.$invoice->subtotal]]);
        $invoice->update($data);
        $invoice->recalculate();

        return back()->with('success', 'تم تطبيق الخصم.');
    }

    public function pay(Request $request, Invoice $invoice)
    {
        $this->ensureOpen($invoice);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
        ]);

        DB::transaction(function () use ($invoice, $data, $request) {
            $locked = Invoice::lockForUpdate()->findOrFail($invoice->id);
            abort_if(round((float) $data['amount'], 2) > $locked->due(), 422, 'المبلغ أكبر من المتبقي على الفاتورة.');
            $locked->payments()->create($data + ['received_by' => $request->user()->id]);
            $locked->recalculate();
        });

        return back()->with('success', 'تم تسجيل الدفعة.');
    }

    public function cancel(Invoice $invoice)
    {
        $this->ensureOpen($invoice);
        abort_if($invoice->payments()->exists(), 422, 'لا يمكن إلغاء فاتورة عليها دفعات.');
        abort_if($invoice->items()->where('source_key', 'like', 'rx:%')->exists(), 422, 'الفاتورة تحتوي أدوية مصروفة.');

        // تحرير البنود لتعود قابلة للفوترة
        $invoice->items()->update(['source_key' => null]);
        $invoice->update(['status' => 'cancelled']);

        return back()->with('success', 'تم إلغاء الفاتورة.');
    }

    private function ensureOpen(Invoice $invoice): void
    {
        abort_if($invoice->status === 'cancelled', 422, 'الفاتورة ملغاة.');
    }
}

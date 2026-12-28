<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\InvoiceItem;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\Test;
use App\Models\TestOrder;
use App\Support\Notify;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** قائمة اليوم، التمريض، وزيارة الطبيب */
class VisitController extends Controller
{
    public function queue(Request $request)
    {
        $user = $request->user();

        $appointments = Appointment::with('patient', 'doctor', 'clinic')
            ->whereDate('date', today())
            ->where('status', '!=', 'cancelled')
            ->when($user->role === 'doctor', fn ($q) => $q->where('doctor_id', $user->id))
            ->orderByRaw("case status when 'with_doctor' then 1 when 'waiting' then 2 when 'booked' then 3 when 'pending' then 4 else 5 end")
            ->orderBy('time')
            ->get();

        return view('visits.queue', compact('appointments'));
    }

    public function vitals(Appointment $appointment)
    {
        abort_unless(in_array($appointment->status, ['waiting', 'with_doctor'], true), 422, 'المريض ليس في الانتظار.');

        return view('visits.vitals', compact('appointment'));
    }

    public function saveVitals(Request $request, Appointment $appointment)
    {
        abort_unless(in_array($appointment->status, ['waiting', 'with_doctor'], true), 422, 'المريض ليس في الانتظار.');

        $appointment->update($request->validate([
            'blood_pressure' => ['nullable', 'string', 'max:20'],
            'temperature' => ['nullable', 'numeric', 'between:30,45'],
            'pulse' => ['nullable', 'integer', 'between:20,250'],
            'weight' => ['nullable', 'numeric', 'between:0.5,400'],
        ]));

        return redirect()->route('queue')->with('success', 'تم حفظ العلامات الحيوية.');
    }

    /** إدخال المريض من الانتظار إلى الطبيب */
    public function enter(Request $request, Appointment $appointment)
    {
        $this->ownVisit($request, $appointment);
        abort_unless($appointment->status === 'waiting', 422, 'المريض ليس في الانتظار.');
        $appointment->update(['status' => 'with_doctor']);

        return $request->user()->role === 'doctor'
            ? redirect()->route('visits.show', $appointment)
            : back()->with('success', 'تم إدخال المريض إلى الطبيب.');
    }

    public function show(Request $request, Appointment $appointment)
    {
        $this->ownVisit($request, $appointment);

        $appointment->load('patient', 'doctor', 'clinic', 'prescriptions', 'orders.test', 'orders.technician');

        $history = Appointment::with('doctor', 'prescriptions', 'orders.test', 'orders.results')
            ->where('patient_id', $appointment->patient_id)
            ->where('id', '!=', $appointment->id)
            ->where('status', 'completed')
            ->orderByDesc('date')
            ->get();

        $editable = $request->user()->role === 'doctor' && in_array($appointment->status, ['with_doctor', 'completed'], true);
        $tests = Test::orderBy('name')->get()->groupBy('type');

        $appointment->load('reports');
        $medicines = $editable ? Medicine::withStock()->orderBy('name')->get() : collect();

        return view('visits.show', compact('appointment', 'history', 'editable', 'tests', 'medicines'));
    }

    public function diagnose(Request $request, Appointment $appointment)
    {
        $this->editableVisit($request, $appointment);

        $appointment->update($request->validate([
            'diagnosis' => ['required', 'string', 'max:5000'],
            'doctor_notes' => ['nullable', 'string', 'max:5000'],
        ]));

        return back()->with('success', 'تم حفظ التشخيص.');
    }

    public function complete(Request $request, Appointment $appointment)
    {
        $this->editableVisit($request, $appointment);
        abort_unless($appointment->status === 'with_doctor', 422, 'الزيارة منتهية مسبقاً.');

        if (! $appointment->diagnosis) {
            return back()->with('error', 'احفظ التشخيص قبل إنهاء الزيارة.');
        }

        $appointment->update(['status' => 'completed']);

        if ($appointment->prescriptions()->whereNotNull('medicine_id')->whereNull('dispensed_at')->exists()) {
            Notify::role('pharmacist', "وصفة جديدة للمريض {$appointment->patient->name}", route('pharmacy.index', [], false));
        }
        Notify::role('receptionist', "انتهت زيارة {$appointment->patient->name} (المحاسبة)", route('patients.show', $appointment->patient_id, false));

        return redirect()->route('queue')->with('success', 'تم إنهاء الزيارة.');
    }

    public function addPrescription(Request $request, Appointment $appointment)
    {
        $this->editableVisit($request, $appointment);
        $data = $this->prescriptionData($request);
        if ($this->alreadyPrescribed($appointment, $data)) {
            return back()->with('error', 'الدواء مضاف إلى الوصفة مسبقاً.');
        }
        $appointment->prescriptions()->create($data);

        return back()->with('success', 'تمت إضافة الدواء.');
    }

    public function updatePrescription(Request $request, Prescription $prescription)
    {
        $this->editableVisit($request, Appointment::findOrFail($prescription->appointment_id));
        abort_if($prescription->dispensed_at, 422, 'لا يمكن تعديل دواء تم صرفه.');
        $data = $this->prescriptionData($request);
        if ($this->alreadyPrescribed($prescription->appointment, $data, $prescription->id)) {
            return back()->with('error', 'الدواء مضاف إلى الوصفة مسبقاً.');
        }
        $prescription->update($data);

        return back()->with('success', 'تم تعديل الدواء.');
    }

    public function deletePrescription(Request $request, Prescription $prescription)
    {
        $this->editableVisit($request, Appointment::findOrFail($prescription->appointment_id));
        abort_if($prescription->dispensed_at, 422, 'لا يمكن حذف دواء تم صرفه.');
        $prescription->delete();

        return back()->with('success', 'تم حذف الدواء.');
    }

    public function addOrder(Request $request, Appointment $appointment)
    {
        $this->editableVisit($request, $appointment);

        $data = $request->validate([
            'test_id' => ['required', 'integer', Rule::exists('tests', 'id')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($appointment->orders()->where('test_id', $data['test_id'])->where('status', '!=', 'completed')->exists()) {
            return back()->with('error', 'يوجد طلب قائم لهذا الفحص.');
        }
        $order = $appointment->orders()->create($data);
        Notify::role($order->test->type === 'lab' ? 'lab_tech' : 'radiology_tech',
            "طلب جديد: {$order->test->name}", route('orders.show', $order, false));

        return back()->with('success', 'تم إرسال الطلب.');
    }

    public function deleteOrder(Request $request, TestOrder $order)
    {
        $this->editableVisit($request, $order->appointment);
        abort_unless($order->status === 'pending', 422, 'لا يمكن حذف طلب بدأ تنفيذه.');
        abort_if(InvoiceItem::where('source_key', "order:$order->id")->exists(), 422, 'الطلب مدرج في فاتورة.');
        $order->delete();

        return back()->with('success', 'تم حذف الطلب.');
    }

    private function alreadyPrescribed(Appointment $appointment, array $data, ?int $ignoreId = null): bool
    {
        return $appointment->prescriptions()->get()->contains(
            fn ($p) => $p->id !== $ignoreId && Text::key($p->medicine) === Text::key($data['medicine'])
        );
    }

    private function prescriptionData(Request $request): array
    {
        $data = $request->validate([
            'medicine_id' => ['nullable', 'integer', 'exists:medicines,id'],
            'medicine' => ['required_without:medicine_id', 'nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'between:1,1000'],
            'dosage' => ['nullable', 'string', 'max:255'],
            'frequency' => ['nullable', 'string', 'max:255'],
            'duration' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:255'],
        ]);

        $data['medicine_id'] ??= null;
        $data['quantity'] ??= 1;
        if ($data['medicine_id']) {
            $data['medicine'] = Medicine::find($data['medicine_id'])->name;
        }

        return $data;
    }

    /** الطبيب لا يصل إلا إلى مرضاه */
    private function ownVisit(Request $request, Appointment $appointment): void
    {
        $user = $request->user();
        abort_if($user->role === 'doctor' && $appointment->doctor_id !== $user->id, 403);
    }

    private function editableVisit(Request $request, Appointment $appointment): void
    {
        $this->ownVisit($request, $appointment);
        abort_unless(in_array($appointment->status, ['with_doctor', 'completed'], true), 422, 'الزيارة لم تبدأ بعد.');
    }
}

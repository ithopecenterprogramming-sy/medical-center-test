<?php

namespace App\Http\Controllers;

use App\Models\TestOrder;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** طلبات المخبر والأشعة */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $type = $this->techType($request);

        $orders = TestOrder::with('test', 'appointment.patient', 'appointment.doctor')
            ->when($type, fn ($q) => $q->whereRelation('test', 'type', $type))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByRaw("case status when 'pending' then 1 when 'in_progress' then 2 else 3 end")
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, TestOrder $order)
    {
        $this->authorizeType($request, $order);
        $order->load('test.parameters', 'results', 'appointment.patient', 'appointment.doctor', 'technician');

        return view('orders.show', compact('order'));
    }

    public function start(Request $request, TestOrder $order)
    {
        $this->authorizeType($request, $order);
        abort_unless($order->status === 'pending', 422);
        $order->update(['status' => 'in_progress', 'technician_id' => $request->user()->id]);

        return redirect()->route('orders.show', $order)->with('success', 'تم استلام الطلب.');
    }

    public function result(Request $request, TestOrder $order)
    {
        $this->authorizeType($request, $order);

        $parameters = $order->test->parameters;

        $data = $request->validate([
            'values' => ['array'],
            'values.*' => ['nullable', 'numeric', 'between:-999999999,999999999'],
            'result' => [$parameters->isEmpty() ? 'required' : 'nullable', 'string', 'max:10000'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        $rows = $parameters
            ->filter(fn ($p) => isset($data['values'][$p->id]))
            ->map(fn ($p) => $p->only('name', 'unit', 'min_value', 'max_value') + ['value' => $data['values'][$p->id]]);

        if ($parameters->isNotEmpty() && $rows->isEmpty() && empty($data['result'])) {
            throw ValidationException::withMessages(['result' => 'أدخل قيم التحليل أو اكتب النتيجة.']);
        }

        if ($request->hasFile('file')) {
            $old = $order->result_file;
            $order->result_file = $request->file('file')->store('results', 'local');
            if ($old) {
                Storage::disk('local')->delete($old);
            }
        }

        if ($parameters->isNotEmpty()) {
            $order->results()->delete();
            $order->results()->createMany($rows->values()->all());
        }

        $order->fill([
            'result' => $data['result'] ?? null,
            'status' => 'completed',
            'technician_id' => $request->user()->id,
            'completed_at' => now(),
        ])->save();

        Notify::users([$order->appointment->doctor_id], "وصلت نتيجة {$order->test->name} للمريض {$order->appointment->patient->name}",
            route('visits.show', $order->appointment_id, false));

        return redirect()->route('orders.index')->with('success', 'تم إرسال النتيجة للطبيب.');
    }

    /** تقرير مطبوع */
    public function print(Request $request, TestOrder $order)
    {
        $user = $request->user();
        abort_if($user->role === 'doctor' && ! $user->treats($order->appointment->patient_id), 403);
        $this->authorizeType($request, $order);
        abort_unless($order->status === 'completed', 404);
        $order->load('test', 'results', 'appointment.patient', 'appointment.doctor', 'technician');

        return view('print.result', compact('order'));
    }

    /** المرفقات في مجلد خاص ولا تُعرض إلا للمخولين */
    public function file(Request $request, TestOrder $order)
    {
        $user = $request->user();
        // الطبيب يرى مرفقات مرضاه فقط (بما فيها السجل السابق)
        abort_if($user->role === 'doctor' && ! $user->treats($order->appointment->patient_id), 403);
        $this->authorizeType($request, $order);
        abort_unless($order->result_file && Storage::disk('local')->exists($order->result_file), 404);

        return Storage::disk('local')->response($order->result_file);
    }

    private function techType(Request $request): ?string
    {
        return ['lab_tech' => 'lab', 'radiology_tech' => 'radiology'][$request->user()->role] ?? null;
    }

    private function authorizeType(Request $request, TestOrder $order): void
    {
        $type = $this->techType($request);
        abort_if($type && $order->test->type !== $type, 403);
    }
}

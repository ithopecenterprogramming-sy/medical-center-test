<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\MedicalReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** التقارير الطبية والإجازات المرضية والإحالات، وطباعة الوصفة */
class MedicalReportController extends Controller
{
    public function store(Request $request, Appointment $appointment)
    {
        $this->own($request, $appointment);
        abort_unless(in_array($appointment->status, ['with_doctor', 'completed'], true), 422, 'الزيارة لم تبدأ بعد.');

        $appointment->reports()->create($request->validate([
            'type' => ['required', Rule::in(array_keys(MedicalReport::TYPES))],
            'content' => ['required', 'string', 'max:5000'],
            'from_date' => ['nullable', 'required_if:type,sick_leave', 'date_format:Y-m-d'],
            'days' => ['nullable', 'required_if:type,sick_leave', 'integer', 'between:1,365'],
        ]));

        return back()->with('success', 'تم حفظ التقرير.');
    }

    public function show(Request $request, MedicalReport $report)
    {
        $this->own($request, $report->appointment);
        $report->load('appointment.patient', 'appointment.doctor.specialties');

        return view('print.report', compact('report'));
    }

    public function destroy(Request $request, MedicalReport $report)
    {
        $this->own($request, $report->appointment);
        $report->delete();

        return back()->with('success', 'تم حذف التقرير.');
    }

    public function prescription(Request $request, Appointment $appointment)
    {
        $this->own($request, $appointment);
        $appointment->load('patient', 'doctor.specialties', 'prescriptions');

        return view('print.prescription', compact('appointment'));
    }

    private function own(Request $request, Appointment $appointment): void
    {
        $user = $request->user();
        abort_if($user->role === 'doctor' && $appointment->doctor_id !== $user->id, 403);
    }
}

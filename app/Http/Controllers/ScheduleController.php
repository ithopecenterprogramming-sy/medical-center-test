<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\DoctorSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $schedules = DoctorSchedule::with('doctor', 'clinic')
            ->when($request->user()->role === 'doctor', fn ($q) => $q->where('doctor_id', $request->user()->id))
            ->when($request->query('doctor_id'), fn ($q, $id) => $q->where('doctor_id', $id))
            ->orderBy('doctor_id')
            ->orderByRaw('(day_of_week + 1) % 7') // الأسبوع يبدأ بالسبت
            ->orderBy('start_time')
            ->paginate(30)
            ->withQueryString();

        $doctors = User::doctors()->get();

        return view('schedules.index', compact('schedules', 'doctors'));
    }

    public function create()
    {
        return $this->form(new DoctorSchedule(['slot_minutes' => 20]));
    }

    public function store(Request $request)
    {
        DoctorSchedule::create($this->validated($request));

        return redirect()->route('schedules.index')->with('success', 'تمت إضافة الدوام.');
    }

    public function edit(DoctorSchedule $schedule)
    {
        return $this->form($schedule);
    }

    public function update(Request $request, DoctorSchedule $schedule)
    {
        $schedule->update($this->validated($request, $schedule));

        return redirect()->route('schedules.index')->with('success', 'تم تعديل الدوام.');
    }

    public function destroy(DoctorSchedule $schedule)
    {
        $schedule->delete();

        return back()->with('success', 'تم حذف الدوام.');
    }

    private function form(DoctorSchedule $schedule)
    {
        return view('schedules.form', [
            'schedule' => $schedule,
            // يبقى طبيب الدوام في القائمة ولو كان حسابه موقوفاً
            'doctors' => User::where('role', 'doctor')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $schedule->doctor_id))
                ->orderBy('name')->get(),
            'clinics' => Clinic::orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?DoctorSchedule $schedule = null): array
    {
        $data = $request->validate([
            'doctor_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
            'clinic_id' => ['required', 'integer', 'exists:clinics,id'],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_minutes' => ['required', 'integer', 'between:5,120'],
        ]);
        $data['start_time'] .= ':00';
        $data['end_time'] .= ':00';

        // لا يتداخل دوام الطبيب نفسه، ولا يشغل طبيبان العيادة في الوقت نفسه
        $overlap = DoctorSchedule::where('day_of_week', $data['day_of_week'])
            ->when($schedule, fn ($q) => $q->where('id', '!=', $schedule->id))
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->where(fn ($q) => $q->where('doctor_id', $data['doctor_id'])->orWhere('clinic_id', $data['clinic_id']))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages(['start_time' => 'يوجد تداخل مع دوام آخر للطبيب أو للعيادة.']);
        }

        return $data;
    }
}

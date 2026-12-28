<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorLeave;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** إجازات الأطباء: تمنع الحجز خلالها */
class LeaveController extends Controller
{
    public function index()
    {
        $leaves = DoctorLeave::with('doctor')->orderByDesc('from_date')->paginate(20);
        $doctors = User::doctors()->get();

        return view('leaves.index', compact('leaves', 'doctors'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
            'from_date' => ['required', 'date_format:Y-m-d'],
            'to_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $overlap = DoctorLeave::where('doctor_id', $data['doctor_id'])
            ->whereDate('from_date', '<=', $data['to_date'])->whereDate('to_date', '>=', $data['from_date'])->exists();
        if ($overlap) {
            return back()->with('error', 'توجد إجازة متداخلة لهذا الطبيب.');
        }
        DoctorLeave::create($data);

        $affected = Appointment::where('doctor_id', $data['doctor_id'])
            ->whereDate('date', '>=', $data['from_date'])
            ->whereDate('date', '<=', $data['to_date'])
            ->whereIn('status', ['pending', 'booked'])
            ->count();

        return back()->with($affected ? 'error' : 'success',
            $affected ? "تمت إضافة الإجازة. يوجد $affected موعد خلالها يجب إعادة جدولتها." : 'تمت إضافة الإجازة.');
    }

    public function destroy(DoctorLeave $leave)
    {
        $leave->delete();

        return back()->with('success', 'تم حذف الإجازة.');
    }
}

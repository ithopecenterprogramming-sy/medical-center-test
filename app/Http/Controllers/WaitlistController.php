<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WaitlistController extends Controller
{
    public function index()
    {
        return view('waitlist.index', [
            'entries' => WaitlistEntry::with('patient', 'doctor')->where('status', 'waiting')->whereDate('to_date', '>=', today())->oldest('id')->paginate(30),
            'patients' => Patient::orderBy('name')->get(['id', 'name', 'phone']),
            'doctors' => User::doctors()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
            'from_date' => ['required', 'date_format:Y-m-d'],
            'to_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $exists = WaitlistEntry::where('status', 'waiting')->where('patient_id', $data['patient_id'])->where('doctor_id', $data['doctor_id'])
            ->whereDate('from_date', '<=', $data['to_date'])->whereDate('to_date', '>=', $data['from_date'])->exists();
        if ($exists) {
            return back()->with('error', 'المريض موجود في قائمة الانتظار لهذا الطبيب في فترة متداخلة.');
        }
        WaitlistEntry::create($data);

        return back()->with('success', 'تمت الإضافة إلى قائمة الانتظار.');
    }

    public function destroy(WaitlistEntry $entry)
    {
        $entry->delete();

        return back()->with('success', 'تم الحذف من القائمة.');
    }
}

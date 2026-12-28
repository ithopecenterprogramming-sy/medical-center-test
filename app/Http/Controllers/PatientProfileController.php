<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientFile;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * ملف المريض. الاستقبال يرى البيانات والمواعيد والفواتير،
 * والمعلومات السريرية للطبيب المعالج والتمريض والمدير فقط.
 */
class PatientProfileController extends Controller
{
    public function show(Request $request, Patient $patient)
    {
        $user = $request->user();
        $this->authorizePatient($request, $patient);

        $medical = $user->hasRole('admin', 'doctor', 'nurse');
        $financial = $user->hasRole('admin', 'receptionist', 'accountant');

        $patient->load('insurer', 'files');
        $appointments = $patient->appointments()
            ->with('doctor', 'clinic', 'prescriptions', 'orders.test', 'orders.results')
            ->orderByDesc('date')->orderByDesc('time')->get();
        $invoices = $financial ? $patient->invoices()->latest('id')->get() : collect();

        $vitals = $medical
            ? $appointments->filter(fn ($a) => $a->pulse || $a->weight)->sortBy('date')->values()
            : collect();

        return view('patients.show', compact('patient', 'appointments', 'invoices', 'vitals', 'medical', 'financial'));
    }

    /** بحث سريع من الشريط العلوي */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $user = $request->user();

        $patients = $q === '' ? collect() : Patient::query()
            ->where(fn ($w) => $w->where('name_key', 'like', '%'.Text::key($q).'%')
                ->orWhere('phone', 'like', '%'.Text::phone($q).'%'))
            ->when($user->role === 'doctor', fn ($query) => $query->whereHas('appointments',
                fn ($a) => $a->where('doctor_id', $user->id)->where('status', '!=', 'cancelled')))
            ->orderBy('name')->limit(50)->get();

        return view('patients.search', compact('patients', 'q'));
    }

    public function upload(Request $request, Patient $patient)
    {
        $this->authorizePatient($request, $patient);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        $patient->files()->create([
            'title' => $data['title'],
            'path' => $request->file('file')->store('patients', 'local'),
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'تم رفع الملف.');
    }

    public function download(Request $request, PatientFile $file)
    {
        $this->authorizePatient($request, $file->patient);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->response($file->path);
    }

    public function deleteFile(PatientFile $file)
    {
        Storage::disk('local')->delete($file->path);
        $file->delete();

        return back()->with('success', 'تم حذف الملف.');
    }

    private function authorizePatient(Request $request, Patient $patient): void
    {
        $user = $request->user();
        abort_if($user->role === 'doctor' && ! $user->treats($patient->id), 403);
    }
}

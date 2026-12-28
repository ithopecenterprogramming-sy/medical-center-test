<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('specialties')
            ->when($request->query('role'), fn ($q, $role) => $q->where('role', $role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return $this->form(new User(['is_active' => true]));
    }

    public function store(Request $request)
    {
        $this->save($request, new User);

        return redirect()->route('users.index')->with('success', 'تمت إضافة المستخدم.');
    }

    public function edit(User $user)
    {
        return $this->form($user);
    }

    public function update(Request $request, User $user)
    {
        $this->save($request, $user);

        $upcoming = $user->is_active ? 0 : Appointment::where('doctor_id', $user->id)->whereDate('date', '>=', today())
            ->whereIn('status', ['pending', 'booked'])->count();

        return redirect()->route('users.index')->with($upcoming ? 'error' : 'success',
            $upcoming ? "تم إيقاف الحساب. للطبيب $upcoming موعد قادم يجب نقله أو إلغاؤه." : 'تم تعديل المستخدم.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'لا يمكنك حذف حسابك.');
        }

        try {
            $user->delete();
        } catch (QueryException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return back()->with('error', 'للطبيب مواعيد مسجلة، يمكنك إيقاف حسابه بدلاً من حذفه.');
        }

        return back()->with('success', 'تم حذف المستخدم.');
    }

    private function form(User $user)
    {
        $specialties = Specialty::orderBy('name')->get();

        return view('users.form', compact('user', 'specialties'));
    }

    private function save(Request $request, User $user): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower($request->input('email'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user), function ($attribute, $value, $fail) use ($user) {
                // حسابات قديمة قد يكون بريدها بأحرف كبيرة
                if (User::whereRaw('lower(email) = ?', [$value])->where('id', '!=', $user->id ?? 0)->exists()) {
                    $fail('البريد الإلكتروني مستخدم مسبقاً.');
                }
            }],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'consultation_fee' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'specialties' => ['array'],
            'specialties.*' => ['exists:specialties,id'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['consultation_fee'] ??= 0;

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($user->exists && $user->is($request->user()) && ($data['role'] !== $user->role || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => 'لا يمكنك تغيير دور حسابك أو إيقافه.']);
        }

        if ($user->exists && $user->role === 'doctor' && $data['role'] !== 'doctor'
            && DB::table('appointments')->where('doctor_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['role' => 'لا يمكن تغيير دور طبيب لديه مواعيد.']);
        }

        DB::transaction(function () use ($user, $data) {
            $user->fill($data)->save();
            if ($user->is(auth()->user())) {
                auth()->setUser($user); // حتى لا تنتهي جلسة المدير عند تغيير كلمة مروره
            }

            $isDoctor = $user->role === 'doctor';
            $user->specialties()->sync($isDoctor ? ($data['specialties'] ?? []) : []);
            if (! $isDoctor) {
                $user->schedules()->delete();
            }
        });
    }
}

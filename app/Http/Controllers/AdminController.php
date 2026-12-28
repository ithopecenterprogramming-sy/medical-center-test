<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;

/** الإعدادات وسجل العمليات */
class AdminController extends Controller
{
    public function settings()
    {
        return view('admin.settings');
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'center_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', 'max:10'],
        ]);

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return redirect()->route('settings')->with('success', 'تم حفظ الإعدادات.');
    }

    public function activity(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->query('user_id'), fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->query('subject'), fn ($q, $v) => $q->where('subject', $v))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.activity', ['logs' => $logs, 'users' => User::orderBy('name')->get(), 'subjects' => Audit::SUBJECTS]);
    }
}

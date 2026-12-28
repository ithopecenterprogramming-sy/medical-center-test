<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** حساب المستخدم وإشعاراته */
class AccountController extends Controller
{
    public function profile()
    {
        return view('account.profile');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->phone = $data['phone'] ?? null;
        if (! empty($data['password'])) {
            Auth::logoutOtherDevices($data['current_password']);
            $request->user()->password = $data['password'];
        }
        $request->user()->save();
        $request->session()->regenerate();

        return back()->with('success', 'تم حفظ التغييرات.');
    }

    public function notices(Request $request)
    {
        $notices = Notice::where('user_id', $request->user()->id)->latest('id')->paginate(30);

        return view('account.notices', compact('notices'));
    }

    public function open(Request $request, Notice $notice)
    {
        abort_unless($notice->user_id === $request->user()->id, 403);
        $notice->update(['read_at' => now()]);

        return redirect($notice->url);
    }

    public function readAll(Request $request)
    {
        Notice::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}

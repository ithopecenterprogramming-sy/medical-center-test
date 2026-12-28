<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * تنفيذ عمليات التعديل واحدة تلو الأخرى، حتى لا يمرّ طلبان متزامنان
 * من فحص "غير موجود" ذاته فيتكرر المريض أو الموعد أو رقم الدور.
 */
class SerializeWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        try {
            return Cache::store('file')->lock('medical-center:write', 120)->block(15, fn () => $next($request));
        } catch (LockTimeoutException) {
            return back()->with('error', 'النظام مشغول حالياً، أعد المحاولة.');
        }
    }
}

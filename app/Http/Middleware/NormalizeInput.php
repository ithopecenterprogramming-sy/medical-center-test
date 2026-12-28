<?php

namespace App\Http\Middleware;

use App\Support\Text;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeInput
{
    public function handle(Request $request, Closure $next): Response
    {
        // معاملات الرابط نصوص فقط
        foreach ($request->query->all() as $key => $value) {
            if (is_array($value)) {
                $request->query->remove($key);
            }
        }

        $clean = [];
        foreach (['phone' => 'phone', 'code' => 'digits', 'name' => 'squish', 'center_name' => 'squish', 'title' => 'squish'] as $field => $method) {
            if (is_string($request->input($field))) {
                $clean[$field] = Text::$method($request->input($field));
            }
        }
        // هاتف المركز نص للعرض (قد يضم أكثر من رقم) فيبقى كما كتب
        if ($request->is('settings')) {
            unset($clean['phone']);
        }
        $request->merge($clean);

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Models\TestParameter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** معايير نتيجة التحليل والقيم الطبيعية */
class ParameterController extends Controller
{
    public function index(Test $test)
    {
        return view('tests.parameters', ['test' => $test->load('parameters')]);
    }

    public function store(Request $request, Test $test)
    {
        $test->parameters()->create($request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('test_parameters')->where('test_id', $test->id)],
            'unit' => ['nullable', 'string', 'max:30'],
            'min_value' => ['nullable', 'numeric', 'between:-999999999,999999999'],
            'max_value' => ['nullable', 'numeric', 'between:-999999999,999999999', ...($request->filled('min_value') ? ['gte:min_value'] : [])],
        ]));

        return back()->with('success', 'تمت إضافة المعيار.');
    }

    public function destroy(TestParameter $parameter)
    {
        $parameter->delete();

        return back()->with('success', 'تم حذف المعيار.');
    }
}

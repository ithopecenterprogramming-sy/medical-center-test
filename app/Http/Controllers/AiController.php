<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Support\Ai\History;
use App\Support\Ai\NoShowModel;
use App\Support\Ai\Simulator;
use Illuminate\Http\Request;

/** نموذج التنبؤ والمحاكاة */
class AiController extends Controller
{
    /** أقل سجلات حقيقية لإدخالها في التدريب */
    private const MIN_REAL = 100;

    private const MIN_EACH = 15;

    public function model()
    {
        $labelled = $this->labelled();

        return view('ai.model', [
            'model' => NoShowModel::load(),
            'shows' => $labelled->where('status', '!=', 'no_show')->count(),
            'absences' => $labelled->where('status', 'no_show')->count(),
            'minReal' => self::MIN_REAL,
            'minEach' => self::MIN_EACH,
        ]);
    }

    public function retrain()
    {
        $labelled = $this->labelled();
        $absences = $labelled->where('status', 'no_show')->count();
        $real = [];
        if ($labelled->count() >= self::MIN_REAL && min($absences, $labelled->count() - $absences) >= self::MIN_EACH) {
            $contexts = History::contexts($labelled);
            $real = $labelled->map(fn ($a) => [$contexts[$a->id], $a->status === 'no_show' ? 1 : 0])->values()->all();
        }
        NoShowModel::train($real);

        return back()->with('success', $real ? 'تم التدريب مع '.count($real).' سجل من المركز.' : 'تم التدريب على البيانات الاصطناعية: سجلات المركز غير كافية بعد.');
    }

    public function simulation(Request $request)
    {
        $options = $request->validate([
            'days' => ['nullable', 'integer', 'between:20,1000'],
            'remind' => ['nullable', 'integer', 'between:0,90'],
            'confirm' => ['nullable', 'integer', 'between:0,90'],
            'call' => ['nullable', 'integer', 'between:0,90'],
            'detect' => ['nullable', 'integer', 'between:0,100'],
        ]);
        $options = array_map('intval', array_filter($options, fn ($v) => $v !== null)) + Simulator::DEFAULTS;

        $results = null;
        if ($request->has('days')) {
            set_time_limit(120);
            $results = Simulator::run($options);
        }

        return view('ai.simulation', compact('options', 'results'));
    }

    private function labelled()
    {
        return Appointment::whereIn('status', ['waiting', 'with_doctor', 'completed', 'no_show'])->get();
    }
}

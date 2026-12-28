<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\TestOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $payments = Payment::whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->get();
        $expenses = Expense::whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to)->get();
        $appointments = Appointment::with('doctor')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();

        $revenueByDay = $payments->groupBy(fn ($p) => $p->created_at->format('Y-m-d'))->map->sum('amount')->sortKeys();
        $byStatus = $appointments->countBy('status')->mapWithKeys(fn ($n, $s) => [Appointment::STATUSES[$s] => $n]);
        $byDoctor = $appointments->where('status', '!=', 'cancelled')->countBy(fn ($a) => $a->doctor->name)->sortDesc();
        $byCategory = $expenses->groupBy('category')->mapWithKeys(fn ($g, $c) => [Expense::CATEGORIES[$c] => $g->sum('amount')]);
        $topTests = TestOrder::with('test')
            ->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)
            ->get()->countBy(fn ($o) => $o->test->name)->sortDesc()->take(8);

        $totals = [
            'الإيرادات المحصلة' => number_format($payments->sum('amount'), 2),
            'المصاريف' => number_format($expenses->sum('amount'), 2),
            'الصافي' => number_format($payments->sum('amount') - $expenses->sum('amount'), 2),
            'المواعيد' => $appointments->where('status', '!=', 'cancelled')->count(),
        ];

        return view('reports.index', compact('from', 'to', 'totals', 'revenueByDay', 'byStatus', 'byDoctor', 'byCategory', 'topTests'));
    }

    /** تصدير CSV يُفتح في Excel */
    public function export(Request $request, string $type)
    {
        [$from, $to] = $this->range($request);

        if ($type === 'payments') {
            $header = ['التاريخ', 'الفاتورة', 'المريض', 'المبلغ', 'الطريقة'];
            $rows = Payment::with('invoice.patient')->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->oldest('id')->get()
                ->map(fn ($p) => [$p->created_at->format('Y-m-d H:i'), $p->invoice_id, $p->invoice->patient->name, $p->amount, Payment::METHODS[$p->method]]);
        } else {
            $header = ['التاريخ', 'الوقت', 'المريض', 'الطبيب', 'العيادة', 'الحالة'];
            $rows = Appointment::with('patient', 'doctor', 'clinic')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->orderBy('date')->orderBy('time')->get()
                ->map(fn ($a) => [$a->date->format('Y-m-d'), $a->hhmm(), $a->patient->name, $a->doctor->name, $a->clinic->name, Appointment::STATUSES[$a->status]]);
        }

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ([$header, ...$rows->all()] as $row) {
                // منع تنفيذ المعادلات عند فتح الملف في Excel
                $safe = array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'$v" : $v, $row);
                fputcsv($out, $safe, ',', '"', '');
            }
            fclose($out);
        }, "$type-$from-$to.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $from = $data['from'] ?? today()->startOfMonth()->format('Y-m-d');
        $to = $data['to'] ?? today()->format('Y-m-d');

        return Carbon::parse($from)->gt(Carbon::parse($to)) ? [$to, $from] : [$from, $to];
    }
}

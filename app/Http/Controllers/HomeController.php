<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\Notice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\TestOrder;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** كل بطاقة: [العنوان، العدد، الرابط، الأيقونة] */
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $cards = [];
        $charts = [];
        $upcoming = collect();

        if ($user->hasRole('lab_tech', 'radiology_tech')) {
            $type = $user->role === 'lab_tech' ? 'lab' : 'radiology';
            foreach (['pending' => 'clock', 'in_progress' => 'flask', 'completed' => 'scan'] as $status => $icon) {
                $cards[] = [TestOrder::STATUSES[$status],
                    TestOrder::where('status', $status)->whereRelation('test', 'type', $type)->count(),
                    route('orders.index', ['status' => $status]), $icon];
            }
        } elseif ($user->role === 'pharmacist') {
            $pending = Prescription::whereNotNull('medicine_id')->whereNull('dispensed_at')
                ->whereHas('appointment', fn ($q) => $q->where('status', 'completed'))->count();
            $low = Medicine::withStock()->get()->filter(fn ($m) => (int) $m->stock <= $m->min_stock)->count();
            $cards[] = ['أدوية بانتظار الصرف', $pending, route('pharmacy.index'), 'clock'];
            $cards[] = ['أدوية منخفضة المخزون', $low, route('pharmacy.index'), 'pill'];
            $cards[] = ['أصناف الأدوية', Medicine::count(), route('medicines.index'), 'flask'];
        } else {
            if ($user->role !== 'accountant') {
                $today = Appointment::whereDate('date', today())
                    ->when($user->role === 'doctor', fn ($q) => $q->where('doctor_id', $user->id));

                $cards[] = ['مواعيد اليوم', (clone $today)->where('status', '!=', 'cancelled')->count(), route('queue'), 'calendar'];
                $cards[] = ['في الانتظار', (clone $today)->where('status', 'waiting')->count(), route('queue'), 'clock'];
                $cards[] = ['لدى الطبيب', (clone $today)->where('status', 'with_doctor')->count(), route('queue'), 'clinic'];

                $upcoming = (clone $today)->with('patient', 'doctor')
                    ->whereIn('status', ['booked', 'waiting', 'with_doctor'])->orderBy('time')->limit(8)->get();

                $charts['المواعيد خلال 7 أيام'] = collect(range(6, 0))->mapWithKeys(function ($i) use ($user) {
                    $day = today()->subDays($i);

                    return [$day->format('m-d') => Appointment::whereDate('date', $day)->where('status', '!=', 'cancelled')
                        ->when($user->role === 'doctor', fn ($q) => $q->where('doctor_id', $user->id))->count()];
                });
            }

            if ($user->hasRole('admin', 'receptionist')) {
                $cards[] = ['طلبات حجز عن بعد',
                    Appointment::where('status', 'pending')->whereDate('date', '>=', today())->count(),
                    route('appointments.index', ['status' => 'pending']), 'patients'];
            }

            if ($user->hasRole('admin', 'accountant')) {
                $cards[] = ['تحصيل اليوم', number_format(Payment::whereDate('created_at', today())->sum('amount')), route('invoices.index'), 'money'];
                $cards[] = ['فواتير غير مسددة', Invoice::outstanding()->count(), route('invoices.index', ['status' => 'due']), 'receipt'];
                $charts['التحصيل خلال 7 أيام'] = collect(range(6, 0))->mapWithKeys(function ($i) {
                    $day = today()->subDays($i);

                    return [$day->format('m-d') => (float) Payment::whereDate('created_at', $day)->sum('amount')];
                });
            }

            if ($user->role === 'admin') {
                $cards[] = ['المرضى', Patient::count(), route('patients.index'), 'patients'];
            }
        }

        $notices = Notice::where('user_id', $user->id)->whereNull('read_at')->latest('id')->limit(5)->get();

        return view('home', compact('cards', 'charts', 'upcoming', 'notices'));
    }

    /** شاشة صالة الانتظار: أرقام الدور فقط دون أسماء */
    public function display()
    {
        $current = Appointment::with('clinic')->whereDate('date', today())->where('status', 'with_doctor')
            ->whereNotNull('queue_number')->orderBy('queue_number')->get();
        $waiting = Appointment::with('clinic')->whereDate('date', today())->where('status', 'waiting')
            ->whereNotNull('queue_number')->orderBy('queue_number')->limit(12)->get();

        return view('display', compact('current', 'waiting'));
    }
}

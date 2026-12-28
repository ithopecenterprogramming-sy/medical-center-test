<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/** سجل العمليات: يُحفظ اسم الحقول المعدلة فقط دون قيمها */
class Audit
{
    public const SUBJECTS = [
        'User' => 'مستخدم', 'Patient' => 'مريض', 'Appointment' => 'موعد', 'Invoice' => 'فاتورة', 'Payment' => 'دفعة',
        'Expense' => 'مصروف', 'Medicine' => 'دواء', 'Test' => 'تحليل/أشعة', 'TestOrder' => 'طلب فحص',
        'Prescription' => 'وصفة', 'Department' => 'قسم', 'Clinic' => 'عيادة', 'Service' => 'خدمة',
        'Setting' => 'إعداد', 'InsuranceCompany' => 'شركة تأمين', 'DoctorLeave' => 'إجازة', 'PatientFile' => 'ملف مريض', 'WaitlistEntry' => 'قائمة الانتظار',
    ];

    public static function register(): void
    {
        foreach (array_keys(self::SUBJECTS) as $name) {
            $class = "App\\Models\\$name";
            foreach (['created', 'updated', 'deleted'] as $event) {
                $class::$event(fn (Model $model) => self::log($event, $model));
            }
        }
    }

    public static function log(string $action, Model $model): void
    {
        if (! auth()->check()) {
            return;
        }

        $changed = $action === 'updated'
            ? array_diff(array_keys($model->getChanges()), ['updated_at', 'remember_token'])
            : [];

        if ($action === 'updated' && ! $changed) {
            return;
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject' => class_basename($model),
            'subject_id' => $model->getKey(),
            'details' => mb_substr(implode(', ', $changed), 0, 250),
            'ip' => request()->ip(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\InsuranceCompany;
use App\Models\Patient;
use App\Support\Text;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PatientController extends CrudController
{
    protected string $model = Patient::class;

    protected string $route = 'patients';

    protected string $title = 'المرضى';

    protected array $search = ['name', 'phone', 'name_key'];

    protected function fields(): array
    {
        return [
            'name' => ['اسم المريض', 'text'],
            'phone' => ['الهاتف', 'text'],
            'gender' => ['الجنس', 'select', Patient::GENDERS],
            'birth_date' => ['تاريخ الميلاد', 'date'],
            'address' => ['العنوان', 'text'],
            'blood_type' => ['زمرة الدم', 'select', Patient::BLOOD_TYPES],
            'allergies' => ['الحساسية', 'textarea'],
            'chronic_diseases' => ['الأمراض المزمنة', 'textarea'],
            'insurance_company_id' => ['شركة التأمين', 'select', InsuranceCompany::orderBy('name')->pluck('name', 'id')],
            'insurance_number' => ['رقم البطاقة التأمينية', 'text'],
            'allow_same_name' => ['شخص مختلف يحمل اسم مريض مسجل', 'checkbox'],
        ];
    }

    protected function columns(): array
    {
        return [
            'الرقم' => fn ($p) => $p->id,
            'الاسم' => fn ($p) => $p->name,
            'الهاتف' => fn ($p) => $p->phone,
            'الجنس' => fn ($p) => Patient::GENDERS[$p->gender] ?? '',
            'الميلاد' => fn ($p) => $p->birth_date?->format('Y-m-d'),
        ];
    }

    protected function links(): array
    {
        return ['الملف' => fn ($p) => route('patients.show', $p->id), 'حجز موعد' => fn ($p) => route('appointments.create', ['patient_id' => $p->id])];
    }

    public function destroy(int $id)
    {
        $patient = Patient::findOrFail($id);
        if ($patient->appointments()->exists() || $patient->invoices()->exists() || $patient->files()->exists()) {
            return back()->with('error', 'لا يمكن حذف مريض لديه مواعيد أو فواتير أو ملفات.');
        }

        return parent::destroy($id);
    }

    /** نفس الاسم والهاتف مرفوض دائماً، ونفس الاسم بهاتف آخر يحتاج تأكيداً صريحاً */
    private function notDuplicate(?Model $item): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($item) {
            $phone = request('phone');
            if (! is_string($value) || ! is_string($phone)) {
                return; // ترفضها بقية القواعد
            }
            $key = Text::key($value);
            if ($item && $item->name_key === $key && $item->phone === $phone) {
                return; // لم يتغير الاسم ولا الهاتف
            }

            $same = Patient::where('name_key', $key)->when($item, fn ($q) => $q->where('id', '!=', $item->id))->get();
            if ($exact = $same->firstWhere('phone', $phone)) {
                $fail("المريض مسجل مسبقاً بنفس الاسم والهاتف (رقم {$exact->id}).");
            } elseif ($same->isNotEmpty() && ! request()->boolean('allow_same_name')) {
                $fail("يوجد مريض بنفس الاسم (رقم {$same->first()->id}، هاتف {$same->first()->phone}). إن كان شخصاً آخر فعلّم خيار \"شخص مختلف\".");
            }
        };
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', $this->notDuplicate($item)],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'gender' => ['nullable', Rule::in(array_keys(Patient::GENDERS))],
            'birth_date' => ['nullable', 'date', 'after:1900-01-01', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'blood_type' => ['nullable', Rule::in(array_keys(Patient::BLOOD_TYPES))],
            'allergies' => ['nullable', 'string', 'max:2000'],
            'chronic_diseases' => ['nullable', 'string', 'max:2000'],
            'insurance_company_id' => ['nullable', 'integer', 'exists:insurance_companies,id'],
            'insurance_number' => ['nullable', 'string', 'max:50'],
        ];
    }
}

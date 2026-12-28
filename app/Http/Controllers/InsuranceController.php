<?php

namespace App\Http\Controllers;

use App\Models\InsuranceCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use App\Models\Invoice;
use App\Models\Patient;
class InsuranceController extends CrudController
{
    protected string $model = InsuranceCompany::class;

    protected bool $uniqueName = true;

    protected string $route = 'insurances';

    protected string $title = 'شركات التأمين';

    protected function fields(): array
    {
        return ['name' => ['اسم الشركة', 'text'], 'coverage_percent' => ['نسبة التغطية %', 'number'], 'phone' => ['الهاتف', 'text']];
    }

    protected function columns(): array
    {
        return ['الشركة' => fn ($i) => $i->name, 'التغطية' => fn ($i) => $i->coverage_percent.'%', 'الهاتف' => fn ($i) => $i->phone];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('insurance_companies')->ignore($item)],
            'coverage_percent' => ['required', 'integer', 'between:0,100'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
        ];
    }

    public function destroy(int $id)
    {
        if (Patient::where('insurance_company_id', $id)->exists() || Invoice::where('insurance_company_id', $id)->exists()) {
            return back()->with('error', 'لا يمكن الحذف لوجود سجلات مرتبطة به.');
        }

        return parent::destroy($id);
    }
}

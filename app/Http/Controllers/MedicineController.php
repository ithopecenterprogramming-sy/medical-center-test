<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use App\Models\Prescription;
use App\Models\StockMovement;
class MedicineController extends CrudController
{
    protected string $model = Medicine::class;

    protected bool $uniqueName = true;

    protected string $route = 'medicines';

    protected string $title = 'الأدوية';

    protected function fields(): array
    {
        return ['name' => ['اسم الدواء', 'text'], 'unit' => ['الوحدة', 'text'], 'price' => ['سعر البيع للوحدة', 'number'], 'min_stock' => ['حد التنبيه', 'number']];
    }

    protected function columns(): array
    {
        return [
            'الدواء' => fn ($m) => $m->name,
            'الوحدة' => fn ($m) => $m->unit,
            'السعر' => fn ($m) => number_format($m->price, 2),
            'المخزون' => fn ($m) => $m->usableStock() <= $m->min_stock ? $m->usableStock().' ⚠️ منخفض' : $m->usableStock(),
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('medicines')->ignore($item)],
            'unit' => ['required', 'string', 'max:30'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    protected function links(): array
    {
        return ['المخزون' => fn ($m) => route('medicines.stock', $m->id)];
    }

    public function destroy(int $id)
    {
        if (Prescription::where('medicine_id', $id)->exists() || StockMovement::where('medicine_id', $id)->exists()) {
            return back()->with('error', 'لا يمكن حذف دواء له حركة مخزون أو وصفات.');
        }

        return parent::destroy($id);
    }
}

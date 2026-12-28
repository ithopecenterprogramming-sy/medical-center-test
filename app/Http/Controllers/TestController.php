<?php

namespace App\Http\Controllers;

use App\Models\Test;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use App\Models\TestOrder;
class TestController extends CrudController
{
    protected string $model = Test::class;

    protected bool $uniqueName = true;

    protected string $route = 'tests';

    protected string $title = 'أنواع التحاليل والأشعة';

    protected function fields(): array
    {
        return ['type' => ['النوع', 'select', Test::TYPES], 'name' => ['الاسم', 'text'], 'price' => ['السعر', 'number']];
    }

    protected function columns(): array
    {
        return ['الاسم' => fn ($t) => $t->name, 'النوع' => fn ($t) => Test::TYPES[$t->type], 'السعر' => fn ($t) => number_format($t->price, 2)];
    }

    protected function links(): array
    {
        return ['معايير النتيجة' => fn ($t) => route('parameters.index', $t->id)];
    }

    protected function rules(?Model $item): array
    {
        // لا يتغير نوع فحص مستخدم في طلبات سابقة
        $used = $item && TestOrder::where('test_id', $item->id)->exists();

        return [
            'type' => ['required', Rule::in($used ? [$item->type] : array_keys(Test::TYPES))],
            'name' => ['required', 'string', 'max:255', Rule::unique('tests')->where('type', request('type'))->ignore($item)],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
        ];
    }
}

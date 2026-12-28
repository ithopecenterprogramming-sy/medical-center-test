<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ServiceController extends CrudController
{
    protected string $model = Service::class;

    protected bool $uniqueName = true;

    protected string $route = 'services';

    protected string $title = 'الخدمات والأسعار';

    protected function fields(): array
    {
        return ['name' => ['اسم الخدمة', 'text'], 'price' => ['السعر', 'number']];
    }

    protected function columns(): array
    {
        return ['الخدمة' => fn ($s) => $s->name, 'السعر' => fn ($s) => number_format($s->price, 2)];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('services')->ignore($item)],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
        ];
    }
}

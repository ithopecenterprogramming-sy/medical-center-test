<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class DepartmentController extends CrudController
{
    protected string $model = Department::class;

    protected bool $uniqueName = true;

    protected string $route = 'departments';

    protected string $title = 'الأقسام';

    protected function fields(): array
    {
        return ['name' => ['اسم القسم', 'text'], 'description' => ['الوصف', 'textarea']];
    }

    protected function columns(): array
    {
        return ['القسم' => fn ($d) => $d->name, 'الوصف' => fn ($d) => $d->description];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('departments')->ignore($item)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

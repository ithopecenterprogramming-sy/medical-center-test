<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use App\Models\Department;
class ClinicController extends CrudController
{
    protected string $model = Clinic::class;

    protected bool $uniqueName = true;

    protected string $route = 'clinics';

    protected string $title = 'العيادات';

    protected array $with = ['department'];

    protected function fields(): array
    {
        return [
            'name' => ['اسم العيادة', 'text'],
            'department_id' => ['القسم', 'select', Department::orderBy('name')->pluck('name', 'id')],
            'location' => ['الموقع', 'text'],
        ];
    }

    protected function columns(): array
    {
        return ['العيادة' => fn ($c) => $c->name, 'القسم' => fn ($c) => $c->department->name, 'الموقع' => fn ($c) => $c->location];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('clinics')->ignore($item)],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'location' => ['nullable', 'string', 'max:255'],
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Specialty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class SpecialtyController extends CrudController
{
    protected string $model = Specialty::class;

    protected bool $uniqueName = true;

    protected string $route = 'specialties';

    protected string $title = 'الاختصاصات';

    protected function fields(): array
    {
        return ['name' => ['الاختصاص', 'text']];
    }

    protected function columns(): array
    {
        return ['الاختصاص' => fn ($s) => $s->name];
    }

    protected function rules(?Model $item): array
    {
        return ['name' => ['required', 'string', 'max:255', Rule::unique('specialties')->ignore($item)]];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ExpenseController extends CrudController
{
    protected string $model = Expense::class;

    protected string $route = 'expenses';

    protected string $title = 'المصاريف';

    protected function fields(): array
    {
        return ['title' => ['البيان', 'text'], 'category' => ['التصنيف', 'select', Expense::CATEGORIES], 'amount' => ['المبلغ', 'number'], 'spent_on' => ['التاريخ', 'date'], 'notes' => ['ملاحظات', 'text']];
    }

    protected function columns(): array
    {
        return ['التاريخ' => fn ($e) => $e->spent_on->format('Y-m-d'), 'البيان' => fn ($e) => $e->title, 'التصنيف' => fn ($e) => Expense::CATEGORIES[$e->category], 'المبلغ' => fn ($e) => number_format($e->amount, 2)];
    }

    protected function rules(?Model $item): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999'],
            'spent_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected array $search = ['title', 'notes'];
}

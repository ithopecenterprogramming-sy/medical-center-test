<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * عمليات CRUD المشتركة (أقسام، عيادات، اختصاصات، فحوصات، مرضى).
 */
abstract class CrudController extends Controller
{
    protected string $model;

    protected string $route;

    protected string $title;

    protected array $with = [];

    protected array $search = ['name'];

    /** يمنع تكرار الاسم ولو اختلفت الهمزات أو حالة الأحرف */
    protected bool $uniqueName = false;

    private function ensureUniqueName(Request $request, ?Model $item): void
    {
        $key = Text::key((string) $request->input('name'));
        if (! $this->uniqueName || ($item && Text::key($item->name) === $key)) {
            return;
        }

        $taken = $this->model::query()
            ->when($item, fn ($q) => $q->where('id', '!=', $item->id))
            // التحليل وصورة الأشعة قد يحملان الاسم نفسه
            ->when($this->model === Test::class, fn ($q) => $q->where('type', $request->input('type')))
            ->pluck('name')->contains(fn ($name) => Text::key($name) === $key);

        if ($taken) {
            throw ValidationException::withMessages(['name' => 'هذا الاسم مستخدم مسبقاً.']);
        }
    }

    /** حقول النموذج: name => [label, type, options?] */
    abstract protected function fields(): array;

    /** أعمدة الجدول: label => closure(model) */
    abstract protected function columns(): array;

    abstract protected function rules(?Model $item): array;

    /** روابط إضافية لكل سطر: label => closure(model) */
    protected function links(): array
    {
        return [];
    }

    public function index(Request $request)
    {
        $items = $this->model::with($this->with)
            ->when($request->string('q')->toString(), function (Builder $query, string $q) {
                $query->where(function (Builder $query) use ($q) {
                    foreach ($this->search as $column) {
                        $query->orWhere($column, 'like', "%$q%");
                    }
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('crud.index', [
            'items' => $items,
            'title' => $this->title,
            'route' => $this->route,
            'columns' => $this->columns(),
            'links' => $this->links(),
        ]);
    }

    public function create()
    {
        return $this->form(new $this->model);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(null));
        $this->ensureUniqueName($request, null);
        $this->model::create($data);

        return redirect()->route("$this->route.index")->with('success', 'تمت الإضافة.');
    }

    public function edit(int $id)
    {
        return $this->form($this->model::findOrFail($id));
    }

    public function update(Request $request, int $id)
    {
        $item = $this->model::findOrFail($id);
        $data = $request->validate($this->rules($item));
        $this->ensureUniqueName($request, $item);
        $item->update($data);

        return redirect()->route("$this->route.index")->with('success', 'تم التعديل.');
    }

    public function destroy(int $id)
    {
        $item = $this->model::findOrFail($id);

        try {
            $item->delete();
        } catch (QueryException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return back()->with('error', 'لا يمكن الحذف لوجود سجلات مرتبطة به.');
        }

        return back()->with('success', 'تم الحذف.');
    }

    private function form(Model $item)
    {
        return view('crud.form', [
            'item' => $item,
            'title' => $this->title,
            'route' => $this->route,
            'fields' => $this->fields(),
        ]);
    }
}

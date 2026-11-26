<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Taxonomy;
use App\Models\Tenant\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TaxonomyController extends Controller
{
    public function index(Request $request)
    {
        $taxonomies = Taxonomy::where('tenant_id', tenant('id'))->withCount('terms')->paginate(20);

        return $this->respond($request, 'admin.taxonomies.index', [
            'taxonomies' => $taxonomies,
            'page-title' => 'Taxonomies',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.taxonomies.form', [
            'taxonomy' => null,
            'page-title' => 'Create Taxonomy',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'handle' => ['required', 'string', 'max:100',
                \Illuminate\Validation\Rule::unique('taxonomies', 'handle')
                    ->where(fn ($q) => $q->where('tenant_id', tenant('id')))
                    ->ignore($request->route('taxonomy')),
            ],
            'description' => 'nullable|string',
            'is_hierarchical' => 'boolean',
            'max_levels' => 'integer|min:1',
        ]);

        $taxonomy = Taxonomy::create(array_merge($data, [
            'tenant_id' => tenant('id'),
        ]));

        return $this->redirectOrJson(
            $request,
            'admin.taxonomies.index',
            ['data' => $taxonomy],
            "Taxonomy \"{$taxonomy->name}\" created."
        );
    }

    public function show(Request $request, string $id)
    {
        $taxonomy = Taxonomy::where('tenant_id', tenant('id'))->with('terms')->findOrFail($id);

        return $this->respond($request, 'admin.taxonomies.show', [
            'taxonomy' => $taxonomy,
            'page-title' => $taxonomy->name,
        ]);
    }

    public function edit(Request $request, string $id)
    {
        $taxonomy = Taxonomy::where('tenant_id', tenant('id'))->findOrFail($id);

        return response()->view('admin.taxonomies.form', [
            'taxonomy' => $taxonomy,
            'page-title' => "Edit: {$taxonomy->name}",
        ]);
    }

    public function update(Request $request, string $id)
    {
        $taxonomy = Taxonomy::where('tenant_id', tenant('id'))->findOrFail($id);
        $taxonomy->update($request->only(['name', 'description', 'is_hierarchical', 'max_levels']));

        return $this->afterMutation(
            $request,
            'admin.taxonomies.index',
            ['data' => $taxonomy],
            "Taxonomy \"{$taxonomy->name}\" updated."
        );
    }

    public function destroy(Request $request, string $id)
    {
        $taxonomy = Taxonomy::where('tenant_id', tenant('id'))->findOrFail($id);
        $name = $taxonomy->name;
        $taxonomy->delete();

        return $this->afterMutation(
            $request,
            'admin.taxonomies.index',
            ['deleted' => true],
            "Taxonomy \"{$name}\" deleted."
        );
    }

    public function terms(Request $request, string $id)
    {
        $taxonomy = Taxonomy::where('tenant_id', tenant('id'))->findOrFail($id);

        return $this->respond($request, 'admin.taxonomies.terms', [
            'taxonomy' => $taxonomy,
            'page-title' => "Terms: {$taxonomy->name}",
        ]);
    }

    public function storeTerm(Request $request, string $id)
    {
        $taxonomy = Taxonomy::where('tenant_id', tenant('id'))->findOrFail($id);

        $data = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|uuid',
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $term = Term::create([
            'tenant_id' => tenant('id'),
            'taxonomy_id' => $taxonomy->id,
        ] + $data);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($term, 201);
        }

        return redirect()->route('admin.taxonomies.show', $id)->with('success', "Term \"{$term->title}\" added.");
    }
}

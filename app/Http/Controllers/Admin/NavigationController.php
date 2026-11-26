<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Navigation;
use App\Models\Tenant\NavigationItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NavigationController extends Controller
{
    public function index(Request $request)
    {
        $navigations = Navigation::where('tenant_id', tenant('id'))->with('items')->paginate(20);

        return $this->respond($request, 'admin.navigations.index', [
            'navigations' => $navigations,
            'page-title' => 'Navigation',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.navigations.form', [
            'navigation' => null,
            'page-title' => 'Create Navigation',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'handle' => ['required', 'string', 'max:100',
                \Illuminate\Validation\Rule::unique('navigations', 'handle')
                    ->where(fn ($q) => $q->where('tenant_id', tenant('id'))),
            ],
            'max_depth' => 'integer|min:1|max:10',
        ]);

        $nav = Navigation::create(array_merge($data, [
            'tenant_id' => tenant('id'),
        ]));

        return $this->redirectOrJson(
            $request,
            'admin.navigations.index',
            ['data' => $nav],
            "Navigation \"{$nav->name}\" created."
        );
    }

    public function show(Request $request, string $id)
    {
        $nav = Navigation::where('tenant_id', tenant('id'))->with('items')->findOrFail($id);

        return $this->respond($request, 'admin.navigations.show', [
            'navigation' => $nav,
            'page-title' => $nav->name,
        ]);
    }

    public function edit(Request $request, string $id)
    {
        return $this->show($request, $id);
    }

    public function update(Request $request, string $id)
    {
        $nav = Navigation::where('tenant_id', tenant('id'))->findOrFail($id);
        $nav->update($request->only(['name', 'max_depth']));

        return $this->afterMutation(
            $request,
            'admin.navigations.index',
            ['data' => $nav],
            "Navigation \"{$nav->name}\" updated."
        );
    }

    public function destroy(Request $request, string $id)
    {
        $nav = Navigation::where('tenant_id', tenant('id'))->findOrFail($id);
        $name = $nav->name;
        $nav->delete();

        return $this->afterMutation(
            $request,
            'admin.navigations.index',
            ['deleted' => true],
            "Navigation \"{$name}\" deleted."
        );
    }

    public function storeItem(Request $request, string $id)
    {
        $nav = Navigation::where('tenant_id', tenant('id'))->findOrFail($id);

        $data = $request->validate([
            'title' => 'required|string|max:200',
            'url' => 'nullable|string',
            'entry_id' => 'nullable|uuid',
            'parent_id' => 'nullable|uuid',
            'target' => 'in:_self,_blank',
            'sort_order' => 'integer',
        ]);

        $item = NavigationItem::create([
            'tenant_id' => tenant('id'),
            'navigation_id' => $nav->id,
        ] + $data);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($item, 201);
        }

        return redirect()->route('admin.navigations.show', $id)->with('success', "Item \"{$item->title}\" added.");
    }

    public function updateItem(Request $request, string $id, string $itemId)
    {
        $item = NavigationItem::where('tenant_id', tenant('id'))
            ->where('navigation_id', $id)
            ->findOrFail($itemId);
        $item->update($request->only(['title', 'url', 'entry_id', 'parent_id', 'target', 'sort_order']));

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($item);
        }

        return redirect()->route('admin.navigations.show', $id)->with('success', "Item \"{$item->title}\" updated.");
    }

    public function destroyItem(Request $request, string $id, string $itemId)
    {
        $item = NavigationItem::where('tenant_id', tenant('id'))
            ->where('navigation_id', $id)
            ->findOrFail($itemId);
        $title = $item->title;
        $item->delete();

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('admin.navigations.show', $id)->with('success', "Item \"{$title}\" removed.");
    }
}

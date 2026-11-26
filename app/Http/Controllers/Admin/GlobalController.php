<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\GlobalVariable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GlobalController extends Controller
{
    public function index(Request $request)
    {
        $globals = GlobalVariable::where('tenant_id', tenant('id'))->paginate(20);

        return $this->respond($request, 'admin.globals.index', [
            'globals' => $globals,
            'page-title' => 'Globals',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.globals.form', [
            'global' => null,
            'page-title' => 'Create Global',
        ]);
    }

    public function store(Request $request)
    {
        decode_request_json($request, ['data']);

        $data = $request->validate([
            'name' => 'required|string|max:200',
            'handle' => ['required', 'string', 'max:100',
                \Illuminate\Validation\Rule::unique('globals', 'handle')
                    ->where(fn ($q) => $q->where('tenant_id', tenant('id'))),
            ],
            'data' => 'nullable|array',
        ]);

        $global = GlobalVariable::create(array_merge($data, [
            'tenant_id' => tenant('id'),
        ]));

        return $this->redirectOrJson(
            $request,
            'admin.globals.index',
            ['data' => $global],
            "Global \"{$global->name}\" created."
        );
    }

    public function show(Request $request, string $id)
    {
        $global = GlobalVariable::where('tenant_id', tenant('id'))->findOrFail($id);

        return $this->respond($request, 'admin.globals.form', [
            'global' => $global,
            'page-title' => "Global: {$global->name}",
        ]);
    }

    public function edit(Request $request, string $id)
    {
        return $this->show($request, $id);
    }

    public function update(Request $request, string $id)
    {
        decode_request_json($request, ['data']);

        $global = GlobalVariable::where('tenant_id', tenant('id'))->findOrFail($id);
        $global->update($request->only(['name', 'data']));

        return $this->afterMutation(
            $request,
            'admin.globals.index',
            ['data' => $global],
            "Global \"{$global->name}\" updated."
        );
    }

    public function destroy(Request $request, string $id)
    {
        $global = GlobalVariable::where('tenant_id', tenant('id'))->findOrFail($id);
        $name = $global->name;
        $global->delete();

        return $this->afterMutation(
            $request,
            'admin.globals.index',
            ['deleted' => true],
            "Global \"{$name}\" deleted."
        );
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Content\Services\BlueprintService;
use App\Domain\Content\Services\FieldTypeRegistry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBlueprintRequest;
use App\Http\Requests\Admin\UpdateBlueprintRequest;
use App\Http\Resources\Api\BlueprintResource;
use App\Models\Tenant\Blueprint;
use Illuminate\Http\Request;

class BlueprintController extends Controller
{
    public function __construct(protected BlueprintService $blueprintService) {}

    public function index(Request $request)
    {
        $blueprints = Blueprint::where('tenant_id', tenant('id'))->with('fields')->paginate(20);

        if ($request->wantsJson() || $request->expectsJson()) {
            return BlueprintResource::collection($blueprints);
        }

        return response()->view('admin.blueprints.index', [
            'blueprints' => $blueprints,
            'fieldtypes' => FieldTypeRegistry::instance()->all(),
            'page-title' => 'Blueprints',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.blueprints.form', [
            'blueprint' => null,
            'fieldtypes' => FieldTypeRegistry::instance()->all(),
            'page-title' => 'Create Blueprint',
        ]);
    }

    public function store(StoreBlueprintRequest $request)
    {
        $blueprint = $this->blueprintService->createBlueprint($request->validated());

        return $this->redirectOrJson(
            $request,
            'admin.blueprints.index',
            ['data' => new BlueprintResource($blueprint)],
            "Blueprint \"{$blueprint->name}\" created."
        );
    }

    public function show(Request $request, string $id)
    {
        $blueprint = Blueprint::where('tenant_id', tenant('id'))->with('fields')->findOrFail($id);

        if ($request->wantsJson() || $request->expectsJson()) {
            return new BlueprintResource($blueprint);
        }

        return response()->view('admin.blueprints.show', [
            'blueprint' => $blueprint,
            'fieldtypes' => FieldTypeRegistry::instance()->all(),
            'page-title' => $blueprint->name,
        ]);
    }

    public function edit(Request $request, string $id)
    {
        $blueprint = Blueprint::where('tenant_id', tenant('id'))->with('fields')->findOrFail($id);

        return response()->view('admin.blueprints.form', [
            'blueprint' => $blueprint,
            'fieldtypes' => FieldTypeRegistry::instance()->all(),
            'page-title' => "Edit: {$blueprint->name}",
        ]);
    }

    public function update(UpdateBlueprintRequest $request, string $id)
    {
        $blueprint = Blueprint::where('tenant_id', tenant('id'))->findOrFail($id);
        $blueprint->update($request->validated());

        return $this->afterMutation(
            $request,
            'admin.blueprints.index',
            ['data' => new BlueprintResource($blueprint->fresh('fields'))],
            "Blueprint \"{$blueprint->name}\" updated."
        );
    }

    public function destroy(Request $request, string $id)
    {
        $blueprint = Blueprint::where('tenant_id', tenant('id'))->findOrFail($id);
        $name = $blueprint->name;
        $blueprint->delete();

        return $this->afterMutation(
            $request,
            'admin.blueprints.index',
            ['deleted' => true],
            "Blueprint \"{$name}\" deleted."
        );
    }

    public function addField(Request $request, string $id)
    {
        $blueprint = Blueprint::where('tenant_id', tenant('id'))->findOrFail($id);
        $field = $this->blueprintService->addField($blueprint, $request->all());

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($field, 201);
        }

        return redirect()->route('admin.blueprints.show', $id)->with('success', "Field \"{$field->label}\" added.");
    }

    public function validateData(Request $request, string $id)
    {
        $blueprint = Blueprint::where('tenant_id', tenant('id'))->findOrFail($id);
        $errors = $this->blueprintService->validateDataAgainstBlueprint($blueprint, $request->input('data', []));

        return response()->json(['valid' => empty($errors), 'errors' => $errors]);
    }
}

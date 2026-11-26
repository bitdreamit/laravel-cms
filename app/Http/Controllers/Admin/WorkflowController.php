<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Workflow\Services\WorkflowEngine;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreWorkflowRequest;
use App\Models\Tenant\Workflow;
use App\Models\Tenant\WorkflowInstance;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function __construct(protected WorkflowEngine $engine) {}

    public function index(Request $request)
    {
        $workflows = Workflow::where('tenant_id', tenant('id'))
            ->withCount(['instances' => function ($q) {
                $q->where('status', 'running');
            }])
            ->paginate(20);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($workflows);
        }

        return response()->view('admin.workflows.index', [
            'workflows' => $workflows,
            'page-title' => 'Workflows',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.workflows.form', [
            'workflow' => null,
            'page-title' => 'Create Workflow',
        ]);
    }

    public function store(StoreWorkflowRequest $request)
    {
        $data = $request->validated();
        $data['tenant_id'] = tenant('id');
        $data['created_by'] = auth()->id();

        $workflow = Workflow::create($data);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($workflow, 201);
        }

        return redirect()->route('admin.workflows.index')->with('success', 'Created successfully.');
    }

    public function show(Request $request, string $id)
    {
        $workflow = Workflow::where('tenant_id', tenant('id'))->findOrFail($id);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($workflow);
        }

        return response()->view('admin.workflows.show', [
            'workflow' => $workflow,
            'page-title' => "Workflow: {$workflow->name}",
        ]);
    }

    public function update(Request $request, string $id)
    {
        decode_request_json($request, ['definition', 'trigger_collections']);

        $workflow = Workflow::where('tenant_id', tenant('id'))->findOrFail($id);
        $workflow->update($request->only(['name', 'handle', 'description', 'definition', 'is_active', 'trigger_event', 'trigger_collections']));

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($workflow);
        }

        return redirect()->route('admin.workflows.index')->with('success', 'Updated successfully.');
    }

    public function destroy(Request $request, string $id)
    {
        $workflow = Workflow::where('tenant_id', tenant('id'))->findOrFail($id);
        $workflow->delete();

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('admin.workflows.index')->with('success', 'Deleted successfully.');
    }

    public function start(Request $request, string $id)
    {
        $workflow = Workflow::where('tenant_id', tenant('id'))->findOrFail($id);

        $request->validate([
            'entry_id' => 'required|uuid',
            'initial_context' => 'array',
        ]);

        $instance = $this->engine->start($workflow, $request->input('entry_id'), $request->input('initial_context', []));

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($instance, 201);
        }

        return redirect()->route('admin.workflows.show', $id)->with('success', 'Workflow started.');
    }

    public function advance(Request $request, string $instanceId)
    {
        $instance = WorkflowInstance::where('tenant_id', tenant('id'))->findOrFail($instanceId);

        $request->validate([
            'action' => 'required|string|in:approve,reject,request_changes,start,done,true,false',
            'comment' => 'nullable|string',
        ]);

        $instance = $this->engine->advance($instance, $request->input('action'), auth()->id(), $request->input('comment'));

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($instance);
        }

        return redirect()->back()->with('success', 'Workflow instance advanced.');
    }

    public function cancel(Request $request, string $instanceId)
    {
        $instance = WorkflowInstance::where('tenant_id', tenant('id'))->findOrFail($instanceId);
        $this->engine->cancel($instance, auth()->id(), $request->input('reason', 'Cancelled by user.'));

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($instance);
        }

        return redirect()->back()->with('success', 'Workflow instance cancelled.');
    }
}

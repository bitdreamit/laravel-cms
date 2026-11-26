<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Segment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SegmentController extends Controller
{
    public function index(Request $request)
    {
        $segments = Segment::where('tenant_id', tenant('id'))->paginate(20);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($segments);
        }

        return response()->view('admin.segments.index', [
            'segments' => $segments,
            'page-title' => 'Segments',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.segments.form', [
            'segment' => null,
            'page-title' => 'Create Segment',
        ]);
    }

    public function store(Request $request)
    {
        decode_request_json($request, ['rules']);

        $data = $request->validate([
            'name' => 'required|string|max:200',
            'handle' => 'required|string|max:100',
            'description' => 'nullable|string',
            'rules' => 'required|array',
            'is_dynamic' => 'boolean',
        ]);

        $segment = Segment::create(array_merge($data, [
            'id' => Str::uuid(),
            'tenant_id' => tenant('id'),
        ]));

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($segment, 201);
        }

        return redirect()->route('admin.segments.index')->with('success', 'Created successfully.');
    }

    public function show(string $id)
    {
        $segment = Segment::where('tenant_id', tenant('id'))->findOrFail($id);
        return response()->json($segment);
    }

    public function update(Request $request, string $id)
    {
        $segment = Segment::where('tenant_id', tenant('id'))->findOrFail($id);
        $segment->update($request->only(['name', 'description', 'rules', 'is_dynamic']));
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($segment);
        }

        return redirect()->route('admin.segments.index')->with('success', 'Updated successfully.');
    }

    public function destroy(string $id)
    {
        $segment = Segment::where('tenant_id', tenant('id'))->findOrFail($id);
        $segment->delete();
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('admin.segments.index')->with('success', 'Deleted successfully.');
    }
}

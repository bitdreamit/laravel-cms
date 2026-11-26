<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\ImportJob;
use App\Models\Tenant\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ImportController extends Controller
{
    public function index(Request $request)
    {
        $jobs = ImportJob::where('tenant_id', tenant('id'))->orderByDesc('created_at')->paginate(20);

        return $this->respond($request, 'admin.imports.index', [
            'jobs' => $jobs,
            'collections' => Collection::where('tenant_id', tenant('id'))->orderBy('name')->get(),
            'page-title' => 'Import / Export',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'source_type' => 'required|in:wordpress,csv,json,xml',
            'collection_handle' => 'required|string',
            'source_file' => 'required|file|max:51200',
            'config' => 'nullable|array',
        ]);

        $file = $request->file('source_file');
        $path = $file->storeAs('imports', Str::uuid() . '.' . $file->getClientOriginalExtension());

        $job = ImportJob::create([
            'tenant_id' => tenant('id'),
            'source_type' => $data['source_type'],
            'source_file' => $path,
            'collection_handle' => $data['collection_handle'],
            'status' => 'pending',
            'user_id' => auth()->id(),
            'config' => $data['config'] ?? [],
        ]);

        // Dispatch the import job
        \App\Jobs\ProcessImport::dispatch($job->id);

        return $this->redirectOrJson(
            $request,
            'admin.imports.index',
            ['data' => $job],
            'Import job queued.'
        );
    }

    public function show(Request $request, string $id)
    {
        $job = ImportJob::where('tenant_id', tenant('id'))->findOrFail($id);

        return $this->respond($request, 'admin.imports.show', [
            'job' => $job,
            'page-title' => "Import Job {$job->id}",
        ]);
    }

    public function destroy(Request $request, string $id)
    {
        $job = ImportJob::where('tenant_id', tenant('id'))->findOrFail($id);
        $job->delete();

        return $this->afterMutation(
            $request,
            'admin.imports.index',
            ['deleted' => true],
            'Import job deleted.'
        );
    }
}

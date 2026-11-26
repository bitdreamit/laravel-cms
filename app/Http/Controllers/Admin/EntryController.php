<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Content\Services\EntryService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEntryRequest;
use App\Http\Requests\Admin\UpdateEntryRequest;
use App\Http\Resources\Api\EntryResource;
use App\Models\Tenant\Collection;
use App\Models\Tenant\Entry;
use Illuminate\Http\Request;

class EntryController extends Controller
{
    public function __construct(protected EntryService $entryService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['collection_id', 'status', 'search', 'sort', 'direction']);
        $entries = $this->entryService->list($filters, (int) $request->input('per_page', 15));

        if ($request->wantsJson() || $request->expectsJson()) {
            return EntryResource::collection($entries);
        }

        return response()->view('admin.entries.index', [
            'entries' => $entries,
            'collections' => Collection::where('tenant_id', tenant('id'))->orderBy('name')->get(),
            'filters' => $filters,
            'page-title' => 'Entries',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.entries.form', [
            'entry' => null,
            'collections' => Collection::where('tenant_id', tenant('id'))->orderBy('name')->get(),
            'blueprints' => \App\Models\Tenant\Blueprint::where('tenant_id', tenant('id'))->orderBy('name')->get(),
            'page-title' => 'Create Entry',
        ]);
    }

    public function store(StoreEntryRequest $request)
    {
        $entry = $this->entryService->create($request->validated());

        return $this->redirectOrJson(
            $request,
            'admin.entries.index',
            ['data' => new EntryResource($entry)],
            "Entry \"{$entry->title}\" created."
        );
    }

    public function show(Request $request, string $id)
    {
        $entry = $this->entryService->get($id);
        abort_unless($entry, 404);

        if ($request->wantsJson() || $request->expectsJson()) {
            return new EntryResource($entry);
        }

        return response()->view('admin.entries.show', [
            'entry' => $entry,
            'revisions' => $entry->revisions()->orderByDesc('revision_number')->take(10)->get(),
            'page-title' => $entry->title,
        ]);
    }

    public function edit(Request $request, string $id)
    {
        $entry = $this->entryService->get($id);
        abort_unless($entry, 404);

        if ($request->wantsJson() || $request->expectsJson()) {
            return new EntryResource($entry);
        }

        return response()->view('admin.entries.form', [
            'entry' => $entry,
            'collections' => Collection::where('tenant_id', tenant('id'))->orderBy('name')->get(),
            'blueprints' => \App\Models\Tenant\Blueprint::where('tenant_id', tenant('id'))->orderBy('name')->get(),
            'page-title' => "Edit: {$entry->title}",
        ]);
    }

    public function update(UpdateEntryRequest $request, string $id)
    {
        $entry = $this->entryService->get($id);
        abort_unless($entry, 404);

        $entry = $this->entryService->update($entry, $request->validated());

        return $this->afterMutation(
            $request,
            'admin.entries.index',
            ['data' => new EntryResource($entry)],
            "Entry \"{$entry->title}\" updated."
        );
    }

    public function destroy(Request $request, string $id)
    {
        $entry = $this->entryService->get($id);
        abort_unless($entry, 404);
        $title = $entry->title;
        $this->entryService->delete($entry);

        return $this->afterMutation(
            $request,
            'admin.entries.index',
            ['deleted' => true],
            "Entry \"{$title}\" deleted."
        );
    }

    public function publish(Request $request, string $id)
    {
        $entry = $this->entryService->get($id);
        abort_unless($entry, 404);
        $entry = $this->entryService->publish($entry);

        return $this->afterMutation(
            $request,
            'admin.entries.index',
            ['data' => new EntryResource($entry)],
            "Entry \"{$entry->title}\" published."
        );
    }

    public function schedule(Request $request, string $id)
    {
        $entry = $this->entryService->get($id);
        abort_unless($entry, 404);

        $data = $request->validate(['scheduled_at' => 'required|date|after:now']);
        $entry = $this->entryService->schedule($entry, $data['scheduled_at']);

        return $this->afterMutation(
            $request,
            'admin.entries.index',
            ['data' => new EntryResource($entry)],
            "Entry \"{$entry->title}\" scheduled for {$data['scheduled_at']}."
        );
    }

    public function duplicate(Request $request, string $id)
    {
        $entry = $this->entryService->get($id);
        abort_unless($entry, 404);
        $newEntry = $this->entryService->duplicate($entry);

        return $this->afterMutation(
            $request,
            'admin.entries.index',
            ['data' => new EntryResource($newEntry)],
            "Entry duplicated as \"{$newEntry->title}\"."
        );
    }

    public function restoreRevision(Request $request, string $id)
    {
        $entry = $this->entryService->get($id);
        abort_unless($entry, 404);

        $data = $request->validate(['revision_id' => 'required|uuid']);
        $entry = $this->entryService->restoreRevision($entry, $data['revision_id']);

        return $this->afterMutation(
            $request,
            'admin.entries.index',
            ['data' => new EntryResource($entry)],
            'Revision restored.'
        );
    }

    public function revisions(Request $request, string $id)
    {
        $entry = $this->entryService->get($id);
        abort_unless($entry, 404);

        $revisions = $entry->revisions()->orderByDesc('revision_number')->get();

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($revisions);
        }

        return response()->view('admin.entries.revisions', [
            'entry' => $entry,
            'revisions' => $revisions,
            'page-title' => "Revisions: {$entry->title}",
        ]);
    }
}

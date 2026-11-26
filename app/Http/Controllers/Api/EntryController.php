<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Domain\Content\Services\EntryService;
use App\Http\Resources\Api\EntryResource;
use Illuminate\Http\Request;

class EntryController extends Controller
{
    public function __construct(protected EntryService $entryService) {}

    /**
     * Public read endpoint — list entries in a collection.
     */
    public function index(Request $request, string $handle)
    {
        $collection = \App\Models\Tenant\Collection::where('tenant_id', tenant('id'))
            ->where('handle', $handle)
            ->firstOrFail();

        $filters = $request->only(['status', 'search', 'sort', 'direction']);
        $filters['collection_id'] = $collection->id;

        // Anonymous visitors only ever see published entries.
        if (! $request->user()) {
            $filters['status'] = 'published';
        }

        $entries = $this->entryService->list($filters, (int) $request->input('per_page', 20));

        return EntryResource::collection($entries);
    }

    /**
     * Public read endpoint — single entry by slug.
     */
    public function show(Request $request, string $handle, string $slug)
    {
        $entry = $this->entryService->getBySlug($slug, $handle);

        abort_unless($entry, 404);

        // Anonymous visitors can only see published entries.
        if (! $request->user() && $entry->status !== 'published') {
            abort(404);
        }

        return new EntryResource($entry);
    }

    /**
     * Authenticated store (Sanctum-protected).
     */
    public function store(Request $request, string $handle)
    {
        $collection = \App\Models\Tenant\Collection::where('tenant_id', tenant('id'))
            ->where('handle', $handle)
            ->firstOrFail();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'status' => 'in:draft,published,scheduled',
            'data' => 'nullable|array',
            'published_at' => 'nullable|date',
        ]);

        $data['collection_id'] = $collection->id;
        $entry = $this->entryService->create($data);

        return new EntryResource($entry);
    }

    /**
     * Authenticated update (Sanctum-protected).
     */
    public function update(Request $request, string $handle, string $slug)
    {
        $entry = $this->entryService->getBySlug($slug, $handle);
        abort_unless($entry, 404);

        $data = $request->validate([
            'title' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255',
            'status' => 'in:draft,published,scheduled',
            'data' => 'nullable|array',
        ]);

        $entry = $this->entryService->update($entry, $data);

        return new EntryResource($entry);
    }

    /**
     * Authenticated delete (Sanctum-protected).
     */
    public function destroy(Request $request, string $handle, string $slug)
    {
        $entry = $this->entryService->getBySlug($slug, $handle);
        abort_unless($entry, 404);

        $this->entryService->delete($entry);

        return response()->noContent();
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Content\Repositories\Interfaces\CollectionRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCollectionRequest;
use App\Http\Requests\Admin\UpdateCollectionRequest;
use App\Http\Resources\Api\CollectionResource;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function __construct(protected CollectionRepositoryInterface $collections) {}

    public function index(Request $request)
    {
        $collections = $this->collections->all();

        if ($request->wantsJson() || $request->expectsJson()) {
            return CollectionResource::collection($collections);
        }

        return response()->view('admin.collections.index', [
            'collections' => $collections,
            'page-title' => 'Collections',
        ]);
    }

    public function create(Request $request)
    {
        return $this->respond($request, 'admin.collections.form', [
            'collection' => null,
            'page-title' => 'Create Collection',
        ]);
    }

    public function store(StoreCollectionRequest $request)
    {
        $collection = $this->collections->create($request->validated());

        return $this->redirectOrJson(
            $request,
            'admin.collections.index',
            ['data' => new CollectionResource($collection)],
            "Collection \"{$collection->name}\" created."
        );
    }

    public function show(Request $request, string $id)
    {
        $collection = $this->collections->find($id);
        abort_unless($collection, 404);

        return $this->respond($request, 'admin.collections.show', [
            'collection' => $collection,
            'resource' => new CollectionResource($collection),
            'page-title' => $collection->name,
        ]);
    }

    public function edit(Request $request, string $id)
    {
        $collection = $this->collections->find($id);
        abort_unless($collection, 404);

        return $this->respond($request, 'admin.collections.form', [
            'collection' => $collection,
            'page-title' => "Edit: {$collection->name}",
        ]);
    }

    public function update(UpdateCollectionRequest $request, string $id)
    {
        $collection = $this->collections->find($id);
        abort_unless($collection, 404);
        $collection = $this->collections->update($collection, $request->validated());

        return $this->afterMutation(
            $request,
            'admin.collections.index',
            ['data' => new CollectionResource($collection)],
            "Collection \"{$collection->name}\" updated."
        );
    }

    public function destroy(Request $request, string $id)
    {
        $collection = $this->collections->find($id);
        abort_unless($collection, 404);
        $this->collections->delete($collection);

        return $this->afterMutation(
            $request,
            'admin.collections.index',
            ['deleted' => true],
            "Collection \"{$collection->name}\" deleted."
        );
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Redirect;
use Illuminate\Http\Request;

class RedirectController extends Controller
{
    public function index(Request $request)
    {
        $redirects = Redirect::where('tenant_id', tenant('id'))->paginate(20);

        return $this->respond($request, 'admin.redirects.index', [
            'redirects' => $redirects,
            'page-title' => 'Redirects',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.redirects.form', [
            'redirect' => null,
            'page-title' => 'Create Redirect',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'source_url' => ['required', 'string', 'max:255',
                \Illuminate\Validation\Rule::unique('redirects', 'source_url')
                    ->where(fn ($q) => $q->where('tenant_id', tenant('id')))
                    ->ignore($request->route('redirect')),
            ],
            'destination_url' => 'required|string|max:255',
            'status_code' => 'integer|in:301,302,303,307,308',
            'is_active' => 'boolean',
        ]);

        $redirect = Redirect::create(array_merge($data, [
            'tenant_id' => tenant('id'),
            'status_code' => $data['status_code'] ?? 301,
            'is_active' => $data['is_active'] ?? true,
        ]));

        return $this->redirectOrJson(
            $request,
            'admin.redirects.index',
            ['data' => $redirect],
            "Redirect from \"{$redirect->source_url}\" created."
        );
    }

    public function show(Request $request, string $id)
    {
        $redirect = Redirect::where('tenant_id', tenant('id'))->findOrFail($id);

        return $this->respond($request, 'admin.redirects.form', [
            'redirect' => $redirect,
            'page-title' => "Redirect: {$redirect->source_url}",
        ]);
    }

    public function edit(Request $request, string $id)
    {
        return $this->show($request, $id);
    }

    public function update(Request $request, string $id)
    {
        $redirect = Redirect::where('tenant_id', tenant('id'))->findOrFail($id);
        $redirect->update($request->only(['source_url', 'destination_url', 'status_code', 'is_active']));

        return $this->afterMutation(
            $request,
            'admin.redirects.index',
            ['data' => $redirect],
            'Redirect updated.'
        );
    }

    public function destroy(Request $request, string $id)
    {
        $redirect = Redirect::where('tenant_id', tenant('id'))->findOrFail($id);
        $redirect->delete();

        return $this->afterMutation(
            $request,
            'admin.redirects.index',
            ['deleted' => true],
            'Redirect deleted.'
        );
    }
}

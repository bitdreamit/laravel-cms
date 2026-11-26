<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Central\Tenant;
use App\Models\Central\Domain;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $query = Tenant::with(['plan', 'currentTheme']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%");
        }

        $tenants = $query->orderByDesc('created_at')->paginate(20);

        return $this->respond($request, 'platform.tenants.index', [
            'tenants' => $tenants,
            'page-title' => 'Tenants',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('platform.tenants.form', [
            'tenant' => null,
            'plans' => \App\Models\Central\BillingPlan::where('is_active', true)->orderBy('sort_order')->get(),
            'page-title' => 'Create Tenant',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'slug' => 'required|string|max:100|unique:tenants,slug',
            'plan_id' => 'nullable|uuid|exists:billing_plans,id',
            'status' => 'in:active,trial,suspended,cancelled',
            'domain' => 'nullable|string|unique:domains,domain',
        ]);

        $tenant = Tenant::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'plan_id' => $data['plan_id'] ?? null,
            'status' => $data['status'] ?? 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);

        if (! empty($data['domain'])) {
            Domain::create([
                'tenant_id' => $tenant->id,
                'domain' => $data['domain'],
                'is_primary' => true,
                'dns_verification_status' => 'verified',
                'dns_verified_at' => now(),
                'status' => 'active',
            ]);
        }

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($tenant, 201);
        }

        return redirect()->route('platform.tenants.index')->with('success', "Tenant \"{$tenant->name}\" created.");
    }

    public function show(Request $request, string $id)
    {
        $tenant = Tenant::with(['plan', 'currentTheme', 'domains'])->findOrFail($id);

        return $this->respond($request, 'platform.tenants.show', [
            'tenant' => $tenant,
            'page-title' => $tenant->name,
        ]);
    }

    public function edit(Request $request, string $id)
    {
        $tenant = Tenant::with(['plan', 'domains'])->findOrFail($id);

        return response()->view('platform.tenants.form', [
            'tenant' => $tenant,
            'plans' => \App\Models\Central\BillingPlan::where('is_active', true)->orderBy('sort_order')->get(),
            'page-title' => "Edit: {$tenant->name}",
        ]);
    }

    public function update(Request $request, string $id)
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->update($request->only(['name', 'plan_id', 'status', 'data']));

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($tenant);
        }

        return redirect()->route('platform.tenants.index')->with('success', "Tenant \"{$tenant->name}\" updated.");
    }

    public function destroy(Request $request, string $id)
    {
        $tenant = Tenant::findOrFail($id);
        $name = $tenant->name;
        $tenant->update(['status' => 'cancelled']);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('platform.tenants.index')->with('success', "Tenant \"{$name}\" cancelled.");
    }

    public function suspend(Request $request, string $id)
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->update(['status' => 'suspended']);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['message' => 'Tenant suspended.']);
        }

        return redirect()->route('platform.tenants.index')->with('success', "Tenant \"{$tenant->name}\" suspended.");
    }

    public function reactivate(Request $request, string $id)
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->update(['status' => 'active']);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['message' => 'Tenant reactivated.']);
        }

        return redirect()->route('platform.tenants.index')->with('success', "Tenant \"{$tenant->name}\" reactivated.");
    }
}

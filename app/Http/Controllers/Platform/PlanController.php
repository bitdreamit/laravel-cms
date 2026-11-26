<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Central\BillingPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $plans = BillingPlan::orderBy('sort_order')->paginate(20);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($plans);
        }

        return response()->view('platform.plans.index', [
            'plans' => $plans,
            'page-title' => 'Billing Plans',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'slug' => 'required|string|max:100|unique:billing_plans,slug',
            'description' => 'nullable|string',
            'price_monthly' => 'required|numeric|min:0',
            'price_yearly' => 'required|numeric|min:0',
            'currency' => 'string|size:3',
            'max_domains' => 'nullable|integer',
            'max_admin_users' => 'integer|min:1',
            'max_storage_mb' => 'integer|min:1',
            'max_themes' => 'integer|min:1',
            'theme_marketplace_access' => 'boolean',
            'white_label_allowed' => 'boolean',
            'custom_css_allowed' => 'boolean',
            'features' => 'nullable|array',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        $plan = BillingPlan::create(array_merge($data, ['id' => (string) Str::uuid()]));

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($plan, 201);
        }

        return redirect()->route('platform.plans.index')->with('success', "Plan \"{$plan->name}\" created.");
    }

    public function show(Request $request, string $id)
    {
        $plan = BillingPlan::findOrFail($id);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($plan);
        }

        return response()->view('platform.plans.show', [
            'plan' => $plan,
            'page-title' => "Plan: {$plan->name}",
        ]);
    }

    public function update(Request $request, string $id)
    {
        $plan = BillingPlan::findOrFail($id);
        $plan->update($request->all());

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($plan);
        }

        return redirect()->route('platform.plans.index')->with('success', "Plan \"{$plan->name}\" updated.");
    }

    public function destroy(Request $request, string $id)
    {
        $plan = BillingPlan::findOrFail($id);
        $plan->update(['is_active' => false]);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('platform.plans.index')->with('success', "Plan \"{$plan->name}\" deactivated.");
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\BillingPlan;
use App\Models\Central\Invoice;
use App\Models\Central\Subscription;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function currentPlan(Request $request)
    {
        $tenant = tenant();
        $plan = $tenant->plan;
        $subscription = Subscription::where('tenant_id', $tenant->id)->where('status', 'active')->first();

        $payload = [
            'plan' => $plan,
            'subscription' => $subscription,
            'usage' => [
                'domains' => $tenant->domains()->count(),
                'max_domains' => $plan?->max_domains,
                'users' => \DB::table('tenant_users')->where('tenant_id', $tenant->id)->count(),
                'max_admin_users' => $plan?->max_admin_users,
                'themes_installed' => 1,
                'max_themes' => $plan?->max_themes,
            ],
        ];

        return $this->respond($request, 'admin.billing.index', [
            'plan' => $plan,
            'subscription' => $subscription,
            'usage' => $payload['usage'],
            'page-title' => 'Billing',
        ]);
    }

    public function invoices(Request $request)
    {
        $invoices = Invoice::where('tenant_id', tenant('id'))->orderByDesc('issued_at')->paginate(20);

        return $this->respond($request, 'admin.billing.invoices', [
            'invoices' => $invoices,
            'page-title' => 'Invoices',
        ]);
    }

    public function showInvoice(Request $request, string $id)
    {
        $invoice = Invoice::where('tenant_id', tenant('id'))->with(['lineItems', 'payments'])->findOrFail($id);

        return $this->respond($request, 'admin.billing.invoice', [
            'invoice' => $invoice,
            'page-title' => "Invoice {$invoice->number}",
        ]);
    }

    public function downloadInvoice(string $id)
    {
        $invoice = Invoice::where('tenant_id', tenant('id'))->with(['lineItems', 'tenant'])->findOrFail($id);

        // Generate PDF invoice (in production, use barryvdh/laravel-dompdf or laravel-snappy)
        $html = view('admin.billing.invoice', ['invoice' => $invoice])->render();
        return response($html, 200, ['Content-Type' => 'text/html']);
    }

    public function paymentMethods(Request $request)
    {
        // Return saved payment methods (in production, integrate with Stripe customer object)
        return $this->respond($request, 'admin.billing.payment-methods', [
            'methods' => [],
            'page-title' => 'Payment Methods',
        ]);
    }

    public function plans(Request $request)
    {
        $plans = BillingPlan::where('is_active', true)->orderBy('sort_order')->get();

        return $this->respond($request, 'admin.billing.plans', [
            'plans' => $plans,
            'currentPlan' => tenant()->plan,
            'page-title' => 'Plans',
        ]);
    }

    public function changePlan(Request $request)
    {
        $data = $request->validate(['plan_id' => 'required|uuid|exists:billing_plans,id']);
        $tenant = tenant();
        $tenant->update(['plan_id' => $data['plan_id']]);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['message' => 'Plan changed successfully.']);
        }

        return redirect()->route('admin.billing.plans')->with('success', 'Plan changed successfully.');
    }
}

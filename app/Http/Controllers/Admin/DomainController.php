<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Dns\Jobs\OrderSslCertificateJob;
use App\Domain\Dns\Jobs\VerifyDomainDnsJob;
use App\Domain\Dns\Services\DnsVerificationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDomainRequest;
use App\Http\Resources\Api\DomainResource;
use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use App\Models\Central\Theme;
use App\Models\Tenant\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DomainController extends Controller
{
    public function __construct(protected DnsVerificationService $dnsService) {}

    public function index(Request $request)
    {
        $domains = Domain::where('tenant_id', tenant('id'))
            ->with(['sslCertificate', 'theme'])
            ->orderByDesc('created_at')
            ->paginate(20);

        if ($request->wantsJson() || $request->expectsJson()) {
            return DomainResource::collection($domains);
        }

        return response()->view('admin.domains.index', [
            'domains' => $domains,
            'themes' => Theme::orderBy('name')->get(),
            'sites' => Site::where('tenant_id', tenant('id'))->get(),
            'page-title' => 'Domains',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.domains.form', [
            'domain' => null,
            'themes' => Theme::orderBy('name')->get(),
            'sites' => Site::where('tenant_id', tenant('id'))->get(),
            'page-title' => 'Add Domain',
        ]);
    }

    public function store(StoreDomainRequest $request)
    {
        $data = $request->validated();
        $data['tenant_id'] = tenant('id');
        $data['dns_verification_status'] = 'unverified';

        // Detect wildcard
        if (str_starts_with($data['domain'], '*.')) {
            $data['is_wildcard'] = true;
            $data['wildcard_parent'] = substr($data['domain'], 2);
        }

        $domain = Domain::create($data);

        // Create DNS verification job
        $verificationJob = $this->dnsService->createVerificationJob($domain);
        VerifyDomainDnsJob::dispatch($verificationJob->id);

        if ($request->wantsJson() || $request->expectsJson()) {
            return new DomainResource($domain);
        }

        return redirect()->route('admin.domains.index')->with('success', "Domain \"{$domain->domain}\" added — DNS verification queued.");
    }

    public function show(Request $request, string $id)
    {
        $domain = Domain::where('tenant_id', tenant('id'))->findOrFail($id);

        if ($request->wantsJson() || $request->expectsJson()) {
            return new DomainResource($domain->load(['sslCertificate', 'theme']));
        }

        return response()->view('admin.domains.form', [
            'domain' => $domain->load(['sslCertificate', 'theme']),
            'themes' => Theme::orderBy('name')->get(),
            'sites' => Site::where('tenant_id', tenant('id'))->get(),
            'page-title' => "Domain: {$domain->domain}",
        ]);
    }

    public function edit(Request $request, string $id)
    {
        return $this->show($request, $id);
    }

    public function update(Request $request, string $id)
    {
        $domain = Domain::where('tenant_id', tenant('id'))->findOrFail($id);
        $domain->update($request->only([
            'is_primary', 'theme_id', 'site_id', 'default_collection_handle',
            'route_prefix', 'config', 'status', 'redirect_target',
            'analytics_property_id',
        ]));

        if ($request->wantsJson() || $request->expectsJson()) {
            return new DomainResource($domain->load(['sslCertificate', 'theme']));
        }

        return redirect()->route('admin.domains.index')->with('success', "Domain \"{$domain->domain}\" updated.");
    }

    public function destroy(Request $request, string $id)
    {
        $domain = Domain::where('tenant_id', tenant('id'))->findOrFail($id);
        $name = $domain->domain;

        // Free SSL certificate association
        $domain->update(['ssl_certificate_id' => null, 'ssl_status' => 'pending']);

        $domain->delete();

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('admin.domains.index')->with('success', "Domain \"{$name}\" removed.");
    }

    public function verifyDns(Request $request, string $id)
    {
        $domain = Domain::where('tenant_id', tenant('id'))->findOrFail($id);

        $job = $domain->dnsVerificationJobs()->where('status', 'pending')->latest()->first();

        if (! $job) {
            $job = $this->dnsService->createVerificationJob($domain);
        }

        VerifyDomainDnsJob::dispatch($job->id);

        $payload = [
            'message' => 'DNS verification started.',
            'instructions' => $this->dnsService->getInstructions($job),
        ];

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($payload);
        }

        return redirect()->route('admin.domains.index')
            ->with('success', "DNS verification started for \"{$domain->domain}\".");
    }

    public function requestSsl(Request $request, string $id)
    {
        $domain = Domain::where('tenant_id', tenant('id'))->findOrFail($id);

        if (! $domain->isVerified()) {
            $message = 'Domain must be DNS-verified before SSL can be issued.';

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json(['error' => $message], 422);
            }

            return redirect()->route('admin.domains.index')->with('error', $message);
        }

        OrderSslCertificateJob::dispatch($domain->id);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['message' => 'SSL certificate order queued.']);
        }

        return redirect()->route('admin.domains.index')->with('success', "SSL certificate order queued for \"{$domain->domain}\".");
    }

    public function renewSsl(Request $request, string $id)
    {
        $domain = Domain::where('tenant_id', tenant('id'))->findOrFail($id);
        OrderSslCertificateJob::dispatch($domain->id);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['message' => 'SSL renewal queued.']);
        }

        return redirect()->route('admin.domains.index')->with('success', "SSL renewal queued for \"{$domain->domain}\".");
    }

    public function activateTheme(Request $request, string $id)
    {
        $domain = Domain::where('tenant_id', tenant('id'))->findOrFail($id);
        $data = $request->validate(['theme_id' => 'required|uuid|exists:themes,id']);
        $domain->update(['theme_id' => $data['theme_id']]);
        $theme = Theme::find($data['theme_id']);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'message' => "Theme '{$theme?->name}' applied to domain.",
                'domain' => new DomainResource($domain),
            ]);
        }

        return redirect()->route('admin.domains.index')->with('success', "Theme applied to \"{$domain->domain}\".");
    }

    public function activateSite(Request $request, string $id)
    {
        $domain = Domain::where('tenant_id', tenant('id'))->findOrFail($id);
        $data = $request->validate(['site_id' => 'required|uuid']);
        $domain->update(['site_id' => $data['site_id']]);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['message' => 'Site bound to domain.', 'domain' => new DomainResource($domain)]);
        }

        return redirect()->route('admin.domains.index')->with('success', "Site bound to \"{$domain->domain}\".");
    }
}

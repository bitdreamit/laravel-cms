<?php

/**
 * CMS V6 Helper Functions
 *
 * These functions are in the global namespace so they can be called
 * from anywhere in the application without namespace prefixes.
 */

if (! function_exists('tenant_has_feature')) {
    /**
     * Check if the current tenant has a specific V4 feature enabled.
     */
    function tenant_has_feature(string $feature): bool
    {
        if (! function_exists('tenancy') || ! tenancy()->initialized) {
            return false;
        }

        $tenant = tenant();
        if (! $tenant) return false;

        // stancl VirtualColumn: attributes like `features` are stored inside
        // the JSON `data` column and decoded back onto the model, so read
        // them as virtual attributes (with a fallback for legacy writes).
        $features = $tenant->features ?? data_get($tenant->data, 'features', []);

        // V4 features are off by default
        $v4Features = [
            'multi_domain', 'connector', 'workflow_engine', 'ab_testing',
            'collab_editing', 'ai_rag', 'personalization', 'saml_sso',
            'scim_provisioning', 'audit_streaming', 'form_analytics',
        ];

        if (! in_array($feature, $v4Features)) {
            return true; // V3 features are always on
        }

        return in_array($feature, $features);
    }
}

if (! function_exists('current_domain')) {
    /**
     * Get the current domain model (V4).
     */
    function current_domain(): ?\App\Models\Central\Domain
    {
        return app()->bound('current.domain') ? (app()->bound('current.domain') ? app('current.domain') : null) : null;
    }
}

if (! function_exists('current_theme')) {
    /**
     * Get the current theme model.
     */
    function current_theme(): ?\App\Models\Central\Theme
    {
        return app()->bound('current.theme') ? (app()->bound('current.theme') ? app('current.theme') : null) : null;
    }
}

if (! function_exists('current_site')) {
    /**
     * Get the current site (locale) model (V4).
     */
    function current_site(): ?\App\Models\Tenant\Site
    {
        return app()->bound('current.site') ? (app()->bound('current.site') ? app('current.site') : null) : null;
    }
}

if (! function_exists('wildcard_segment')) {
    /**
     * Get the wildcard segment from the request (e.g. "shop" from "shop.example.com").
     */
    function wildcard_segment(): ?string
    {
        return request()->attributes->get('wildcard_segment');
    }
}

if (! function_exists('decode_request_json')) {
    /**
     * Decode JSON string fields sent from HTML textareas into arrays before
     * validation. Safe on missing/invalid JSON (leaves value untouched so
     * validation reports a proper error instead of a fatal).
     */
    function decode_request_json(\Illuminate\Http\Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            $value = $request->input($field);
            if (is_string($value) && trim($value) !== '') {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $request->merge([$field => $decoded]);
                }
            }
        }
    }
}

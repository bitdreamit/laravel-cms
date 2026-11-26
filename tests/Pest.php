<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/
uses(\Tests\TestCase::class)->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/
expect()->extend('toBeOneOf', function (array $expected) {
    return in_array($this->value, $expected);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/
function createTenantWithFeature(string $feature): \App\Models\Central\Tenant
{
    // stancl VirtualColumn: pass virtual attributes directly — writing
    // $tenant->data = [...] is silently discarded on save.
    return \App\Models\Central\Tenant::factory()->create([
        'status' => 'active',
        'features' => [$feature],
    ]);
}

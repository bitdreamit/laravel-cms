# Fixes & Completion Report — V4 → 100% Workable

This document lists every defect found and fixed, and every missing feature
completed, when making this codebase fully work at runtime (verified in a
sandboxed environment with fresh installs).

**Verification status:**

| Suite | Result |
|---|---|
| Pest automated tests (`php artisan test`) | 33 passed |
| HTTP smoke test (56 endpoints incl. multi-domain) | 56 passed |
| CRUD write test (13 real POST flows through admin) | 13 passed |
| Fresh install from zip → composer → migrate → seed → serve | all 200 |

---

## 1. Application bootstrap (app could not boot at all)

- `config/app.php` referenced two provider classes that did not exist:
  `App\Providers\AppServiceProvider` and `App\Providers\FortifyServiceProvider`
  → fatal error during `composer install` / `artisan package:discover`.
  Created `AppServiceProvider`; removed the bogus Fortify reference.
- Missing `bootstrap/cache` directory → package discovery failed.
- Missing `APP_KEY` → every request 500'd (`MissingAppKeyException`).

## 2. Runtime-fatal bugs (500 errors on live pages)

- **Tailwind v4 collision:** a custom Blade directive `@theme` hijacked
  Tailwind's own `@theme { … }` CSS syntax used by Laravel's health page →
  `Cannot use [] for reading` fatal on `/up`. Renamed directives to
  `@themeSetting` / `@ifThemeSetting` with guards.
- **spatie/permission + UUID schema mismatch:** migrations use UUID primary
  keys for roles/permissions but the package assumed auto-increment integers
  → `syncPermissions()` inserted mangled integer IDs → FK violations during
  seeding. Created UUID-enabled `App\Models\Tenant\Role` / `Permission` and
  the missing `config/permission.php` (teams mode enabled, `cache.key` fixed).
- **`Central\User` could not persist:** UUID PK column (`users.id NOT NULL`)
  but no ID generation → NOT NULL violations. Added `HasUuids` to the model.
- **Same defect in 64 models** — every model with a UUID PK now generates IDs
  automatically (`HasUuids`).
- **Ambiguous SQL in platform dashboard:** `where('status')` across a joined
  `subscriptions`/`tenants` query → ambiguous column error. Qualified both.
- **Telescope writing to non-existent tables** masked real errors on every
  request → documented `TELESCOPE_ENABLED=false` for quick start.
- **Blade `route()` names used in views that did not exist** (e.g.
  `admin.entries.duplicate`) → 500s on the entries page. Renamed all custom
  action routes and added names to routes that had none; audited all
  `route()` calls across views against `route:list --json`.
- **`FieldTypeRegistry` referenced without import** in BlueprintController.
- **Billing gateways crashed when unconfigured:** typed string properties
  received `null` from config → TypeError. All three gateways (Stripe,
  SSLCommerz, bKash) are now null-safe.
- **`ConditionEvaluator` used a nonexistent Twig class**
  (`Twig\Sandbox\Extension\SandboxExtension` → `Twig\Extension\SandboxExtension`).
- **`SslCertificate::shouldRenew()`** broke under Carbon 3's signed
  `diffInDays` (future dates gave negative values) → certificates scheduled
  to renew immediately. Uses `abs()` now.
- **JSON textareas failed validation everywhere:** content editor, globals,
  form builder, segments, personalization rules, audit streams, workflow
  definitions, experiments — HTML forms submit JSON strings while validation
  expected arrays. Added `decode_request_json()` helper + wired into all
  FormRequests/controllers.
- **Duplicate handles caused 500s:** creating a second collection/taxonomy/
  redirect/global/form/navigation/blueprint with an existing handle violated
  UNIQUE constraints. Added tenant-scoped `unique` validation rules → proper
  "already taken" validation errors instead of crashes.

## 3. Multi-tenancy correctness

- **Admin routes never initialized tenancy** — every `/admin/*` page on a
  tenant domain ran without tenant context (billing/utilities/feature-flags
  crashed on `tenant()->plan` on null). Added tenancy initialization + wildcard
  resolution middleware to the admin route group.
- **Wildcard subdomain resolution was impossible:** `ResolveWildcardDomain`
  gated on `tenant_has_feature('multi_domain')` BEFORE tenancy initialization
  — the feature can never be known before tenancy resolves → chicken-and-egg
  → wildcard subdomains always failed. Removed the misordered gate.
- **Trial tenants were blocked** from their own sites by the domain middleware
  (`status !== 'active'` → 404). Active + trial both serve now; suspended/
  cancelled remain blocked.
- **`RequireTenantContext` middleware** added for tenant-only sections on the
  central domain (clear 409 JSON / friendly redirect instead of fatals).
- **stancl VirtualColumn silently discarded `data`** passed to `Tenant::create()`
  → every tenant's feature flags (`multi_domain`, `ai_rag`, …) were lost, so
  all V4 features were OFF. All writers/readers converted to virtual
  attributes (`$tenant->features`), seeder fixed and verified in DB.
- **Seeder bugs:** broken placeholder `admin@` email, non-idempotent inserts
  (re-seeding crashed), subdomains pointed at collections that did not exist
  for that tenant (shop.advmedi.test → 404). All fixed; seeders idempotent;
  extra collections seeded per domain handle.

## 4. Missing features (existed in code but were unreachable)

- **14 whole admin sections had NO routes** — collections, entries,
  blueprints, taxonomies, globals, navigations, forms, assets, users, roles,
  billing, redirects, imports, utilities were imported into the route file
  but never registered → every sidebar link 404'd. All registered now
  (~90 new routes incl. publish/schedule/duplicate/revisions/terms/items/
  submissions/containers/permissions/invoice-download/change-plan/…).
- **Platform section was a stub** — only 4 GET routes; no create/edit/suspend/
  reactivate/invoice/payment flows. Full platform routes + controllers.
- **Theme actions unreachable:** `activate` and `updateSettings` (live
  customizer) existed but had no routes. Added.
- **27 admin controllers returned JSON only** — the admin UI could never
  render. All now support both: server-rendered Blade for browsers, JSON for
  API clients (`Accept: application/json`), with flash messages on mutations.
- **~45 admin views were missing** (only 9 existed). Built a complete,
  consistent server-rendered admin UI: dashboard with live stats, collections,
  entries (with filters, publish/duplicate/restore), blueprints (field builder
  across 40 fieldtypes), taxonomies/terms, globals, navigations, forms +
  submissions, assets/containers, users, roles/permissions matrix, themes +
  live customizer, domains (DNS/SSL actions), workflows, experiments (stats,
  promote winner), segments, personalization rules, SAML IdPs, SCIM tokens,
  audit streams, connectors, redirects, imports, utilities, billing, invoices.
- **Platform views** (dashboard, tenants, tenant forms, billing, plans) — all
  created.
- **Public content API was auth-walled for reads** — headless frontends could
  not fetch content. GET endpoints are public now (published entries only for
  anonymous); writes remain Sanctum-protected.
- **Repository interfaces were never bound** (`CollectionRepositoryInterface`
  etc.) → controllers unresolvable. Full DI bindings registered for content
  repositories, billing gateways, fieldtype registry.
- **AI provider gaps:** Anthropic used the wrong API shape (OpenAI-compatible
  call to api.anthropic.com); Ollama was not configurable at all. AiService is
  now provider-aware (Anthropic `/v1/messages`, OpenAI-compatible for
  OpenAI/Ollama) and `config/ai.php` ships an Ollama provider
  (OpenAI-compatible endpoint at `http://localhost:11434/v1`).
- **Invoice PDF/download** route + renderable invoice template.
- **errors/404 view** missing → created.

## 5. Test suite repairs

- Factories existed under `Database\Factories\` but models live under
  `App\Models\Central|Tenant` → factory resolution failed. Added
  convention-matching factory subclasses; added `HasFactory` to models.
- Tests constructed requests incorrectly (`request([], …)` array syntax) →
  TypeErrors. Fixed to `Request::create(...)`.
- Tenancy state leaked between tests in the same process → cross-test
  pollution. Added `tenancy()->end()` teardown.
- Assertions compared string UUIDs with `toBe` (identical) against
  `LazyUuidFromString` → switched to `(string)` equality.
- Static-mocked Eloquent (`Entry::shouldReceive`) cannot work in integration
  tests → replaced with real factory data.
- `createTenantWithFeature()` helper used the broken `$tenant->data = …`
  write pattern → converted to virtual attributes.

## 6. Known good defaults for local development

```
DB_CONNECTION=sqlite  DB_DATABASE=database/database.sqlite
SESSION_DRIVER=file   CACHE_STORE=file   QUEUE_CONNECTION=sync
TELESCOPE_ENABLED=false
```

For production switch to MySQL/Postgres + Redis as documented in
`.env.example`.

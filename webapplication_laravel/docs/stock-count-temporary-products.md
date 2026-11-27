# StockFlow Count: temporary product staging API

## Existing architecture and boundaries

Inspected Laravel 10 / Sanctum 3, `User` roles and permissions, `Product`, `Branch`,
`Category`, `Unit`, actual schema migrations, API middleware, and Flutter Drift
schema. Catalog tables are `products`, `categories`, `units`, `businesses` and
`branches`. `products` uses `business_id`, optional `branch_id`, `category_id`,
`unit_id`, `name`, `sku`, `barcode`, `buy_price`, `sell_price`, `image`. Stock is
stored separately in `product_stocks`, with other existing batch/movement logic.
Categories and units belong to a business. Products have business-scoped unique
SKU/barcode constraints and a later migration adds global identifier uniqueness.
Staging deliberately has **no** unique barcode/SKU constraint.

`stock_count_team_members` and `/api/stock-count/{login,me,logout}` already existed.
No Laravel counting projects, assignments, staging catalog or count entries
existed. Flutter has independent `local_projects`, `local_products`,
`count_entries`, and an outbox; these are not server project assignments.

This module never calls POS, accounting, sales or inventory posting services.
Approval only changes staging state. A separate, explicitly invoked catalog
import service is described below. No configured application database migration
was executed during implementation; tests use disposable SQLite databases only.

## Added migration

`database/migrations/2026_11_23_130000_create_stock_count_staging_tables.php` creates:

- `stock_count_projects`: one business and branch, creator, active/closed state.
- `stock_count_project_members`: unique team member/project assignment, project
  role (`supervisor` or `counter`) and create/edit/count permissions.
- `stock_count_zones`: project-scoped shelf/zone names.
- `stock_count_temp_products`: UUID, staged details, original submission hash,
  optional official link, creator, matcher/reviewer and timestamps.
- `stock_count_product_events`: transactional creation/edit/match/review/import
  snapshots, actor, action, rejection reason and timestamps.
- `stock_count_entries`: immutable individual counting events, UUID, device,
  zone, source, actor, decimal quantity and counted time.

Foreign keys use existing unsigned bigint IDs and restrict deletion to preserve
history. No existing migrations are changed. Count entries have SQL foreign keys
and an exactly-one-source constraint: MySQL/PostgreSQL CHECK; SQLite INSERT/UPDATE
triggers. MySQL must enforce CHECK constraints (MySQL 8.0.16+ or an appropriately
compatible MariaDB version); this driver path has not been run in this session.

After reviewing in the intended non-production environment:

```bash
php artisan migrate --path=database/migrations/2026_11_23_130000_create_stock_count_staging_tables.php
```

Production migration requires explicit operator approval and the existing team
membership migration as a prerequisite. No data backfill or stock posting occurs.

## Authorization

Send `Accept: application/json`, `Content-Type: application/json`, and
`Authorization: Bearer <token>`. Obtain the token using the existing
`POST /api/stock-count/login` with email and password.

Every project endpoint requires Sanctum, an active user, an active team membership
and a project assignment. Authority comes from that assignment and its persisted
business/branch, never from client-supplied tenant IDs or `users.role`. Assignment
permissions control product creation, editing and counting. Counters may edit
only their own pending products. Supervisors must have both a supervisor project
assignment and an active team role of `supervisor` or `admin`. A team admin does
not implicitly receive access to unassigned projects.

Counting tokens remain denied access to existing business APIs. The restriction
middleware allows only the existing count auth routes and the new counting
project route subtree.

## Project bootstrap API

| Method | Path after `/api/counting/projects` | Behavior |
| --- | --- | --- |
| GET | `/` | Paginated assigned projects |
| POST | `/` | Team admin or supervisor creates project; creator assigned supervisor |
| GET | `/{project}` | Project details, including zones |
| PATCH | `/{project}` | Supervisor updates name or active/closed status |
| POST | `/{project}/members` | Supervisor assigns/updates member permissions |
| POST | `/{project}/zones` | Supervisor creates zone; same name reuses it |

Project creation:

```json
{"name":"Main branch stock take","business_id":1,"branch_id":1}
```

Branch must belong to the selected business. Assignment:

```json
{"team_member_id":2,"role":"counter","can_create_products":true,"can_edit_products":true,"can_count":true}
```

`team_member_id` is the membership record ID, not the user ID. Supervisors cannot
grant project supervision to a counter team role or demote their own assignment.
Closing a project blocks staging writes; assigned users can still read it.

## Temporary products API

Paths below follow `/api/counting/projects/{project}/temp-products`:

| Method | Suffix | Behavior |
| --- | --- | --- |
| GET | `/` | Paginated list; optional `search` and `status` |
| POST | `/` | Create pending product, or replay UUID |
| GET | `/{product}` | Scoped detail including audit events |
| PATCH | `/{product}` | Edit pending product details |
| GET | `/{product}/matches` | Supervisor's tenant/branch-scoped candidates |
| POST | `/{product}/match` | Explicit official product selection |
| POST | `/{product}/approve` | Approve staging record only |
| POST | `/{product}/reject` | Reject with required reason |

`{product}` is the staging numeric ID, not a catalog ID. It is always resolved
inside `{project}`; a product from another project returns 404.

Create example (Flutter generates a UUID v4 once and keeps it across retries):

```json
{
  "uuid":"1e111c92-0612-48fb-9d75-1f976fedc780",
  "name":"Tea 250g",
  "barcode":"8901234567890",
  "sku":"TEA-250",
  "brand":"Example",
  "category":"Groceries",
  "unit":"pcs",
  "purchase_price":"1800.00",
  "selling_price":"2200.00"
}
```

Optional strings and prices may be null. Prices are nonnegative decimal amounts
with at most two places. Quantities, status, reviewer, official links, tenant IDs
and creator IDs cannot be written through create/edit. `image_path` is optional,
limited to a relative `stock-count/…` path without traversal; this module does
not upload or publish images. Use trusted storage integration before importing
images. Name and unit are required. UUIDs are normalized to lowercase.

Representative 201 response (other nullable detail fields are also returned):

```json
{
  "data": {
    "id":42,
    "uuid":"1e111c92-0612-48fb-9d75-1f976fedc780",
    "project_id":1,
    "name":"Tea 250g",
    "normalized_name":"tea 250g",
    "unit":"pcs",
    "purchase_price":"1800.00",
    "selling_price":"2200.00",
    "status":"pending",
    "stockflow_product_id":null,
    "created_by":5
  },
  "meta":{"replayed":false}
}
```

The same UUID, owner, project and canonical original payload return **200** with
`meta.replayed: true`, the same numeric ID and the current representation. Missing
optional values and explicit nulls are equivalent; `10` and `"10.00"` are the
same price. The original submission hash is not replaced by subsequent edits or
approval. Different payload, ownership or project using that UUID returns **409**:

```json
{"message":"UUID already submitted with different data or ownership."}
```

UUID uniqueness is enforced by SQL, not just a pre-insert lookup. Project row
locks serialize writes; SQLite acquires its writer lock before the UUID read.
Insert uniqueness races are handled after transaction rollback. The concurrency
fixture starts two independent PHP processes against one disposable database.

List responses use Laravel's standard pagination shape (`data`, `current_page`,
`last_page`, `total`, links). Detail/create/mutation responses wrap a single
record in `data`. Validation failures use Laravel JSON `message` and `errors`.
Authentication: 401; authorization: 403; scoped missing resources: 404; immutable
state or UUID conflict: 409; invalid payload: 422.

## Matching and review lifecycle

`pending → matched → approved` or `pending → approved`; pending/matched records
may be rejected. Reviewed records are immutable through the edit API. No review
endpoint automatically creates a catalog product, movement, batch or stock row.

Candidates compare exact barcode, exact SKU and normalized name (trimmed,
whitespace collapsed and lowercased). Results include `reasons` and are restricted
to the project business and its branch or shared catalog (`branch_id IS NULL`).
No fuzzy name merge is performed. At most 50 candidates are returned. Normalized
name comparison uses a cursor over the tenant catalog for database portability;
large catalogs may need a separately maintained indexed normalized-name column.

Match request:

```json
{"stockflow_product_id":123}
```

A candidate response:

```json
{"data":[{"id":123,"name":"Tea 250g","barcode":"8901234567890","sku":"TEA-250","unit_id":1,"reasons":["barcode","sku","normalized_name"]}]}
```

Approval of an unmatched record with existing candidates returns 409 with a
`matches` array. A supervisor must explicitly resolve the match; names alone
never trigger a merge. Matching and approval revalidate the official product's
business and branch. Identical match and approval retries do not duplicate audit
events. Reject with `{"reason":"Barcode needs verification"}`.

## Counting entries and totals

- `GET /api/counting/projects/{project}/entries`: paginated event history.
- `POST /api/counting/projects/{project}/entries`: UUID-idempotent new event.
- `GET /api/counting/projects/{project}/totals`: product totals and zone review.

```json
{
  "uuid":"27ed834a-46c1-4f4a-b5a3-bbbd1623d53c",
  "temp_product_id":42,
  "device_id":"counter-phone-01",
  "zone_id":3,
  "quantity":"12.500",
  "counted_at":"2026-11-23T09:00:00Z"
}
```

Supply exactly one of `temp_product_id` or `official_product_id`. Zone IDs must
belong to the project. Official products must belong to the correct business and
branch/shared catalog. Rejected temporary products cannot receive new events.
Quantity allows zero and at most three decimal places. Count time must not be
in the future and is normalized to UTC. Each event remains separate and immutable;
there is no incrementing total field on temporary products.

Same UUID retries use the same response semantics as products. A later event on
the same shelf must use a new UUID. Totals combine an explicitly matched temp
product with entries directly referencing its official product. Zone groups with
more than one event are flagged `needs_duplicate_review`; this is a review hint,
not automatic deletion or deduplication. A null zone groups unassigned events.
Rejected products' earlier events remain in the audit/history and totals for
supervisor reconciliation. No count event posts to official stock.

```json
{"data":{"totals":[{"temp_product_id":null,"official_product_id":123,"quantity":"15","events":2}],"zones":[{"temp_product_id":null,"official_product_id":123,"quantity":"15","events":2,"zone_id":3,"counters":2,"needs_duplicate_review":true}]}}
```

Decimal quantities are strings in the API; format them for display in Flutter.

## Explicit catalog-only import

`App\Services\StockCount\ApprovedProductImport::import($actor, $temp, $unitId, $categoryId)`
is intentionally **not** called by approval and has **no public API route**.
A trusted, separately authorized integration must explicitly invoke it. It:

1. Requires an assigned active supervisor and an approved record in an active project.
2. Validates tenant-owned unit/category mapping and staged unit name/short name.
3. Requires reviewed purchase/selling prices.
4. Rechecks candidates inside a transaction and serializes imports per business.
5. Creates only a `products` catalog row, links staging, and records an import event.
6. Returns an already linked product on repeat, without duplicate creation.

It never writes `product_stocks`, stock batches, movements or journals. Global
SKU/barcode conflicts return 409 without exposing another tenant's product.
Brand/category text and staged images are not silently mapped or copied. If the
catalog changes after approval, import fails closed and requires explicit catalog
reconciliation; there is no automatic rematch or overwrite of an approved record.
Do not wire a public import action until category/unit selection, image handling,
identifier conflict review and supervisor reconciliation UX are complete.

## Files added and integration changes

- Migration listed above.
- Models: `StockCountProject`, `StockCountProjectMember`, `StockCountZone`,
  `StockCountTempProduct`, `StockCountProductEvent`, `StockCountEntry`.
- Controllers under `app/Http/Controllers/Api/`: `StockCountProjectController`,
  `StockCountTempProductController`, `StockCountEntryController`.
- Services under `app/Services/StockCount/`: `ProjectAccess`, `OfflineSubmission`,
  `ProductPayload`, `ProductMatching`, `ApprovedProductImport`.
- Modified `routes/api.php` and `RestrictStockCountToken` to register scoped APIs
  and permit counting tokens only within their dedicated route subtree.
- `tests/Feature/StockCountTempProductsTest.php` plus the isolated concurrency
  worker in `tests/Fixtures/stock_count_submission_worker.php`.

## Validation and next module

Run:

```bash
vendor/bin/phpunit --filter 'StockCount(TempProducts|Team)Test'
```

Actual result after mobile project integration: **30 tests passed, 219 assertions** (PHPUnit 10.5.63, PHP 8.3.6).
The two-process concurrent request test passed as part of this run.

Coverage includes auth, active membership, role and assignment permissions,
creation, canonical retries, owner/payload/project UUID conflicts, SQL uniqueness,
real two-process concurrent submissions, search, barcode/SKU/name matching,
supervisor approval/rejection, cross-project/business/branch isolation, audit,
SQL source validity, count retries and totals, explicit catalog import, unchanged
stock, and counting-token restrictions. Tests use isolated SQLite, not production
MySQL. MySQL concurrency and deployment migrations still need environment-level
verification.

Next module: a Flutter local temporary-products schema migration with stable
UUIDs and an outbox for product creation and count events, followed by supervisor
review screens. Online project assignment download is integrated. The existing Flutter SQLite
product IDs/outbox are not yet mapped to these server staging endpoints. Backend
endpoints are ready; mobile product staging UI and offline sync are separate work.


## Mobile project creation and assignments

Flutter now loads assigned projects from `GET /api/counting/projects`. The plus
button is shown to active team supervisors/admins and opens client/branch selection.
`GET /api/counting/projects/options?search=...` returns paginated client IDs/names
with branch IDs/names; only team supervisors/admins may use this lookup. New
projects navigate directly to their team page. Existing assigned projects can
also be opened from the dashboard.

`GET /api/counting/projects/{project}/team-options?search=...` provides a paginated
active team directory for assigned supervisors. No passwords, tokens or tenant
credentials are returned. Project detail and list responses include client/branch
labels and `my_assignment`; detail also includes assigned member names, roles and
permission flags. Team supervisors assigned only as counters cannot assign members.

The app calls the existing member assignment POST with `team_member_id`, project
role, and create/edit/count permissions. Selecting an already assigned member
loads those permissions and updates the existing assignment. Counters cannot be
given supervisor roles; the API enforces all restrictions independently of the UI.
Project creation and assignment require connectivity. Offline staging product
creation/count event synchronization and supervisor product-review screens remain
the next module; online project assignment download is now integrated.


## Mobile product registration and counting

The project page now has Overview/Team/Products tabs. Active assignments with
`can_create_products` can add staged products; this includes supervisors, whose
auto-created assignment defaults to permission enabled. Pending products can be
edited according to project permissions and ownership. Existing server-side
supervisor/counter authorization remains authoritative.

Mobile product registration sends a stable UUID and nullable optional details.
A network-failed request freezes its payload for an identical retry in the same
open form. No persistent offline outbox is claimed. Barcode scanning uses
`mobile_scanner`; Android camera permission and iOS usage description are added.
Manual entry remains available. Duplicate barcode results require explicit choice.
Product browsing loads one page; submitting search queries the scoped backend.

Counting creates separate immutable events with a stable retry UUID, device ID,
UTC timestamp, quantity and optional existing project zone. The current mobile
product picker covers registered temporary products (including matched ones),
not a full download of the official client catalog.

New `GET /api/counting/projects/{project}/summary` returns registered/countable
source coverage, grouped counted products, event totals, summed quantity and
member contributions. It enforces project access. Progress is coverage of the
project's known product sources and includes staging history; it is not an
expected-inventory reconciliation rate. Existing entries GET accepts `mine=1`
to scope My Counts to the authenticated user. Summary supports clipboard CSV
and a confirmed supervisor-only project completion using the existing PATCH.
No stock movements are created.

Flutter registration/count retry, permission visibility and authenticated search
transport tests pass. Physical camera scanning and background/persistent offline
sync remain unverified/not implemented respectively. The next module is the
persistent SQLite product/count outbox plus supervisor match/approval screens.

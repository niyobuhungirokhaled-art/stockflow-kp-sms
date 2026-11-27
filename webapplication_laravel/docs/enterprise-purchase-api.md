# Enterprise purchase payment policy

An active Enterprise subscription is checked on the server through
`AccountingAccess::availableTo()`. Client plan labels and payment status flags
cannot override it.

- Creating a purchase forces its initial paid amount to zero. The receipt posts
  inventory against accounts payable; Finance records the supplier payment.
- Editing/receiving a draft also forces zero initial payment. Receiving an old
  draft ignores its unapproved stored paid amount.
- Repeating activation on an already active purchase preserves payments that
  Finance has recorded.
- The generic API purchase payment endpoint returns HTTP 403 with
  `payment_workflow: supplier_payments` for Enterprise, matching the web purchase
  workflow. The authorized Finance payment workflow remains available.
- Non-Enterprise and expired Enterprise subscriptions retain their existing
  initial-payment behavior.
- Queued app purchases follow the same rules when they reach the backend. This
  change does not rewrite purchases already saved in production.

## Validation

Twelve focused tests passed (98 assertions): Enterprise API creation, direct
service calls, draft updates, legacy activation, payment endpoint restrictions,
preservation of Finance payments, other plans, form rendering, receipt journals,
closed-period rollback and authorized Finance activation/payment.

The broader accounting run had 70 passing tests and three failures in existing
funding scope/access/closed-period allocation tests. Each failure was reproduced
using the original `PurchaseService`, loaded from Git in an isolated test process;
they are independent of this policy change. No production purchases were created
or paid as part of verification.

## Deployment

Deployed on 2026-11-16 to `/var/www/stockflowkp`: only
`app/Services/StockFlowKP/PurchaseService.php` and
`app/Http/Controllers/Api/PurchaseController.php` were replaced, after verifying
the expected original hashes. Backup:
`storage/app/deployment-backups/enterprise-purchase-20261116T100520Z.tar.gz`.
No database migration or data correction was required. Syntax and API route
registration were checked on the VPS.


### Enterprise purchase decision permissions

- `submit_purchase_drafts`: save or resubmit a draft for Finance (`store_status=draft`).
- `receive_purchase_stock`: create a received purchase or receive an existing draft (`store_status=active`), including receipt triggered by a supplier payment.

These are separate staff permissions on the Enterprise plan. Either permission allows access to purchase screens; each submission still requires its matching permission. `manage_purchases` alone does not grant these decisions. Business owners retain both actions. Other plans keep their existing workflow.

Assign permissions through staff management after running migration `2026_11_17_100000_add_enterprise_purchase_decision_permissions.php`. The migration adds the permissions to Enterprise plans without automatically assigning them to staff.

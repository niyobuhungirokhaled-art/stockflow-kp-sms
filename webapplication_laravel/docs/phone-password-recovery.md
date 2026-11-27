# Phone password recovery

The login page's existing **Forgot password** link opens phone recovery at
`/forgot-password`. Users enter their registered phone, verify a six-digit SMS
code, then set and confirm a password of at least eight characters. The flow
returns them to login; it does not sign them in automatically.

Local Tanzanian, `255…`, `+255…`, and `00255…` formats resolve to the same number.
Spaces, dots, hyphens and parentheses in existing registrations are supported.
International numbers must include their country code. If multiple active accounts
use the number, one OTP is sent to verify phone ownership. Only after verification
does the user choose which account to recover. An optional registered email can
narrow the request beforehand. Unknown, inactive and undeliverable requests show
the same response to avoid exposing registered accounts. Account names and emails
are never shown before OTP verification.

## Deployment

Deploy the controller, service, view, translations, exception handler, routes,
and migration together. Run from `webapplication_laravel` on the target server:

```sh
php artisan migrate --force --path=database/migrations/2026_11_16_120000_create_phone_password_resets_table.php
php artisan migrate --force --path=database/migrations/2026_11_16_133000_add_account_candidates_to_phone_password_resets_table.php
php artisan optimize:clear
```

Rebuild configuration and route caches if used by the deployment. The existing
Mshastra configuration is reused: `MSHASTRA_API_URL`, `MSHASTRA_PROFILE_ID`,
`MSHASTRA_PASSWORD`, `MSHASTRA_SENDER_ID`. The server must be allowed by the SMS
gateway and the account needs SMS credit. OTP delivery is synchronous, so it
does not require a queue worker. The welcome SMS setting does not disable OTPs.
An ambiguous submission or timeout is not retried automatically.

Use a persistent shared cache and session backend when running multiple app
servers so phone cooldowns and recovery sessions apply across all instances.
Never use the array cache driver in production.

Automated verification uses an isolated in-memory SQLite database and a fake SMS
gateway. On 2026-11-16, VPS diagnostics found that the reported phone belonged to
five active accounts, so the original ambiguous-number branch had skipped SMS.
The shared-phone fix was deployed to `/var/www/stockflowkp` with a targeted
migration and view-cache clear. The five replaced files were backed up at
`storage/app/deployment-backups/otp-shared-phone-20261116T093415Z.tar.gz`.
A single diagnostic SMS was accepted by Mshastra with zero unconfirmed recipients,
and the public recovery page returned HTTP 200. Gateway acceptance is not proof
of handset delivery. No passwords were changed during deployment or diagnostics.

## Security and lifecycle

- OTPs are hashed in the database, are bound to a random browser-session secret,
  expire after 10 minutes and allow at most five incorrect attempts.
- Verification consumes the OTP and grants 10 minutes to submit the new password
  in the same browser. Row locks and a transaction make reset consumption atomic.
- Send requests require a 60-second cooldown per normalized phone, allow five
  per hour per phone, and are also limited per IP. A new request replaces the
  previous phone challenge. Expired records are removed during send requests.
- Candidate account IDs and password fingerprints are snapshotted in the database
  before sending. Shared-number resets require an explicit selection from this
  snapshot; a submitted unrelated account ID is rejected. Only one account can be
  reset per OTP.
- Changed phone numbers, account status or passwords invalidate a verified proof.
- Successful resets rotate the remember token, revoke Sanctum API tokens and
  delete outstanding email reset tokens. Browser sessions already signed in are
  governed by the application's existing session middleware.
- OTP input is excluded from validation flash data; recovery pages use
  `Cache-Control: no-store, private`. Codes and full gateway responses are not
  logged by this flow. Mshastra failure diagnostics remain in existing safe logs.
- Existing emailed reset links and the mobile API email recovery flow remain
  available through their existing handlers.

## Verification

```sh
php artisan test --compact --filter='PhonePasswordResetTest|MshastraSmsServiceTest|StaffPasswordUpdateTest'
```

Tests cover the complete request/verify/reset flow, real password authentication,
one-time use, lockout, expiry, session binding, resends, delivery failure, shared
phone resolution, changed account details, password validation, token revocation,
and English/Swahili pages. They do not send real SMS.

# Implementation Log

## 2026-12-10

- Registered cart promotion, admin promotion, reservation, notification, and receipt routes.
- Required verified, active customer accounts for restaurant reservation requests.
- Added account notification routes; reads are owner-scoped and redirects are limited to same-site destinations.
- Restricted admin announcements and promotion management to `manage_store_settings` (super-admin only).
- On-hand stock for legacy products and variants is deducted only after verified payment; pending orders temporarily hold availability to prevent overselling.
- Added a backward-compatible order-item stock marker so existing pending orders are not deducted or restored twice.
- Variant stock transfers from the legacy product quantity to the first active variant once; later variants start at zero.
- Product pages now play uploaded videos and switch between shared and selected-variant media.
- Production product-media uploads require persistent public object storage.
- Fortify now renders the MFA challenge with authenticator and recovery-code options.
- Branded responsive HTML and plain-text templates now cover OTP, password reset, order, reservation, campaign, operations, and receipt emails.
- Customer and admin notification inboxes now have consistent unread, timestamp, action, and empty states.

## Verification

- All 163 PHPUnit tests pass with 785 assertions.
- PHP formatting, JavaScript syntax, editor diagnostics, and `git diff --check` pass.

## Pending

- Browser push is not implemented. Add it after VAPID public/private keys are configured; keep the private key in Laravel Cloud secrets.
- Configure the production scheduler and queue worker for automatic expiration of unpaid inventory reservations.
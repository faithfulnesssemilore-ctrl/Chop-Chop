# Authorization Architecture

## Role model
- `super_admin`: highest administrative privilege; can manage admins, roles, permissions, store settings, and audit access.
- `admin`: operational store control; product, inventory, customer, order, and shipping operations as explicitly permitted.
- `agent`: support-only access; limited to approved customer support and assigned order operations.
- `customer`: customer-owned operations and profile management.
- `guest`: public browsing only.

## Enforcement model
- Use Spatie Laravel Permission for roles and permissions.
- Use Laravel Policies to authorize ownership and resource access.
- Use route and action middleware for coarse-grained protection.
- Use server-side checks for direct object access, not only hidden UI elements.

## Approved defaults
- `super_admin` can manage permissions and privileged accounts.
- `admin` cannot self-elevate or assign `super_admin`.
- `admin` may manage day-to-day operations but not sensitive security policy changes.
- `agent` receives limited support permissions only.
- Customer access is constrained to their own records and orders.

## Additional enforcement
- Sensitive actions should require recent authentication or MFA if configured.
- Privilege changes must generate audit records.
- Permission revocation must apply immediately to subsequent checks.

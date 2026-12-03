# Approved IAM Decisions

## Identity and authentication
- Local users remain the primary auth subject.
- Email/password + Google OIDC are supported for customers.
- Google accounts are linked only through controlled, explicit flows.
- Email verification is required for checkout and other sensitive customer actions.

## Authorization
- `super_admin` has the highest privilege and can manage privileged accounts.
- `admin` performs daily store operations but cannot assign super-admin permission.
- `agent` has scoped support permissions only.
- `customer` owns their own data and orders.
- `guest` has only public browsing access.

## Session and security
- Regenerate session IDs after login.
- Enforce secure cookies and CSRF.
- Support session revocation and status checks.
- Require MFA for privileged users.
- Audit privileged changes and security events.

## Implementation due to these decisions
- Fortify + local session guard will be configured.
- Spatie Permission and Laravel Policies will be introduced for RBAC and ownership checks.
- Dedicated external identity and security event tables will be added.
- Redirect and callback validation will be enforced in the OIDC implementation.

# Identity Architecture

## Approved default decisions
- Customer registration supports email/password and Google OIDC.
- Public registration is limited to customers.
- `super_admin`, `admin`, and `agent` are provisioned through trusted workflows only.
- `guest` is a non-authenticated state, not a role.
- `customer` is a role for account-scoped customer actions.
- `user` remains the source of truth for application identity and authorization.

## Identity model
- `users`: local application account record.
- `roles`: application roles such as `super_admin`, `admin`, `agent`, `customer`.
- `permissions`: granted actions and capability definitions.
- `user_identities`: external-provider links such as Google; include provider subject, provider email, and verification state.
- `sessions`: Laravel-managed authenticated session records.
- `password_reset_tokens`: standard Laravel reset tokens.
- `security_events` and `audit_logs`: security-relevant actions and administrative review records.

## Trust boundaries
- Public storefront and guest browsing are unauthenticated.
- Account, order, address, and admin APIs require authenticated user context.
- Privileged actions require additional authorization checks beyond role membership.
- Google identity does not bypass application authorization rules.

## Security principles
- Use server-side authorization for every protected action.
- Require verification for sensitive operations.
- Never auto-link accounts based only on email address matches.
- Keep admin provisioning auditable and explicit.

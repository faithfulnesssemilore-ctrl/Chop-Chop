# IAM-001 Requirements

## Functional goals
- Protect the storefront with a secure identity foundation.
- Support customer email/password auth and Google OIDC.
- Enforce role-based access control for administrative and customer-sensitive actions.
- Preserve guest browsing while requiring authentication for protected actions.
- Maintain auditability for privileged account changes and security events.

## Security goals
- Prevent privilege escalation.
- Prevent account takeover via OAuth conflicts or unauthorized linking.
- Require MFA for super admin and admin accounts.
- Enforce session security and revocation capabilities.
- Enforce least privilege on all admin and agent roles.

## Non-goals for this phase
- Multi-provider identity beyond Google.
- JWT-based auth for the storefront.
- Complex microservice or event-driven identity architecture.
- Unapproved public admin self-registration.

# Threat Model

## Primary threat actors
- External attacker trying to exploit password reset or OAuth callback flaws.
- Malicious customer attempting to access another customer’s data.
- Internal staff member attempting privilege escalation.
- Compromised admin account attempting unauthorized admin operations.

## Main attack surfaces
- Registration and login endpoints
- Google callback and OIDC validation path
- Password reset workflow
- Route access control and policy enforcement
- Session cookies and login state
- Admin account management and audit operations

## Key mitigations
- Audit logs and security events for admin actions.
- Email verification and MFA for sensitive workflows.
- Strict validation of provider and callback data.
- Least privilege by role and permission.
- No auto-linking on email-only matches.
- Protected action redirection with safe URL validation.

## Residual risk
- OIDC trust depends on provider metadata integrity and proper config management.
- Broad admin access can still be abused if provisioning workflows are not enforced.
- Security logs require strict access controls and retention review.

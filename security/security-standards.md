# Security Standards

- Use Laravel's built-in auth primitives instead of custom crypto.
- Use session-based auth with required CSRF protection.
- Enforce least privilege using roles, permissions, and resource policies.
- Validate external identity claims before trusting them.
- Log security events without storing sensitive payloads.
- Require MFA for privileged accounts.
- Protect redirects and callbacks from open redirect abuse.

# Security Architecture

## Control areas
- Authentication security
- Session security
- Authorization security
- Web application protection
- Security event logging

## Key measures
- Brute-force throttling on login and password-reset flows.
- Account enumeration resistance in auth responses.
- Safe URL validation for redirect and callback handling.
- Strict resource ownership checks via policies.
- Sensitive data minimization in logs and audit events.
- Security headers appropriate to Laravel and the storefront.
- Trusted-proxy handling only for forwarded client IP data.

## Security assumptions
- Cloudflare is an additional layer, not a replacement for Laravel auth and authorization.
- Sensitive admin routes and customer data are never publicly cached.
- Code review remains required for all identity and access changes.

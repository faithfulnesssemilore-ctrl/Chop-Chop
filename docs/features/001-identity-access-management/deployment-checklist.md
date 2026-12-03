# Deployment Checklist

## Required configuration names
- `GOOGLE_CLIENT_ID`
- `GOOGLE_CLIENT_SECRET`
- `GOOGLE_REDIRECT_URI`
- `APP_URL`
- `SESSION_SECURE_COOKIE`
- `SESSION_SAME_SITE`
- `AUTH_GUARD`
- `AUTH_PASSWORD_BROKER`
- `MFA_*` provider-specific variables if enabled

## Deployment steps
- Validate provider metadata and callback URI.
- Ensure HTTPS and trusted-proxy configuration are correct.
- Review Cloudflare proxy settings and forwarded IP trust.
- Enable session security and CSRF protections.
- Ensure admin provisioning and MFA controls are in place before production sign-in.
- Confirm audit log retention and restricted access model.

## Rollback considerations
- Disable external sign-in if provider validation fails.
- Revert to password-based login for impacted users if needed.
- Revoke temporary admin permissions while investigating compromise.

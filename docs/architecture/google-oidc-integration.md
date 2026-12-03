# Google OIDC Integration

## Approved default architecture
- Use Google OpenID Connect with the authorization code flow.
- Use PKCE with S256 where supported.
- Validate state, nonce, issuer, audience, expiry, and token signature.
- Treat Google email as trusted only when provider verification is present.
- Use the stable `sub` claim as the external identity key.
- Do not store provider tokens unless there is a concrete requirement.

## Safety rules
- Do not auto-link external accounts using email-only matching.
- Keep the local user as the source of truth for authorization.
- Never trust an external identity to grant admin privileges automatically.
- Redirects must be validated to prevent open redirect attacks.

## Failure handling
- Denied consent returns to the login flow with a user-friendly error.
- Provider outages fall back to password-based login with explicit messaging.
- Malformed or unverifiable identity responses create a failed auth event and no session.

# Authentication Architecture

## Supported methods
1. Email/password authentication
2. Google OIDC authentication

## Default flow
```mermaid
flowchart TD
    A[User chooses login method] --> B{Method}
    B -->|Email/Password| C[Fortify login]
    B -->|Google| D[Generate state + nonce + PKCE]
    D --> E[Redirect to Google OIDC]
    E --> F[Google consent]
    F --> G[Callback with code]
    G --> H[Validate state, nonce, issuer, audience, expiry]
    H --> I[Exchange code for tokens]
    I --> J[Resolve local user / linking rules]
    J --> K[Verify account status]
    K --> L[Regenerate session ID]
    L --> M[Establish Laravel session]
    M --> N[Redirect to safe destination]
    C --> O[Verify credentials]
    O --> P[Verify email status if required]
    P --> L
```

## Security requirements
- Use Laravel Fortify as the headless auth backend.
- Use Laravel session guard for application auth.
- Use secure password hashing from Laravel defaults.
- Validate Google OIDC claims and enforce verified-email handling.
- Maintain dedicated state, nonce, and redirect handling.
- Never trust client-side redirect parameters without validation.

## Account lifecycle
- Customer accounts can be active, suspended, or disabled.
- Administrative accounts must be reviewed and provisioned through controlled workflows.
- Email verification is required for sensitive actions and admin-facing workflows.

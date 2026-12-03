# Session Management

## Approved defaults
- Use Laravel's native session guard and secure server-side session storage.
- Regenerate the session identifier after login and after privileged auth transitions.
- Use HttpOnly, Secure, and SameSite-appropriate cookies.
- Invalidate sessions on logout and after account suspension or password change.
- Maintain separate policy controls for customer and privileged sessions.

## Recommended policy
- Customer sessions: default session lifetime and idle timeout appropriate for storefront usage.
- Admin sessions: shorter lifetime and stricter reauthentication for sensitive actions.
- Password changes revoke existing sessions for the affected account.
- Account suspension blocks protected actions immediately and invalidates active sessions if policy requires.

## Security controls
- CSRF protection remains enabled for state-changing requests.
- Redirects must validate final destinations.
- Session state must be verified on every privileged request.

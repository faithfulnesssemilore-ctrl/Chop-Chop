# Copilot Instructions for the E-Commerce IAM Foundation

## Application architecture
- This repository is a Laravel 13 modular monolith for a single-vendor e-commerce storefront.
- The public storefront remains the primary user-facing surface; identity and access enforcement belongs in the backend.
- The app must not introduce unrelated service decomposition or external auth systems without explicit approval.

## IAM architecture
- Use Laravel Fortify as the authentication backend.
- Keep the local user record as the source of truth for application roles, permissions, and account status.
- Support email/password authentication and Google OpenID Connect.
- Restrict public self-registration to customers only.
- Provision administrative accounts via a trusted administrative workflow.
- Use Spatie Laravel Permission for roles and permissions, with Laravel Policies for resource ownership checks.

## Security rules
- Never trust user-supplied pricing, stock, or cart state.
- Use server-side authorization for every protected operation.
- Prevent open redirects and untrusted callback flows.
- Do not auto-link accounts based on email alone.
- Require MFA for super_admin and admin users.
- Require email verification for sensitive account actions and checkout.
- Keep provider tokens out of the app unless there is a documented business requirement.

## Database constraints
- Do not create destructive migrations or modify existing user data without explicit review.
- Use explicit foreign keys and documented constraints for new IAM tables.
- Keep `users` as the canonical identity record and model provider associations through a dedicated `user_id` relationship.

## Dependency restrictions
- Do not install or adopt packages without confirming compatibility with Laravel 13 and the current PHP version.
- Do not substitute a generic OAuth library for a verified OIDC implementation without validation.
- Do not add unnecessary auth guards or duplicate Laravel auth behavior.

## Testing expectations
- Add or update automated tests for any identity, authorization, or security logic change.
- Test redirect safety, guest access, permission enforcement, and account-status enforcement.
- Mock external Google network interactions in feature tests; do not make real provider calls in CI.

## AI coding safety
- Inspect the repository before editing any code.
- Do not fabricate existing classes, routes, or packages.
- Do not expose secrets, tokens, or credentials in output, logs, or documentation.
- Treat all generated code as untrusted until reviewed for security impact.

## Review requirements
- Validate access control using direct HTTP requests and policy checks, not only UI buttons.
- Check that frontend hiding is not mistaken for backend authorization.
- Document any exceptions to the default security model before implementation.

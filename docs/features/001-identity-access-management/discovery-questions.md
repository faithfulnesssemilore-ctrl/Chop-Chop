# Discovery Questions and Resolved Decisions

## Resolved with recommended defaults
This feature began with unresolved IAM decisions. The following defaults are now approved and will be used as the implementation basis:

1. Support email/password and Google sign-in for customers.
2. Email verification is required for sensitive account actions and checkout.
3. Customers may register with Google without setting a password when the user identity is otherwise valid and verified.
4. Administrative accounts are not publicly self-registered.
5. Admin and agent accounts are created through trusted workflows.
6. Customer accounts do not auto-link to Google accounts based on email alone.
7. Provider linking requires controlled confirmation and reauthentication.
8. Google-only account sign-in is not allowed as a bypass for application authorization.
9. Guests may browse and use temporary carts; checkout requires authentication.
10. `super_admin` remains the only role with broad permission management authority.
11. MFA is mandatory for `super_admin` and `admin`.
12. Session revocation, audit logging, and secure redirect protection are required.

## Deferred future capabilities
- Additional identity providers beyond Google.
- More advanced delegated admin workflows.
- Full customer self-service account linking beyond the minimum implementation.
- Formal staff privacy review for broader audit access.

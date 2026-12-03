# IAM Test Plan

## Core coverage
- Successful customer registration and login
- Google callback validation failures
- Invalid state, invalid nonce, wrong issuer, wrong audience
- Expired Google identity token handling
- Unverified Google emails are rejected
- Guest protected-action redirect and restore flow
- Unauthorized direct URL access denies access
- Role escalation and permission revocation checks
- Account suspension behavior and session blocking
- MFA enforcement for privileged users
- Security event creation and restricted audit access

## Test strategy
- Use Pest or PHPUnit feature tests.
- Mock external Google network calls.
- Run direct server-side HTTP assertions for authorization and redirect paths.
- Validate MySQL-specific behavior using the appropriate database configuration later in implementation.

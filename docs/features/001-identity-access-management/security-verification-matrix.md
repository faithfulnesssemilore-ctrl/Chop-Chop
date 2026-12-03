# Security Verification Matrix

| Requirement | Control | Implementation location | Test case | Verification result | Remaining risk |
|---|---|---|---|---|---|
| Brute-force protection | Login throttling | Fortify config and middleware | Login attempts with repeated failures | Pending implementation | Low if rate limits are configured |
| OIDC validation | State, nonce, issuer, audience, expiry checks | Google callback service | Invalid state, invalid nonce, expired token | Pending implementation | Low with strict validation |
| Authorization | Policies and permissions | Route + resource policy layer | Direct URL access as unauthorized user | Pending implementation | Med if policy checks are missing |
| Session fixation | Session regeneration | Auth flow | Old session remains after login | Pending implementation | Low with correct regeneration |
| Admin protection | MFA and approval | Admin auth policy | Privileged action without MFA | Pending implementation | Low if enforcement is strict |
| Customer privacy | Ownership checks | Policy classes | Access another customer order | Pending implementation | Low if policies are correct |
| Redirect safety | Safe redirect validation | Redirect helper/service | Open redirect attempt | Pending implementation | Low with strict allowlist |
| Audit integrity | Security event logging | Event logging layer | Privilege change event recorded | Pending implementation | Med if log access is too broad |

This table is intentionally written as a verification template to be filled during implementation and testing.

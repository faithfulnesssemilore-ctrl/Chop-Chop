# Implementation Plan

## Phase 0 — Baseline and assessment
- Confirm repository architecture and auth baseline.
- Validate Laravel 13 and database state.
- Document the current absence of IAM infrastructure.

## Phase 1 — Approved design lock
- Accept the recommended defaults for customer auth, Google OIDC, guest access, and RBAC.
- Confirm the security policy for admin provisioning and MFA.

## Phase 2 — Data model creation
- Add roles and permissions tables via Spatie migration.
- Add `user_identities` for Google/OIDC linking.
- Add `security_events` and `audit_logs` tables.

## Phase 3 — Auth foundation
- Configure Fortify.
- Add registration, login, logout, verification, reset, and password update flows.
- Add session protections and login throttling.

## Phase 4 — Google OIDC
- Configure provider metadata and callback handling.
- Add secure state and nonce handling.
- Persist provider identity records with strict linking rules.

## Phase 5 — RBAC and policies
- Seed `super_admin`, `admin`, `agent`, `customer` roles.
- Assign permissions.
- Add route and resource policies for admin and customer ownership boundaries.

## Phase 6 — Privileged account protection
- Enforce MFA for privileged users.
- Add session revocation and account suspension handling.
- Add security notifications and audit logging.

## Phase 7 — Security validation
- Run permission tests and route-access tests.
- Validate guest flow, OIDC validation, and session fixation prevention.
- Review logs and risk exposure.

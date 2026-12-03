# Database Design

## Proposed IAM entities
- `users`
- `roles`
- `permissions`
- `model_has_roles`
- `model_has_permissions`
- `role_has_permissions`
- `password_reset_tokens`
- `sessions`
- `user_identities`
- `security_events`
- `audit_logs`

## `user_identities` fields
- `id`
- `user_id` (FK to users)
- `provider` (example: `google`)
- `provider_subject` (stable provider subject)
- `provider_email` (nullable)
- `provider_email_verified` (boolean)
- `created_at`
- `updated_at`

## Constraints
- Unique combination of `provider` and `provider_subject`.
- Enforced `user_id` relationship.
- No provider token storage unless a documented, required business case exists.
- Do not expose IAM tables or security logs to frontend clients.

## Notes
- This design follows Spatie's published migration conventions while retaining a dedicated `user_identities` table for external providers.
- Identity tables remain separate from customer order and product data.

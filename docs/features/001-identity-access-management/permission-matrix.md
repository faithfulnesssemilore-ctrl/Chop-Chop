# Permission Matrix

## Role summary
| Role | Core purpose | Typical access | Protection boundary |
|---|---|---|---|
| `super_admin` | Full application administrator | Security, role management, audit review, privileged settings | Highest risk; MFA + approvals required |
| `admin` | Store operations | Products, orders, customers, inventory, shipping | Cannot modify security role hierarchy |
| `agent` | Support operations | Assigned orders and customer support tasks | No refunds, role assignment, or store security changes |
| `customer` | Account ownership | Profile, addresses, carts, own orders | No access to others' data |
| `guest` | Public browsing | Catalog and public product pages | No protected actions |

## Proposed permissions
- `manage_store_settings`
- `manage_products`
- `manage_inventory`
- `manage_orders`
- `manage_customers`
- `support_customers`
- `view_audit_logs`
- `manage_roles`
- `manage_permissions`
- `suspend_users`
- `view_financial_detail`
- `issue_refunds`
- `manage_security_policy`
- `manage_account_status`
- `view_own_orders`
- `manage_own_profile`
- `manage_own_addresses`
- `place_orders`

## Default assignment model
- `super_admin` receives nearly all privileged permissions.
- `admin` receives operational permissions, but not `manage_roles`, `manage_permissions`, `manage_security_policy`, or `view_audit_logs` by default.
- `agent` receives only support capabilities such as `support_customers` and limited order assistance.
- `customer` receives ownership-based permissions only.

## Denials
- `agent` is denied refund, role assignment, and security-policy management.
- `admin` is denied privilege escalation and security cabinet access.
- `customer` is denied access to any resource not owned by that customer.

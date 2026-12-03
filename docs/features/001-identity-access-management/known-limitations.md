# Known Limitations and Risks

- This plan intentionally does not support arbitrary additional identity providers in the first phase.
- Google OIDC validation depends on environment configuration and carefully maintained provider metadata.
- Admin provisioning remains manual and must be restricted to trusted operational flows.
- This project currently has no existing IAM foundation, so the implementation will be a greenfield identity layer with governance requirements.
- Audit retention and access policies will need future review when operational scale and compliance requirements become known.

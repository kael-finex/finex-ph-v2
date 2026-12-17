# Credit Review and Return Workflow

Application requirements are reviewed through `POST /lending/applications/{application}/checklist-items/{item}/review`. CAD-authorized reviewers can verify only uploaded documents that pass the existing malware-scan policy. Issue and expiry dates are persisted; expired documents cannot be verified. Rejection or resubmission requires a clear reason and persists return metadata for CRO action.

Lead checklist behavior and templates are intentionally unchanged.

# Changelog

Notable changes to `particle-academy/laravel-jobs`.

**BREAKING** marks anything that can stop working on upgrade. This package is
pre-1.0, so breaking changes land in MINOR releases — read those entries before
upgrading.

---

## [Unreleased]

## 0.1.1 — 2027-01-01

### Security
- Candidate HTTP endpoints previously trusted an unauthenticated input identity
  by default; this is now off. **Consumer action:** authenticate candidate requests.
  Internal callers may explicitly enable `allow_input_user_id` only behind their
  own authentication boundary. Authentication failure no longer recommends input identities.
- A partially loaded employer could bypass its configured publishing approval.
  The gate now reads an omitted existing column before deciding, and refuses
  when it cannot verify approval. **Consumer action:** upgrade; no API changes.


## 0.1.0 — 2026-08-01

**First published release.** Job postings and applications for Laravel, with host-supplied employer/user models and deny-by-default authorization (`AuthorizesEmployers`, `GatesPublishing`) — removing a host binding switches the feature off rather than opening it up.

### Added

- **CI** — matching the rest of the Fancy kit.
- This changelog. Entries start here rather than being reconstructed after the
  fact: the reasoning behind the earlier commits has already evaporated, and
  inventing it would be worse than admitting the gap.


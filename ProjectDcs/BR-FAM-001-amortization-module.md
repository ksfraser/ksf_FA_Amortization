# BR-FAM-001 — Amortization FA Module

The ksf_FA_Amortization module shall expose the loan register to FrontAccounting
users through the GL application menu:
- "Loans" tab (view, requires SA_AMORTIZATION_VIEW).
- "New Loan" tab (create, requires SA_AMORTIZATION_MANAGE).

Loans are persisted in `0_ksf_amortization_loans` and schedules in
`0_ksf_amortization_schedule`, both using the `0_` company prefix.

GL posting uses the GL account roles configured on the module (loan liability,
interest expense, cash/bank) and writes via FA's `add_gl_trans`.

Sub-account GL codes are calculated as `{main_gl}.{person_code}.{suffix}.{instance}`,
where the person code identifies the household member (oldest to youngest) and
the suffix is derived from the registered account type per the suffix mapping
table.

# BR-FAM-002 — Security

The module declares `SS_ksf_FA_Amortization = 202 << 8` with security areas:
- SA_AMORTIZATION_VIEW (bit 1)
- SA_AMORTIZATION_MANAGE (bit 2)

All page scripts set `$page_security` before `session.inc` and call
`add_access_extensions()`.

## Relationships

**Use Cases:** `ksf_FA_Amortization/ProjectDcs/UC-FAM-001-amortization-module.md`
**Tests:** 

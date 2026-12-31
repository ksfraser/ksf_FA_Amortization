# MANTIS-IMPORT — Imported Mantis items for ksf_FA_Amortization

**Repo:** `ksf_FA_Amortization`  
**Source:** Mantis — https://fhsws002.ksfraser.com/infra/software-devel/mantis/  
**Source project(s):** Frontaccounting  
**Imported:** 2026-12-08 by opencode  
**Items:** 1 total (1 active, 0 resolved historical) — Business Requirement 1

> **Import log, not a spec.** Each entry preserves the original Mantis id for traceability (source of truth). Items may be stale and/or superseded by newer requirements or code — verify before implementing, then mint a formal `BR-/FR-/UT-` doc (see AGENTS_ARCH.md) and link it back here.

**Legend:** BR=Business Requirement · FR=Functional Requirement · IDEA=idea/proposal · BUG=defect · HOWTO=developer note · UT/FT/AT=tests · MOD=module/architecture.  
**Disposition:** *Active* = needs assessment · *Historical* = resolved in Mantis · *Already documented* = existing ProjectDcs file(s) cover it.

## Business Requirements

### Mantis #0001008 — [BReq] Amortization Accrual - Journal Entries
- **Type:** Business Requirement (BR)
- **Mantis status:** new / resolution: open
- **Source:** mantis #0001008 — https://fhsws002.ksfraser.com/infra/software-devel/mantis/view.php?id=1008
- **Source project:** Frontaccounting
- **Disposition:** Active — verify against current code (may be superseded)

> I would like to suggest a function similar to the Revenue/Cost Accrual screen in that a Mortgage payment or Auto Loan could be set up. 
> 
> While I could take the entire loan (principal + cost i.e. interest) and divide over the period, the reality is that you pay more interest at the start of the loan and less principal, and as time goes on there is a small shift from payment to payment as to the amount that is principal and that which is interest.
> 
> If I hold the loan for its entire duration (i.e. I pay off the car) then the averaged interest (para above) is a wash, but if I sell the asset and must pay off the outstanding principal, the interest calculations will therefore be off. This also can have tax implications if the interest is deductible (business use is, here).
> 
> To adopt the Cost Accrual method, we would need 3 accounts instead of 2 - Outstanding Principal, Principal Payment Accrual Account, and Interest Paid accrual account. We would then also need the Interest and the Principal Payment amounts to be calculated using the amortization formula instead of simply dividing the accrual amount by the number of periods.
> 
> I'll be adding this to my personal TODO programming list, but it will be a medium to low priority for my projects list, so if someone else has time to take a swing at this...

## Promoted requirement docs (individual files)

Minted per AGENTS.md (one requirement per file). Each doc carries the
Mantis source link and points back to this import log.

| Mantis | Type | Doc |
|---|---|---|
| [#0001008](https://fhsws002.ksfraser.com/infra/software-devel/mantis/view.php?id=1008) | BR | [`BR-FAM-002-amortization-accrual-journal-entries.md`](BR-FAM-002-amortization-accrual-journal-entries.md) |

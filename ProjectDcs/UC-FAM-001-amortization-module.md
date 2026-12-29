# UC-FAM-001 — Amortization module
@BABOK Related: UC-FAM-001, BR-FAM-001
Status: Draft — design only
Module: ksf_FA_Amortization
## Summary
Track amortization schedules for loans: register loans, compute recurring journal entries, and manage amortization periods.

## Actors
- Finance administrator

## Preconditions
- Module active; chart of accounts configured.

## Main flow
1. Admin configures the amortization schedule parameters.
2. The module computes accrual amounts per period.
3. Journal entries are drafted/posted per schedule.

## Alternate flows
- **2a. Account missing:** posting is blocked with a clear error.

## Postconditions
- Amortization journal entries exist and are traceable to the schedule.

## Acceptance
- Amortization tracking per UAT-FAM-001.

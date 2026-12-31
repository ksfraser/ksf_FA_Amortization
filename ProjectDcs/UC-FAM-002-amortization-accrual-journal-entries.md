# UC-FAM-002 — Amortization accrual journal entries
@BABOK Related: UC-FAM-002, BR-FAM-002
Status: Draft — design only
Module: ksf_FA_Amortization
## Summary
Generate accrual journal entries from amortization schedules and post them to the GL.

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
- Amortization tracking per UAT-FAM-002.

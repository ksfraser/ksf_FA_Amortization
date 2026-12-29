# ksf_Amortization TODO List

## Immediate Tasks

### 1. Activate module in FA instance
- Go to `http://192.168.1.88:8090/admin/inst_module.php`
- Find `ksf_FA_Amortization` in the module list
- Check the `Active` checkbox
- Click `Update` to save
- Verify activation succeeded

### 2. Run Playwright Integration Tests
- `cd /home/kevin/Documents/ksf_FA_Amortization`
- `npx playwright test tests/amortization.spec.ts --headed`
- Tests: register loan, view schedule, record extra payment, rate change, export CSV

## In Progress

### ksf_FA_Investments Module
- Needs pages/loans.php, pages/loan_entry.php
- Needs PHPUnit tests
- Needs ProjectDcs documentation
- Needs to consume ksf_Investments standalone package

### Person Code / Household Ordering
- Create `0_ksf_amortization_persons` table (person_id, household_id, birth_date, person_code, is_active)
- Person codes assigned oldest-to-youngest within household
- Used in loan register borrower selection
- Handles blended families / new members appended in age order

### RBAC/ACL Integration
- Security areas defined: SA_AMORTIZATION_VIEW, SA_AMORTIZATION_MANAGE, SA_INVESTMENT_ADMIN
- Need to map these to actual permission checks in controllers
- Restrict loan entry/edit/delete based on SA_INVESTMENT_MANAGE
- Restrict summary/view to SA_AMORTIZATION_VIEW

### Related-To Entity Types
- Register loan entity type in Related-To registry
- Allow amortization loans to be related to persons/customers/projects/etc.

## Completed

### Standalone Package: ksf_Amortization
- DTOs: LoanDto, ScheduleEntryDto, LoanEventDto, LoanRateDto, RecurrentJournalTemplateDto, JournalEntryDto, JournalEntryLineDto, GlSuffixMapDto, GlSubAccountDto
- Calculators: PaymentCalculator (PMT formula), ScheduleCalculator
- Service: AmortizationService (originate, list, view, record extra/skip/double/lump-sum payments, record rate changes)
- Repository: LoanRepositoryInterface
- Exceptions: InvalidLoanDataException, LoanNotFoundException, CalculationException
- PHPUnit: 17 tests passing

### FA Module: ksf_FA_Amortization
- hooks.php: security areas (SA_AMORTIZATION_VIEW/MANAGE/ADMIN), capability discovery (GLSUBACCOUNT_CALCULATE, GLSUBACCOUNT_PEEK, GLSUBACCOUNT_LIST_SUFFIX_MAP, SUFFIX_MAP_LIST, SUFFIX_MAP_UPDATE)
- App shell: AmortizationAppShell with LoansTabController, SuffixMapTabController, BankAccountTabController
- Front controller: AmortizationFrontController
- Repository: FaLoanRepository (native db_* API)
- Service: AmortizationManager (wires standalone service + GL posting)
- Pages: pages/loans.php (summary + entry form), pages/loan_entry.php (entry + schedule + events + recurrent journals)
- SQL: 7 per-table SQL files + uninstall variants
- Composer: depends on ksfraser/ksf-amortization ^1.0, ksfraser/ksf-fa-common ^1.0, ksfraser/html ^1.0, ksfraser/exceptions ^1.3

### ksf_FA_Investments Module (Skeleton)
- hooks.php, index.php, App shell, InvestmentTabController, FaInvestmentRepository, InvestmentManager
- SQL: 0_ksf_investment_loans.sql, 0_ksf_investment_schedule.sql, 0_ksf_investment_loan_events.sql, 0_ksf_investment_loan_rates.sql
- pages/loans.php (loan entry + schedule view)

### Standalone Packages on Packagist
- ksfraser/ksf-amortization v1.0.0
- ksf_Investments v1.0.0
- ksf-encryption v1.0.0
- ksfii_PersonalRecordsOrganizer v1.0.0

## Pending User Decisions
1. Complete ksf_FA_Investments page implementations?
2. Implement person code age-ordering logic?
3. Implement blended family / household remapping logic?
4. Wire RBAC/ACL integration?
5. Implement Related-To entity type registration?
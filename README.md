# DMMIS — Business & Personal Money Management

A self-hosted, single-owner PHP/MySQL application. All CSS and JavaScript are included locally; no CDN or internet dependency is needed after installation.

## AMPPS installation
1. Start Apache and MySQL in AMPPS. Use PHP 7.4 or newer (PHP 8.x recommended), with PDO and pdo_mysql enabled.
2. Extract the ZIP. Copy the **DMMIS** folder into AMPPS **www** (for example `C:\Program Files\Ampps\www\DMMIS`).
3. Open phpMyAdmin, select **Import**, and import `DMMIS/database/dmmis.sql`. This creates the database `dmmis`, tables and starting activity/account categories. There are no sample financial transactions.
Configure account and database credentials locally before running the application.
Configure account and database credentials locally before running the application.
6. Under **Money accounts**, enter balances held before the first date you will record. Rename the default accounts and businesses as needed.

If Apache uses a different port, include it in the URL, for example `http://localhost:8080/DMMIS/`.

## Daily workflow
- Add a business for each activity you want to compare: banana farming, cows, chickens, goats, rental houses, real-estate projects or any new activity.
- Use **Record money** for business receipts, business costs, family expenses, account transfers and owner capital.
- Add loans in **Loans & debts**. The issue transaction is created automatically. Choose whether you borrowed or lent money, then record payments against that loan.
- Enter **total agreed interest in RWF**, not a percentage. The application does not calculate compound interest, fees or amortisation schedules. Record principal and interest separately on each payment.
- Add rental units and tenants. Select a reporting month and click **Generate charges**. This adds one full monthly charge per occupied eligible unit. Repeating generation preserves existing charges. Collect payments against the charge; overpayment is blocked.
- The reporting month filters income/expenses, ledger, business cards and rent charges. Account cards and dashboard available money use **all recorded dates**. Reports show opening and closing accounts for the chosen month.
Configure account and database credentials locally before running the application.

## Accounting rules
- Business income and rent count as income. Business payments and loan interest paid count as expenses. Interest collected counts as income.
- Borrowed principal, lent principal, principal repayments, account transfers and owner capital do not count as business income or expense.
- Personal spending reduces account balances but stays separate from business expenses.
- Account balances are calculated from opening balances plus the ledger; deleting a movement recalculates balances. Negative balances are allowed, so you can record overdrafts or backdated entries; verify balances against your actual accounts.
- Loans track principal and fixed agreed interest separately, with partial payments and no overpayment. Financial changes are serialized in a database transaction to prevent simultaneous overpayment.
- Cash operating surplus is receipts minus business payments. This is a cash-management system, not a statutory accounting package: no automatic depreciation, asset capitalisation, inventory costing, tax or accrual profit.
- Capital purchases need deliberate classification. To exclude them from operating spending in this version, record as owner withdrawal and describe the acquisition; this tracks cash but does not produce an asset register.
- Rental charges are full-month amounts, not prorated. A tenant and lease must exist before generation. When a tenant changes, end the old lease and create a new unit record with a distinct lease name to preserve the prior tenant's history. Old charges keep their original amounts if rent changes later.
- To record an existing loan accurately, start from its original issue and repayments, and use account opening balances from before those entries. There is no separate opening-debt import feature.

## Corrections and history
Businesses, accounts and rental records can be edited. Financial transactions are deliberately corrected by deleting and re-entering them; linked loan issue entries must be removed through the loan record. Repayments must be deleted before deleting a loan. Linked business/account/unit records cannot be deleted until dependent records are removed. Audit history records creates, edits and deletions, but is not an immutable regulatory audit trail.

## Backups and hosting
Export **dmmis** from phpMyAdmin regularly and keep the project folder, especially configuration. Restore by importing a SQL backup into the matching database. JSON export is a reference copy, not a restore file.

Configure account and database credentials locally before running the application.

## Files
- `index.php`: application shell
- `api.php`: authenticated API and financial validation
- `assets/app.js`: user interface
- `assets/finance.js`: balance and reporting calculations
- `assets/style.css`: responsive design and print styles
- `config/database.php`: connection settings
- `database/dmmis.sql`: phpMyAdmin import
- `tests/finance.test.js`: financial logic checks (`node tests/finance.test.js`)

No external libraries, build process or Composer installation is required.

## Verification in the build environment
JavaScript syntax checks, PHP source parsing, eight screen-rendering DOM checks, form-type switching and eight financial calculation checks passed. PHP/MySQL end-to-end execution and browser visual layout testing could not be completed because the environment lacked PHP, MySQL and a browser runtime. Run the installation and verify receipts, expenses, transfers, loan payments and rental collections in AMPPS before entering live financial records.

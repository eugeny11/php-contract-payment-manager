# Manual Test Cases

## Environment

- Application: Contract & Payment Manager
- Version: 0.1.0
- Mode: Browser-based demonstration
- Frontend: HTML, CSS, Vanilla JavaScript
- Backend connection: Not required
- Data storage: In-memory JavaScript state

## Executed Test Cases

| ID | Test scenario | Expected result | Status |
|---|---|---|---|
| TC-01 | Open application | Dashboard renders correctly | Passed |
| TC-02 | Register PAY-008 for 500.00 EUR | Pending payment is created | Passed |
| TC-03 | Confirm PAY-008 | Outstanding balance becomes 700.00 EUR | Passed |
| TC-04 | Register payment for 800.00 EUR | Overpayment is rejected | Passed |
| TC-05 | Register duplicate PAY-008 | Duplicate reference is rejected | Passed |
| TC-06 | Register PAY-010 for 700.00 EUR | Pending payment is created | Passed |
| TC-07 | Confirm PAY-010 | Contract is automatically completed | Passed |
| TC-08 | Reload browser page | Initial demo data is restored | Passed |

## Additional Test Scenarios

| ID | Test scenario | Expected result | Status |
|---|---|---|---|
| TC-09 | Filter active contracts | Only active contracts are displayed | Not recorded |
| TC-10 | Filter completed contracts | Only completed contracts are displayed | Not recorded |
| TC-11 | Switch selected contract | Financial summary and history are updated | Not recorded |
| TC-12 | Submit zero payment amount | Validation error is displayed | Not recorded |
| TC-13 | Confirm payment exceeding remaining balance | Confirmation is rejected | Not recorded |

## Backend Testing Status

PHP unit test scenarios are included in MoneyTest.php.

PHP API integration, MySQL transactions, database locking
and concurrent payment processing have not been executed
in a live server environment.

## Conclusion

The browser-based demonstration successfully implements
the core payment workflow, financial calculations,
duplicate reference validation, overpayment prevention
and automatic contract completion.

All payment operations are simulated.
No real financial transactions are performed.
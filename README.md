# PHP Contract & Payment Manager

A full-stack engineering demonstration of contract management,
financial calculations and simulated payment processing using
PHP, MySQL and Vanilla JavaScript.

Developed by **Nemeton Web Portals**.

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E)
![HTML5](https://img.shields.io/badge/HTML5-E34F26)
![CSS3](https://img.shields.io/badge/CSS3-1572B6)
![Version](https://img.shields.io/badge/version-0.1.0-blue)

## Project Overview

This project demonstrates a modular approach to building
a contract and payment management application.

It includes a relational database, a PHP backend with
separated business and data access layers, JSON API endpoints
and a responsive customer dashboard.

The project is inspired by previous commercial experience
working with PHP/MySQL-based customer portals and financial
business logic.

It is an independently developed demonstration project.
No original commercial source code, confidential information
or real customer data is included.

## Application Preview

![Customer Dashboard](docs/dashboard.png)

## Key Features

### Contract Management

- Customer-specific contract retrieval
- Contract status filtering
- Financial summaries
- Outstanding balance calculation
- Payment progress calculation
- Automatic completion of fully paid contracts
- Contract ownership validation

### Payment Management

- Pending payment registration
- Simulated payment confirmation
- Payment history
- Unique payment references
- Duplicate reference prevention
- Overpayment prevention
- Payment status validation
- Idempotent payment confirmation

### Backend Engineering

- Object-oriented PHP
- Repository Pattern
- Service Layer Pattern
- Dependency Injection
- Separation of Concerns
- PDO and prepared SQL statements
- Database transactions
- Pessimistic row locking
- Exception handling
- Strict typing
- PSR-4 autoloading
- JSON API endpoints

### Frontend Engineering

- Semantic HTML5
- Responsive CSS Grid and Flexbox layout
- Vanilla JavaScript
- Dynamic DOM rendering
- Fetch API
- Async/await
- Form validation
- Native HTML dialog
- Loading and error states
- Accessible interface controls
- Financial progress indicators

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.2+ (64-bit) | Backend and business logic |
| MySQL 8.0.16+ | Relational database |
| PDO | Database access |
| Composer | PSR-4 autoloading |
| JavaScript ES6+ | Frontend application logic |
| HTML5 | Semantic interface structure |
| CSS3 | Responsive styling |
| JSON | Client-server data exchange |
| Git | Version control |

## Application Architecture

```text
Customer Dashboard
HTML / CSS / JavaScript
          |
          | HTTP / JSON
          v
       PHP API
          |
          v
     Service Layer
          |
          +---- Money
          |
          v
   Repository Layer
          |
          v
      PDO / MySQL
```

The application separates presentation, HTTP request
handling, business rules and database operations.

The Service Layer is responsible for financial validation
and business decisions, while repositories encapsulate
database queries.

## Project Structure

```text
php-contract-payment-manager/
├── config/
│   └── database.php
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   └── queries.sql
├── examples/
│   └── payment-workflow.php
├── public/
│   ├── api/
│   │   ├── _common.php
│   │   ├── contracts.php
│   │   └── payments.php
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css
│   │   └── js/
│   │       └── app.js
│   └── index.html
├── src/
│   ├── Domain/
│   │   └── Money.php
│   ├── Infrastructure/
│   │   └── Database.php
│   ├── Repository/
│   │   ├── ContractRepository.php
│   │   └── PaymentRepository.php
│   └── Service/
│       ├── ContractService.php
│       └── PaymentService.php
├── tests/
│   ├── MoneyTest.php
│   └── manual-test-cases.md
├── .gitignore
├── bootstrap.php
├── composer.json
└── README.md
```

## Database Design

The database consists of three related entities:

```text
users
  |
  | 1:N
  |
contracts
  |
  | 1:N
  |
payments
```

The schema demonstrates:

- Primary and foreign keys
- Unique constraints
- Composite indexes
- Referential integrity
- CHECK constraints
- ENUM-based statuses
- DECIMAL monetary storage
- InnoDB transaction support

The database directory also contains fictional seed data
and ten standalone SQL reporting queries.

These queries demonstrate JOIN, SUM, COUNT, GROUP BY,
COALESCE, CASE, subqueries and monthly financial reporting.

## Financial Calculations

Monetary calculations are performed using integer minor
units instead of floating-point arithmetic.

MySQL stores monetary values as DECIMAL(12, 2).

PHP converts decimal strings into integer values before
performing financial calculations.

```php
$total = Money::toMinorUnits('3000.00');
$paid = Money::toMinorUnits('1800.00');

$outstanding = $total - $paid;

echo Money::toDecimal($outstanding);

// Expected output: 1200.00
```

The JavaScript demonstration implements the same
two-decimal monetary model using BigInt.

Financial dashboard totals are grouped by currency,
preventing unrelated currencies from being added together.

## Payment Processing Workflow

Payment registration and confirmation are separate
business operations.

```text
Register payment
       |
       v
    Pending
       |
       v
Validate contract and outstanding balance
       |
       v
Confirm payment
       |
       v
      Paid
       |
       v
Recalculate outstanding balance
       |
       v
Complete contract if fully paid
```

Only confirmed payments contribute to the paid amount.

Pending payments do not reserve the outstanding balance.
The balance is therefore checked again during confirmation.

## Transaction Management

Payment confirmation is designed to execute inside
a database transaction.

```php
$this->pdo->beginTransaction();

try {
    $result = $operation();

    $this->pdo->commit();

    return $result;

} catch (Throwable $exception) {
    if ($this->pdo->inTransaction()) {
        $this->pdo->rollBack();
    }

    throw $exception;
}
```

The implementation uses SELECT FOR UPDATE to lock
the contract before locking the payment record.

This design is intended to serialize payment confirmation
operations for the same contract and prevent concurrent
overpayment when all writers follow the same locking protocol.

Payment confirmation is also designed to be idempotent:
confirming an already paid payment does not apply it again.

Concurrent database behavior has not yet been verified
through integration testing.

## API Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/contracts.php | Retrieve customer contracts |
| GET | /api/contracts.php?contract_id=1 | Retrieve financial summary |
| GET | /api/payments.php?contract_id=1 | Retrieve payment history |
| POST | /api/payments.php | Register or confirm a payment |

### Register Payment

```json
{
    "action": "register",
    "contract_id": 1,
    "reference": "PAY-008",
    "amount": "500.00"
}
```

### Confirm Payment

```json
{
    "action": "confirm",
    "contract_id": 1,
    "reference": "PAY-008"
}
```

### Example Error Response

```json
{
    "success": false,
    "message": "Payment exceeds outstanding balance."
}
```

The API uses structured JSON responses and HTTP status
codes for validation errors, duplicate references,
unsupported requests and internal server failures.

## Application Modes

### 1. Browser Demo Mode

The default application mode runs entirely in the browser.

No PHP installation, database, web server or Composer
dependencies are required.

Open:

```text
public/index.html
```

The demonstration supports:

- Viewing contracts and financial summaries
- Filtering contracts
- Viewing payment history
- Registering simulated payments
- Confirming payments
- Rejecting duplicate references
- Preventing overpayment
- Automatically completing fully paid contracts

All modifications are stored in memory.

Reloading the browser restores the initial demonstration data.

### 2. PHP API Mode

The application also includes a JavaScript API adapter
designed to communicate with the PHP backend.

When the PHP environment and MySQL database are configured,
the API mode can be accessed using:

```text
http://localhost:8000/?mode=api
```

Unlike Demo Mode, API Mode is designed to persist changes
in the MySQL database.

API Mode has not yet been integration-tested.

## Backend Setup

The following instructions describe the intended local
development setup.

### Requirements

- PHP 8.2 or newer (64-bit)
- PDO and PDO MySQL extensions
- MySQL 8.0.16 or newer
- Composer

### Install Dependencies

```bash
composer install
```

### Prepare Database

Create an empty MySQL database and initialize it using:

```text
database/schema.sql
database/seed.sql
```

The file database/queries.sql contains additional
SQL reporting examples.

### Database Configuration

Configure the following environment variables:

```text
DB_HOST
DB_PORT
DB_NAME
DB_USER
DB_PASSWORD
```

Database configuration is located in:

```text
config/database.php
```

Real credentials must not be committed to the repository.

### Start Local PHP Server

From the project root:

```bash
php -S localhost:8000 -t public
```

Open the application in API Mode:

```text
http://localhost:8000/?mode=api
```

The public directory must be used as the document root.

## PHP Usage Example

The project includes a standalone example demonstrating
interaction with the Service Layer.

```php
$app = require __DIR__ . '/../bootstrap.php';

$paymentService = $app['paymentService'];
$contractService = $app['contractService'];

$paymentService->registerPayment(
    1,
    1,
    'DEMO-001',
    '500.00'
);

$paymentService->confirmPayment(
    1,
    1,
    'DEMO-001'
);

$summary = $contractService->getSummary(1, 1);

print_r($summary);
```

A complete example is available in:

[examples/payment-workflow.php](examples/payment-workflow.php)

Run examples against a disposable demonstration database only.

## Testing

### Manual Frontend Testing

The browser-based demonstration has been manually tested.

Verified scenarios include:

- Dashboard rendering
- Payment registration
- Payment confirmation
- Outstanding balance recalculation
- Duplicate reference rejection
- Overpayment prevention
- Automatic contract completion
- Restoration of initial data after page reload

Detailed test cases:

[tests/manual-test-cases.md](tests/manual-test-cases.md)

### PHP Unit Tests

The project includes 14 standalone PHP test cases
covering monetary conversion, decimal formatting,
exact arithmetic and invalid input handling.

To execute the tests in a configured PHP environment:

```bash
php tests/MoneyTest.php
```

The PHP unit test suite has been prepared but has not
yet been executed.

### Testing Status

| Component | Status |
|---|---|
| Browser demo | Manually tested |
| Demo payment workflow | Manually tested |
| PHP monetary unit tests | Implemented, not executed |
| PHP API integration | Not executed |
| MySQL transaction integration | Not executed |
| Concurrent payment processing | Not executed |

## Security Considerations

The implementation demonstrates several defensive
programming techniques:

- Prepared SQL statements
- Input validation
- Contract ownership checks
- Environment-based database configuration
- Controlled payment status transitions
- Transaction rollback
- Safe DOM rendering using textContent
- Separation of public and internal application files
- Generic internal server error responses

## Scope and Limitations

This repository is an engineering demonstration,
not a production-ready financial application.

The current implementation does not include:

- Production authentication or authorization
- Real payment gateway integration
- Real financial transactions
- Refund processing
- Currency conversion
- Full financial audit logging
- Production-level security hardening
- Verified concurrent transaction testing

The PHP API uses a fixed demonstration customer identity.

Payment confirmation is simulated and must not be
interpreted as verification of an actual financial transfer.

The application is intended for local demonstration
and technical evaluation only.

## Engineering Concepts Demonstrated

- Object-Oriented Programming
- Repository Pattern
- Service Layer Pattern
- Dependency Injection
- Separation of Concerns
- Encapsulation
- DRY principle
- Lazy Initialization
- Relational Database Design
- Financial Data Validation
- Transaction Management
- Pessimistic Locking
- Idempotency
- Asynchronous JavaScript
- Client-Server Architecture
- Responsive Frontend Development

## Author

**Eugeny Iakovlev**

Nemeton Web Portals — Serbia

Independent Web Developer / CMS & Backend Specialist

Portfolio:
https://nemeton-webportals.co.rs/projects/

GitHub:
https://github.com/eugeny11

Contact:
eugenygrannus@aol.com

---

Developed as an independent engineering portfolio project.

All customer records and payment operations are fictional.

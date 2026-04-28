# Contact Importer

## How to Run

### Installation

```bash
composer install
```

### Run the Import

```bash
php import.php
```

The script will:
- Read contacts from `data/contacts.json`
- Process and import them to the CRM
- Generate a report in `output/import-results.json`

### Run Tests

```bash
php ./vendor/bin/phpunit
```

---

## What Was Implemented

Built a contact import system that reads JSON data, validates emails, merges duplicates, and sends contacts to a mock CRM API with proper error handling.

**Core workflow:**
1. Read and parse JSON input
2. Validate emails using PHP's `filter_var`
3. Normalize emails to lowercase for consistency
4. Merge duplicates by email, keeping the most complete data
5. Process contacts in configurable batches
6. Send to CRM with retry logic for temporary failures and rate limits
7. Generate a detailed JSON report with success/failure tracking

**Architecture:**
- `ContactImporter`: Main orchestrator handling the full workflow
- `EmailValidator`: Email validation and normalization logic
- `ContactMerger`: Duplicate detection and merging strategy
- `MockCrmClient`: Simulated CRM API (provided)

Error handling covers:
- Invalid/missing emails (skipped with reason)
- Rate limiting (waits and retries with backoff)
- Temporary failures (retries up to max attempts)
- Permanent failures (logged in report)

---

## Assumptions

- Email is the unique identifier for contacts
- When merging duplicates, non-empty values from any record are kept
- Rate limit `retry_after` is respected with `sleep()`
- 400-level errors (except 429) are permanent and shouldn't be retried
- 500-level errors are temporary and worth retrying
- Batch size and retry limits are configurable via constructor
- Input is always valid JSON (throws exception otherwise)
- No need for logging to external systems (results are in the report)

---

## What I Would Improve With More Time

**Production readiness:**
- **Logging**: Integrate PSR-3 logger (Monolog) for structured logging with context
- **Event system**: Dispatch events for imports, failures, rate limits for monitoring
- **Database persistence**: Store import history, track retries, enable resume after crashes
- **Async processing**: Use queue system (RabbitMQ/Redis) for large datasets
- **Configuration**: Move batch size, retries, paths to config file or env vars
- **Validation**: More robust contact validation (phone format, required fields)
- **Rate limiting**: Exponential backoff instead of fixed sleep times
- **Metrics**: Track import duration, success rates, CRM response times
- **Error reporting**: Send alerts on high failure rates
- **Idempotency**: Track already-imported contacts to prevent duplicates on reruns
- **Data sanitization**: Clean phone numbers, standardize state codes
- **Partial imports**: Support importing from specific line/offset for large files
- **CSV support**: Handle multiple input formats with adapters
- **API client abstraction**: Interface for CRM client to enable mocking and swapping providers

**Code improvements:**
- Dependency injection container (PHP-DI)
- Stricter type hints with return types on all methods
- More granular exceptions (InvalidContactException, CrmException)
- Value objects for Contact, Email, ImportResult
- Strategy pattern for different merge strategies
- Better test coverage (edge cases, integration tests)
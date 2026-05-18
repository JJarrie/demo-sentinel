# docs/tools.md — Tooling & Quality

This document describes the tools used to keep code quality high in this project and how they should be run.  
The tools are assumed to be installed as **dev dependencies** via Composer.

Tools covered:

- php-cs-fixer (coding style)
- PHPStan (static analysis)
- Rector (automated refactoring / upgrades)
- PHPUnit (unit and integration tests)
- Symfony Panther (end‑to‑end browser tests)

---

## 1. Global expectations

- Code pushed to shared branches (e.g. `main`, `develop`) must:
    - Pass coding standards checks.
    - Pass static analysis.
    - Pass the test suite (PHPUnit and Panther where applicable).
- CI is expected to run at least:
    - php-cs-fixer in check mode.
    - PHPStan.
    - PHPUnit (and Panther tests if configured).

Where possible, define Composer scripts to standardize commands:

```json
{
  "scripts": {
    "cs:fix": "php-cs-fixer fix",
    "cs:check": "php-cs-fixer fix --dry-run --diff",
    "analyse": "phpstan analyse",
    "rector": "rector process",
    "test": "phpunit",
    "test:panther": "phpunit --testsuite=panther"
  }
}
```

---

## 2. php-cs-fixer — coding style

We use **php-cs-fixer** to enforce a consistent coding style.

### 2.1 Base rules

- Base rule set: `@PSR12` (PSR‑12 coding standard).
- Recommended extra rules:
    - `strict_param` enabled.
    - `array_syntax` with short arrays (`[]`).
    - Additional rules can be added as needed, but must be shared in the repo.

Example `.php-cs-fixer.php`:

```php
<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__ . '/src')
    ->in(__DIR__ . '/tests')
;

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
        'strict_param' => true,
        'array_syntax' => ['syntax' => 'short'],
    ])
    ->setFinder($finder)
;
```

### 2.2 Commands

- Fix style locally:

  ```bash
  composer cs:fix
  ```

- Check style (CI / pre‑push):

  ```bash
  composer cs:check
  ```

Developers and the AI agent should ensure code examples follow the configured style.

---

## 3. PHPStan — static analysis

We use **PHPStan** for static analysis.

### 3.1 Configuration

- Main config file: `phpstan.neon` (or `phpstan.neon.dist`).
- Start with a reasonable level (e.g. 5 or 6) and increase over time.
- Use the Symfony extension (`phpstan/phpstan-symfony`) for better understanding of:
    - Container services.
    - Routing.
    - Doctrine entities and repositories.

Typical `phpstan.neon` includes:

- `paths` pointing to `src/` and `tests/`.
- Symfony extension configuration (kernel, container).
- Ignored errors only when strictly necessary.

### 3.2 Commands

- Run analysis:

  ```bash
  composer analyse
  ```

The AI agent should avoid suggesting code that would obviously fail PHPStan at the configured level (e.g. incorrect types, undefined methods or properties).

### 3.3 Rules

THE AI agent is not allowed to change PHPStan configured level except if is explicitly asked.
The AI agent is not allowed to add ignoreErrors to avoid having to fix PHPStan errors.

---

## 4. Rector — automated refactoring

We use **Rector** to apply automated refactorings and upgrades (PHP / Symfony).

### 4.1 Usage philosophy

- Rector is used for:
    - Migrating to new PHP versions.
    - Applying Symfony upgrade sets.
    - Large‑scale mechanical refactors (e.g. renaming patterns, deprecations).
- Rector is **not** run on every commit; typically:
    - On dedicated branches (e.g. `feature/rector-php-85-upgrade`).
    - With a limited set of rules per run, to keep changes reviewable.

### 4.2 Configuration

- Main config file: `rector.php`.
- Include relevant sets (e.g. Symfony, PHP versions) and project‑specific rules.

Example concepts:

- Use Symfony sets for framework upgrades.
- Use PHP sets to adopt new language features when stable for the project.

### 4.3 Commands

- Run Rector (dry‑run recommended first):

  ```bash
  composer rector -- --dry-run
  ```

- Apply changes:

  ```bash
  composer rector
  ```

Always review Rector PRs carefully and run the full test suite (including static analysis) after applying changes.

---

## 5. PHPUnit — unit and integration tests

We use **PHPUnit** as the main testing framework, integrated with Symfony’s testing tools.

### 5.1 Test structure

- Tests live under `tests/` with a structure mirroring `src/` where relevant.
- Recommended separation:
    - `tests/Unit/` for pure unit tests (Domain, Application).
    - `tests/Integration/` for integration tests (repositories, services with DB, etc.).
    - `tests/Functional/` for HTTP‑level tests using Symfony’s `WebTestCase` or Panther.

### 5.2 Configuration

- PHPUnit configuration file: `phpunit.dist.xml` (and optional `phpunit.xml` local override).
- Bootstrap with Symfony kernel where functional tests are needed.

Key expectations:

- New non‑trivial domain or application logic should come with unit tests.
- New controllers or endpoints should be covered by functional tests when possible.

### 5.3 Commands

- Run full test suite:

  ```bash
  composer test
  ```

- Optionally, define separate suites (unit/integration/functional) in `phpunit.xml` and mirror them with custom Composer scripts.

---

## 6. Symfony Panther — end‑to‑end browser tests

We use **Symfony Panther** for browser‑based end‑to‑end (E2E) tests on critical flows.

### 6.1 Purpose

- Test the application through a real browser using WebDriver:
    - Modern JS behavior.
    - Client‑side interactions.
    - Full stack behavior (frontend + backend) when applicable.

- Panther complements, not replaces:
    - Unit tests (Domain, Application).
    - Functional tests (HTTP level without real browser).

### 6.2 Setup

- Panther tests live under `tests/Panther/` or inside `tests/Functional/` with a dedicated testsuite.
- Use `PantherTestCase` as a base class for E2E tests.

Considerations:

- E2E tests are slower; keep them for critical user journeys and smoke tests.
- They may require additional infrastructure (e.g. ChromeDriver, Selenium, or remote WebDriver services in CI).

### 6.3 Commands

- Run Panther tests (if defined as a separate testsuite):

  ```bash
  composer test:panther
  ```

Make sure CI is configured to start the necessary services (browser, WebDriver) before running Panther tests.

---

## 7. Local development vs CI

- **Local development**:
    - Developers are encouraged to run:
        - `composer cs:fix` before committing.
        - `composer analyse` and `composer test` before pushing.

- **CI pipeline** (minimal expectation):
    1. Install dependencies.
    2. Run `composer cs:check`.
    3. Run `composer analyse`.
    4. Run `composer test`.
    5. Optionally run Panther tests (on a separate job or nightly).

The CI configuration (GitHub Actions, GitLab CI, etc.) should live in the repository and reflect these steps.

---

## 8. How the AI agent should use these tools

When suggesting changes or instructions, the AI agent should:

- Reference these commands by name (e.g. “run `composer analyse` before opening a PR”).
- Assume that:
    - Code examples must conform to php-cs-fixer rules (PSR‑12, short arrays, strict params).
    - Types and return values must satisfy PHPStan at the configured level.
    - New features must be covered by PHPUnit tests where non‑trivial.
    - Critical user flows may warrant Panther E2E tests.

If a proposed refactor would likely break any of these checks, the agent should explicitly mention the need to update tests or configuration accordingly.

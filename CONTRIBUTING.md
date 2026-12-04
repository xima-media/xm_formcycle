# Contributing

Thanks for considering contributing to this extension!

For development, we use [DDEV](https://ddev.readthedocs.io/en/stable/). Set it up before continuing.

## Preparation

```bash
# Clone repository
git clone git@github.com:xima-media/xm_formcycle.git
cd xm_formcycle

# Start DDEV project
ddev start

# Install dependencies
ddev composer install

# Setup TYPO3 with a prefilled database (destroys the local DDEV database)
ddev init-typo3
ddev restart
```

Use the URL reported by `ddev describe`, with `/typo3/` for the backend. Logins: `admin` / `Passw0rd!` (administrator) and `editor` / `Passw0rd!` (editor group). Do not expose the demo publicly with these credentials.

The demo site uses a mock formcycle server (`Tests/Fixtures/FormcycleMock`, served by DDEV under `/formcycle-mock/`) with three forms, so no formcycle account is needed. Its pages show each integration mode: `/integrated`, `/ajax-typo3`, `/ajax-formcycle` and `/iframe`. Functional tests use the same mock as HTTP client handler.

## Code analysis and linters

```bash
# Fix what can be fixed automatically and run all linters
ddev composer sca

# Run all linters in check mode, like the CI
ddev composer ci:sca

# Run a specific linter
ddev composer php:lint
ddev composer php:rector
ddev composer php:fixer
ddev composer php:stan
ddev composer typoscript:lint
ddev composer yaml:lint
ddev composer language:lint
```

Inspect the diff after `composer sca`, especially the generated PHPStan baseline; stage new files before the final `ci:sca` check.

## Tests

```bash
# Unit and functional tests
ddev composer test

# A single suite
ddev composer test:unit
ddev composer test:functional

# Acceptance tests (needs `ddev init-typo3` first)
ddev playwright test --config=playwright.config.ts
```

## Submit a pull request

Thanks for contributing!

Once you have finished your work, please **submit a pull request** and describe
what you've done. Ideally, your PR references an issue describing the problem
you're trying to solve.

All described code quality tools are automatically executed on each pull request.

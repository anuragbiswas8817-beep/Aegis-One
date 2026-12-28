# Native integration tests

Run these from the `panel` directory with a real PHP/Composer/Pest installation and a dedicated testing database whose core schema is already prepared:

```bash
SKIP_MIGRATIONS=1 vendor/bin/pest --bootstrap packages/reseller-billing/tests/bootstrap.php packages/reseller-billing/tests/Feature
```

`SKIP_MIGRATIONS=1` is required. The bootstrap deliberately refuses to run without it and propagates the normalized flag to Laravel's environment sources so the normal panel bootstrap cannot invoke its core `migrate:fresh` refresh or seeder. It discovers only this package through a temporary extension-directory symlink, applies only this package's migration during test setup, and marks it enabled for the test applications. The panel bootstrap still verifies that the configured database name contains `test`; never point it at a production database.

Coverage includes admin authorization, extension-field creation and ownership-immutability checks, reseller root-administrator update guards, live usage aggregation, zero/null resource handling, administrator override warnings, deletion guards, reseller-owned versus pre-existing server suspension, and provider/action-wrapper wiring. PHP-WASM syntax and contract checks are supplemental only; they are not a substitute for these native Laravel/Pest tests.

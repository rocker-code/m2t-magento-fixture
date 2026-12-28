# Magento 2.4.9 — M2T unit tests in GitHub Actions

This protected branch exercises the [consumer workflow](.github/workflows/m2t.yml)
for [M2T issue #94](https://github.com/rocker-code/m2t/issues/94). The checkout
contains no database dump. Use [the release fixture](https://github.com/rocker-code/m2t-magento-fixture/tree/release/magento-2.4.9)
for GraphQL or [main](https://github.com/rocker-code/m2t-magento-fixture/tree/main)
for the Luma store with Sample Data.

The application comes from [Magento Open Source 2.4.9](https://github.com/magento/magento2/tree/755e34dd689021c5165db9d35ecff74f7dc51527).
`app/etc/config.php` lists the 222 core modules. No sample packages are installed.
The M2T template uses a public test key. This fixture uses only public
dependencies. Set the Actions secret `COMPOSER_AUTH_JSON` to the empty JSON
object `{}`. Never supply private credentials to this fixture.

## Validation

The workflow runs on pushes to `ci/m2t-validation`. It deliberately stops at
installation while `M2T_VERSION` is empty. Once a public M2T release and its
images are approved and available anonymously, set the exact version without
`v` in a reviewed change. Verify a positive test count, exit 0 and cleanup.

With a compatible installed CLI and a private Composer configuration, run the
same selection from the repository root. Paths are relative to `magento-2.4.9`:

```sh
m2t unit app/code/Magento/Store/Test/Unit/App/Config/Source/InitialConfigSourceTest.php
```

The following selections are negative controls. Run each separately, preserving
the unit step's `--junit` option and exit handling. Restore the passing
selection after validation.

| Selection | Expected CLI exit |
| --- | --- |
| `dev/tests/unit/M2tValidation/OutcomeTest.php --filter testIntentionalFailure` | 1 |
| `dev/tests/unit/M2tValidation/OutcomeTest.php --filter testSkipped` | 64 |
| `dev/tests/unit/M2tValidation/OutcomeTest.php --filter MissingTest94` | 64 |

To check the missing-secret path, omit the secret binding in a separate
reviewed run. Credential setup must fail before PHPUnit. Check that cleanup
ran after each failure. Keep raw logs and reports private.

See the Magento [OSL](magento-2.4.9/LICENSE.txt) and [AFL](magento-2.4.9/LICENSE_AFL.txt)
licenses and the [M2T template license](.m2t/LICENSE).

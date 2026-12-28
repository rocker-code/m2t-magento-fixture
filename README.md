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

The workflow runs on pushes to `ci/m2t-validation`. It pins the experimental
[M2T 0.3.0-rc.4](https://github.com/rocker-code/m2t/releases/tag/v0.3.0-rc.4)
for disposable test runners. Two fixture-only steps check the clean runner
and record both anonymous image pulls. Expect six tests, exit 0 and cleanup.

With a compatible installed CLI and a private Composer configuration, run the
same selection from the repository root. Paths are relative to `magento-2.4.9`:

```sh
m2t unit app/code/Magento/Store/Test/Unit/App/Config/Source/InitialConfigSourceTest.php
```

The separate [negative controls](.github/workflows/m2t-negative.yml) run only
when that workflow file changes on the protected branch. Each matrix job runs
on a fresh VM and **should fail**. Verify the failing step, exact exit and
successful cleanup. The normal unit workflow keeps its passing selection.

| Selection | Expected CLI exit |
| --- | --- |
| `dev/tests/unit/M2tValidation/OutcomeTest.php --filter testIntentionalFailure` | 1 |
| `dev/tests/unit/M2tValidation/OutcomeTest.php --filter testSkipped` | 64 |
| `dev/tests/unit/M2tValidation/OutcomeTest.php --filter MissingTest94` | 64 |

The `missing-secret` job supplies an empty value to the credential step.
Setup must exit 1 before PHPUnit. Keep raw logs and reports private.

See the Magento [OSL](magento-2.4.9/LICENSE.txt) and [AFL](magento-2.4.9/LICENSE_AFL.txt)
licenses and the [M2T template license](.m2t/LICENSE).

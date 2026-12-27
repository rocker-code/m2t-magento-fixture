# Magento 2.4.9 — isolated GraphQL release fixture

Use this branch to run the original Magento `ProductSearchTest` cases against
an empty catalog. They create their own products and assert exact search
results. For the Luma store with Sample Data, use [main](https://github.com/rocker-code/m2t-magento-fixture/tree/main).

The application comes from [Magento Open Source 2.4.9](https://github.com/magento/magento2/tree/755e34dd689021c5165db9d35ecff74f7dc51527).
`app/etc/config.php` lists the 222 core modules. No sample packages are installed.
The database was exported from a fresh installation before loading Sample Data:
MariaDB 11.4.13, PHP 8.4, OpenSearch, `en_US`, USD, UTC, realtime indexing,
no admin user. The M2T template uses a public test key. Use only in isolation.

From a clean checkout, with a compatible M2T runner:

```sh
echo '00a8fefc553efe9eb711cb1acc19afcfcd963eab11f4adbccfcc91957afdd699  db/magento-2.4.9/dump.sql' | sha256sum -c -
m2t --worktree "$PWD" graphql --sandbox-id release-249 \
  dev/tests/api-functional/testsuite/Magento/GraphQl/Catalog/ProductSearchTest.php \
  --filter testSearch
```

Pin CI to the reviewed commit. Keep this branch separate from the Luma store.
See the Magento [OSL](magento-2.4.9/LICENSE.txt) and [AFL](magento-2.4.9/LICENSE_AFL.txt)
licenses and the [M2T template license](.m2t/LICENSE).

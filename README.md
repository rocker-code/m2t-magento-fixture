# Magento Open Source test fixture for M2T

This repository contains a disposable Luma store with Magento's official Sample Data.
Use it only in an isolated test environment. The template key is public. Never use
production credentials, send email from this store, or expose it to the internet.

## Magento 2.4.9

| Input | Source |
| --- | --- |
| `magento-2.4.9/` | [Magento Open Source 2.4.9](https://github.com/magento/magento2/tree/755e34dd689021c5165db9d35ecff74f7dc51527) |
| Additional modules and media | [Magento Sample Data 2.4.9](https://github.com/magento/magento2-sample-data/tree/636cf945ffb6de988d46b09e2406e75b1451d016) |
| `db/magento-2.4.9/dump.sql` | MariaDB 11.4.13, `en_US`, USD, UTC, no admin account |
| `.m2t/templates/magento-2.4.9/env.php.template` | [M2T template](https://github.com/rocker-code/m2t/blob/695c1dc1d3b575da2b812587762e794eb50ca5f9/skills/m2t-integration-tests/scripts/templates/env.php.template) with a fixed test key |

The dump contains 2,046 product records (including variants), 40 categories
(including roots), 346 reviews, one demo customer and two orders. The demo
customer has no password or reset token. The 801 distinct product gallery
paths include copies made by the Magento importer.

From the repository root, verify the database file:

```sh
echo '419588ec0d4185f9eb88636c1ccf76cbb93b5f5cee4c6c0dc455197a21328017  db/magento-2.4.9/dump.sql' | sha256sum -c -
```

## Selecting a version

Use the Git root as the M2T worktree. `.m2t/config.json` selects one version
at a time. When adding a release, give it its own `magento-X.Y.Z/`,
`db/magento-X.Y.Z/` and `.m2t/templates/magento-X.Y.Z/` directories. Update
`magento_root`, `graphql.dump` and `graphql.env_template` together. Commit
the selection and pin CI to the reviewed commit. Use a separate sandbox ID
for each version. Only 2.4.9 is included today.

## Rebuilding the data

1. In an isolated workspace, start from the upstream Magento revision above,
   install the locked Composer dependencies with PHP 8.4, and run `setup:install`
   against an empty disposable MariaDB database with OpenSearch. Use the public
   test key, `http://m2t.test:8080/`, `search:9200` and the `m2t_functional`
   index prefix. Omit admin credentials.
2. Set indexers to realtime. Copy `app/` and `pub/` from the pinned Sample Data
   tree into the application. Run `bin/magento setup:upgrade`, `bin/magento
   indexer:set-mode realtime`, `bin/magento indexer:reindex` and `bin/magento
   setup:db:status`. Preserve the module list in `app/etc/config.php` and the
   product files referenced by `catalog_product_entity_media_gallery`.
3. On this disposable store only, clear the demo customer's `password_hash`,
   `rp_token`, `rp_token_created_at` and `confirmation`; clear quote hashes,
   order protection codes and client IP fields. Set review IPs to loopback.
   Empty `importexport_importdata` and `import_history`. Verify that there are
   no admin accounts, sessions, integrations or payment tokens.
4. Export with `mariadb-dump --single-transaction --skip-comments --skip-dump-date
   --skip-add-locks --skip-triggers --hex-blob --order-by-primary` after checking
   that there are no triggers or views. Restore into a second empty database,
   verify the counts and review the SQL before committing. Generated timestamps
   and identifiers can change. Update the checksum when replacing the dump.

Upstream licenses and notices are preserved in the application tree, including
[OSL 3.0](magento-2.4.9/LICENSE.txt), [AFL 3.0](magento-2.4.9/LICENSE_AFL.txt)
and the [media license](magento-2.4.9/pub/media/LICENSE.txt).
The M2T environment template is distributed under the [MIT license](.m2t/LICENSE).

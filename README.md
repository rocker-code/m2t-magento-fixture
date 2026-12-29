# Magento Open Source test fixture for M2T

This repository contains three disposable Luma stores with official Sample Data.
Use it only in an isolated test environment. The template key is public. Never use
production credentials, send email from this store, or expose it to the internet.

## Pinned stores

| Directory | Magento Open Source | Sample Data (modules and media) | PHP used for restore | Checksums |
| --- | --- | --- | --- | --- |
| `magento-2.4.7` | [2.4.7-p10](https://github.com/magento/magento2/tree/72561bf80652f57cc642a03e2c9a51d74a285b14) | [2.4.7-p10](https://github.com/magento/magento2-sample-data/tree/267f9a72068c3f0b5f81aa08694b955a1a253a1e) | 8.3.36 | [SHA-256](db/magento-2.4.7/SHA256SUMS) |
| `magento-2.4.8` | [2.4.8-p5](https://github.com/magento/magento2/tree/870a22c63d9d9b68fa3297962e2d5d5841115814) | [2.4.8-p5](https://github.com/magento/magento2-sample-data/tree/a5128d6e3d1fb20cde75e6e098a0d3d07c6073a8) | 8.4.27 | [SHA-256](db/magento-2.4.8/SHA256SUMS) |
| `magento-2.4.9` (default) | [2.4.9](https://github.com/magento/magento2/tree/755e34dd689021c5165db9d35ecff74f7dc51527) | [2.4.9](https://github.com/magento/magento2-sample-data/tree/636cf945ffb6de988d46b09e2406e75b1451d016) | 8.4.27 | [SHA-256](db/magento-2.4.9/SHA256SUMS) |

Each link pins a commit. Use the matching `composer.json` and `composer.lock`
unchanged. Composer 2.10.3 warns about upstream lock freshness on all three
releases; `composer install` and platform checks work without updating packages.
The restore environment used MariaDB 11.4.13, OpenSearch 3.10.0 and Valkey
8.1.12. RabbitMQ 3.13.7 was available; catalog reads do not verify queue delivery.
These are reproduction details, not a support matrix.

## Default store provenance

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

Start with a separate clean checkout of the reviewed Git revision for each
store. Record `git rev-parse HEAD` alongside the chosen directory. In that
root, set `store` to one row below. The default checkout needs no edits.

| `magento_root` | `graphql.dump` | `graphql.env_template` |
| --- | --- | --- |
| `magento-2.4.7` | `db/magento-2.4.7/dump.sql` | `.m2t/templates/magento-2.4.7/env.php.template` |
| `magento-2.4.8` | `db/magento-2.4.8/dump.sql` | `.m2t/templates/magento-2.4.8/env.php.template` |
| `magento-2.4.9` | `db/magento-2.4.9/dump.sql` | `.m2t/templates/magento-2.4.9/env.php.template` |

```sh
set -eu
store=magento-2.4.7
git show HEAD:.m2t/config.json | sed "s/magento-2[.]4[.]9/$store/g" > .m2t/config.json
```

Before installing or importing, verify the selection against the original
default revision and check the files from the repository root. A mixed path
produces a diff even though the three templates currently have identical
contents. A changed dump or lock fails `sha256sum`. Stop on any failure.

```sh
git show HEAD:.m2t/config.json | sed "s/magento-2[.]4[.]9/$store/g" | diff -u - .m2t/config.json
sha256sum -c "db/$store/SHA256SUMS"
```

## Restoring a store

1. Use an isolated network with no published ports. Allocate an empty MariaDB
   database, private cache and search index prefix per store. From the Git root,
   set the connection details for that database and install the locked packages:

   ```sh
   export MAGENTO_DB_HOST=db MAGENTO_DB_PORT=3306 MAGENTO_DB_NAME=store MAGENTO_DB_USER=fixture MAGENTO_DB_PASSWORD=''
   (cd "$store" && composer install --prefer-dist --no-interaction && composer check-platform-reqs)
   mariadb --host="$MAGENTO_DB_HOST" --port="$MAGENTO_DB_PORT" --user="$MAGENTO_DB_USER" \
     "$MAGENTO_DB_NAME" < "db/$store/dump.sql"
   ```

   Use a private client option file for database authentication if needed.
   Keep `app/etc/config.php` from the selected store. Do not run setup:install
   or reimport Sample Data over a restored dump.
2. Export every placeholder in the selected template. Use disposable values
   safe in PHP single-quoted strings (no quotes or backslashes). Example for
   one isolated store with disposable services and an empty database password:

   ```sh
   export MAGENTO_REDIS_HOST=cache MAGENTO_REDIS_PORT=6379 MAGENTO_REDIS_PASSWORD=''
   export MAGENTO_CACHE_REDIS_DATABASE=0 MAGENTO_PAGE_CACHE_REDIS_DATABASE=1 MAGENTO_SESSION_REDIS_DATABASE=2
   export MAGENTO_RABBITMQ_HOST=broker MAGENTO_RABBITMQ_PORT=5672 MAGENTO_RABBITMQ_VHOST=/
   : "${MAGENTO_RABBITMQ_USER:?Set broker user}" "${MAGENTO_RABBITMQ_PASSWORD:?Set broker password}"
   export MAGENTO_RABBITMQ_USER MAGENTO_RABBITMQ_PASSWORD
   export OPENSEARCH_HOST=search OPENSEARCH_PORT=9200 OPENSEARCH_INDEX_PREFIX=m2t_functional
   export MAGENTO_DOWNLOADABLE_DOMAIN=m2t.test
   umask 077
   envsubst < ".m2t/templates/$store/env.php.template" > "$store/app/etc/env.php"
   ```

   Supply the broker's disposable user and password before rendering.
   Keep the public fixture key in the
   template. Never commit the rendered file.
3. In the chosen application directory run `php bin/magento --version` and
   `php bin/magento setup:db:status`. Expect the pinned patch and all modules
   up to date. Run `php bin/magento indexer:reindex` before using search.
   Verify the restored store through Magento:

   ```sh
   cd "$store"
   php -r '
   require "app/bootstrap.php";
   $om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
   $om->get(\Magento\Framework\App\State::class)->setAreaCode("frontend");
   $p = $om->get(\Magento\Catalog\Api\ProductRepositoryInterface::class)->get("24-MB01");
   $c = $om->get(\Magento\Catalog\Api\CategoryRepositoryInterface::class)->get(2);
   echo $p->getName(), " ", $p->getImage(), " ", $c->getName(), PHP_EOL;
   $db = $om->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();
   $files = $db->fetchCol("SELECT DISTINCT value FROM catalog_product_entity_media_gallery");
   foreach ($files as $file) {
       if (!is_file("pub/media/catalog/product".$file) || !filesize("pub/media/catalog/product".$file)) {
           throw new Exception("Missing media: ".$file);
       }
   }
   echo count($files), " gallery paths", PHP_EOL;'
   ```

   All stores use `en_US`, USD, UTC and `Magento/luma`. Expect `Joust Duffle Bag`,
   `/m/b/mb01-blue-0.jpg` under `pub/media/catalog/product`, `Default Category`
   and 801 distinct gallery paths. Check `COUNT(*)` in `catalog_product_entity`
   (2,046), `catalog_category_entity` (40), `review` (346), `customer_entity`
   (1) and `sales_order` (2). Repeat the sanitization checks below.

## Rebuilding the data

1. In an isolated workspace, start from the upstream Magento revision above,
   install the locked Composer dependencies with the PHP version in the table,
   and run `php bin/magento setup:install`
   against an empty disposable MariaDB database with OpenSearch. Use the public
   test key, `http://m2t.test:8080/`, `search:9200` and the `m2t_functional`
   index prefix. Omit admin credentials. For example, from the pristine
   application root with an empty, disposable database:

   ```sh
   php bin/magento setup:install --db-host=db --db-name=store --db-user=fixture \
     --base-url=http://m2t.test:8080/ --backend-frontname=backend \
     --key=M2TFixtureOnlyNotForProduction01 --language=en_US --currency=USD --timezone=UTC \
     --search-engine=opensearch --opensearch-host=search --opensearch-port=9200 \
     --opensearch-index-prefix=m2t_functional
   ```

2. Set indexers to realtime. Copy `app/` and `pub/` from the pinned Sample Data
   tree into the application. Run `bin/magento setup:upgrade`, `bin/magento
   indexer:set-mode realtime`, `bin/magento indexer:reindex` and `bin/magento
   setup:db:status`. Preserve the module list in `app/etc/config.php` and the
   product files referenced by `catalog_product_entity_media_gallery`.
3. On this disposable store only, clear the demo customer's `password_hash`,
   `rp_token`, `rp_token_created_at` and `confirmation`; clear quote hashes,
   order protection codes and client IP fields. Set review IPs to loopback.
   Empty `importexport_importdata` and `import_history`. Verify that there are
   no admin accounts, sessions, integrations or payment tokens. Run only on
   the newly generated sample database:

   ```sql
   UPDATE customer_entity SET password_hash=NULL, rp_token=NULL, rp_token_created_at=NULL, confirmation=NULL;
   UPDATE quote SET password_hash=NULL, remote_ip=NULL;
   UPDATE sales_order SET protect_code=NULL, remote_ip=NULL, x_forwarded_for=NULL;
   UPDATE rating_option_vote SET remote_ip='127.0.0.1', remote_ip_long=2130706433;
   DELETE FROM importexport_importdata;
   DELETE FROM import_history;
   ```

   Confirm zero rows in `admin_user`, `admin_user_session`, `session`,
   `persistent_session`, `integration`, `oauth_consumer`, `oauth_token` and
   `vault_payment_token`. Check the base URL and review configuration for secrets.
4. Export with `mariadb-dump --single-transaction --skip-comments --skip-dump-date
   --skip-add-locks --skip-triggers --hex-blob --order-by-primary` after checking
   that there are no triggers or views. Restore into a second empty database,
   verify the counts and review the SQL before committing. Generated timestamps
   and identifiers can change. Update the checksum when replacing the dump.

Upstream licenses and notices are preserved in the application tree, including
[OSL 3.0](magento-2.4.9/LICENSE.txt), [AFL 3.0](magento-2.4.9/LICENSE_AFL.txt)
and the [media license](magento-2.4.9/pub/media/LICENSE.txt).
The M2T environment template is distributed under the [MIT license](.m2t/LICENSE).

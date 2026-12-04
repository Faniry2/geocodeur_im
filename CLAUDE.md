# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Infostat "Géocodeur": a Symfony 5.3 (PHP >= 7.2.5) web app where registered users upload a `;`-separated CSV containing an `adresse` column. Addresses are geocoded through an internal BANO (Base Adresse Nationale) API, enriched with IRIS/commune administrative codes in PostgreSQL/PostGIS, optionally aggregated (IRIS / commune / carreau), and returned as CSV/ZIP files. UI text, comments and identifiers are in French.

## Commands

```bash
composer install                       # vendor/ is not committed
php bin/console cache:clear
php bin/console debug:router           # list routes (annotation routing in src/Controller)
php bin/console geoc_batch             # process pending large-file batches (meant to run from cron)
php bin/phpunit                        # tests (tests/ currently contains only bootstrap.php)
php bin/phpunit --filter SomeTest      # single test
```

There is no linter or asset build step: JS/CSS are plain files in `public/`.

## Configuration

`.env` / `.env.local` are git-ignored and are not in the repo: create one locally. Required variables:
- DB: `database_host`, `database_port`, `database_name`, `database_user`, `database_password` (Doctrine, `pdo_pgsql`, server_version 11)
- `ADR_BANO` (BANO search API, `/search?q=...&limit=1`), `ADR_BANO_CSV` (BANO bulk CSV API, `/?csv&uuid=...`), `ADR_AGREG`
- `DIR_FILE_START` (where uploaded CSVs are read from), `DIR_FILE` (where result CSV/ZIP files are written)
- `MAILER_DSN`, `ADR_MAIL`, `APP_SECRET`

## Architecture

Almost all of the work happens in raw SQL against PostgreSQL, not through Doctrine entities.

**Per-upload temporary tables keyed by a "suffixe".** Each upload gets a suffix `_YYYYmmddHHiissuuuuuu` (from `microtime`). `FileAgregRepository` creates dynamic tables in schema `w`: `w.config_base{suffixe}`, `w.tmp_geoc_base{suffixe}` (one `<colonne>_` varchar column per CSV header, plus geocoding result columns and `gid`/`geoc` flag), and, when aggregation is requested, `w.agreg_iris|agreg_com|agreg_car{suffixe}`. The CSV is loaded with a server-side `COPY`, so the PostgreSQL server must be able to read the file path. Table and column names are built by string concatenation.

**Reference data and stored procedures live in the DB, not in this repo.** The plpgsql functions `public.bdf_poi_recherche_dcomiris_geocodeur`, `public.bdf_poi_geocodeur_champs_admin` and `public.bdf_poi_geocodeur_agregation` read `geo.iris_geo`, `geo.commune_geo`, `geo.departement_geo`, `geo.region_geo`, `geo.carroyage_200m_geo_geocodeur` (200 m grid, `idinspire`) and `corresp.dico_commune_lastref`. `public.bdf_perl_supprimer_ligne_vide` is PL/Perl and works on a file path on the DB server. When a point falls outside its BAN commune's IRIS, `dcomiris` becomes `depcom` + `XXXX`/`0000` and the coordinates are moved to the commune centroid. See RESUME.md for the full DB inventory and TODO.md for the refactor plan. Doctrine `schema_filter` restricts managed tables to `geocodeur_batch`, so do not use `doctrine:schema:update` or migrations to manage the `w.*` tables.

**Three processing flows** (`GeocodeurController` → `FileService`):
1. `ajax-file-send` → `generateFile`: synchronous. Geocodes each row by calling BANO address by address (`Bano::sendRequestBanoInterne`).
2. `ajax-file-send-map` → `generateFileForMap`: synchronous. Sends the whole file to the BANO CSV endpoint (`Bano::sendBanoCsv`), and returns data for the Leaflet map (`public/js/map.js`).
3. `ajax-file-send-bigfile` → `generateFileForBig`: asynchronous. Only loads the CSV and inserts a row into `public.geocodeur_batch` (entity `GeocodeurBatch`: `randomid` = suffixe, `mail`, `choice` = aggregation flag, `debut`/`geoc`/`fin`/`envoimail` state flags). The `geoc_batch` command (`GeocodeurBatchService::getBatchToGeocode`) then geocodes in chunks of 5000 rows (`geoc` flag per row), runs the IRIS/admin procedures and aggregations, zips the results (`ZipService`), emails a download link (`MailerController::sendEmailFin`), and drops the temp tables.

The post-geocoding pipeline is the same in all flows: `procDecomIris` → (if aggregation) `procAgreg` + `AgregationIRIS/COM/CAR` → `copyResult` (server-side `COPY ... TO` a CSV).

`BanoService` writes BANO results back into `w.tmp_geoc_base{suffixe}`. `UtilAgreg` holds the CSV and suffix helpers (separator detection, header diffing against BANO keys, `searchUnderscoreSuffixe`).

**Auth**: the entity-based `User` (login by email) uses the custom `UserAuthenticator`, with registration, email verification (symfonycasts/verify-email) and password reset bundles. Large-file uploads require the submitted email to belong to an existing user.

## Gotchas

- Several paths are hard-coded for the Windows production server: `copyResult` writes to `E:\home\geocodeur_files\export\`, and the upload directory is built with `\\`. `generateFileForMap` takes the uploaded filename from a fixed index of the exploded path (`$aExpDirFile[6]`). Check these when running on another OS or directory layout.
- `Bano::buildMultiPartRequest` points to a hard-coded LAN IP.
- `MailerController` is injected as a service into `GeocodeurBatchService` and `GeocodeurController`.
- `geoc_simple_batch` (`GeocodeurBatchService::geocodeSimple`) is a debug command with a hard-coded suffix.

# v3.9.1 deployment report

Base commit `0b72c6b67f8910d9f64dacd7538ead236483ad84` on `origin/main`.

## Scope and outstanding findings

The prior entries for DATA-01, OPS-01, AUD-01, UI-03 and UI-04 could not be located by identifier. All five await the original report and remain open. The following verified changes can be deployed independently on an existing v3.9.0 installation.

- Indonesian pagination uses Laravel's standard previous and next keys. The Indonesian JSON catalog supplies the result count, navigation label and numbered page labels. New installs default to Indonesian. An integration test renders two pages of filtered exam data through the admin controller and checks the resulting labels and URL.
- DivisionMandateTest checks the three current-period mandate lists, their headings and every duty in sequence, and verifies the archived panel excludes those mandate sections. The view renders bullets and ships both periods together.
- The baseline reported 25 failed, 5 skipped and 115 passed. Twenty-four failures involved inaccessible temporary test disks. A fresh test disk, GD, EXIF and a 256 MiB CLI memory limit let the entire suite run. These settings were made in the test environment.
- The full verification used APP_LOCALE=id. All six pre-existing ExamScheduleTest cases and the added pagination case passed, as did all three DivisionMandateTest cases.

## FileZilla delta from v3.9.0

Upload these files using their project-relative layout under htdocs.

| File | Change |
| --- | --- |
| config/app.php | Default application locale |
| lang/id/pagination.php | Indonesian pagination group |
| lang/id.json | Added translations for paginator text and accessibility labels |

Set APP_LOCALE=id in the hosting .env if it explicitly selects English. Preserve its credentials and APP_KEY. If configuration is cached, clear the configuration cache so Laravel reads the new value. The repository-only files are .env.example, tests/Feature/DivisionMandateTest.php, tests/Feature/ExamScheduleTest.php and this report.

**InfinityFree phpMyAdmin requires no SQL update for this delta.** The v3.9.0 database is the deployment baseline. Vite reproduced the tracked asset files and manifest. No frontend upload is required. When deploying changed assets in a subsequent build, upload the hashed CSS, JavaScript and fonts before public/build/manifest.json.

## Full npm run build output

```text
> build
> vite build

vite v7.3.8 building client environment for production...
transforming...
✓ 791 modules transformed.
rendering chunks...
computing gzip size...
public/build/manifest.json                                                0.63 kB │ gzip:   0.25 kB
public/build/assets/plus-jakarta-sans-latin-wght-normal-eXO_dkmS.woff2   27.35 kB
public/build/assets/app-B1W8yCIa.css                                    105.00 kB │ gzip:  16.80 kB
public/build/assets/app-CHn8cdKc.js                                     321.95 kB │ gzip: 104.37 kB
✓ built in 1.93s
```

## Full php artisan test output

```text
PASS  Tests\Unit\ExampleTest
  ✓ that true is true

   PASS  Tests\Feature\AcademicScheduleWorkspaceTest
  ✓ open uses the full class key and keeps existing class metadata       0.19s
  ✓ batch retains invalid rows and saves corrected rows in day and time… 0.03s
  ✓ existing rows can be edited and deleted only in their workspace      0.03s
  ✓ import skips conflicting rows reports invalid rows and is safe to r… 0.04s
  ✓ import handles uploaded json and rejects malformed documents         0.02s
  ✓ public search and schedule use the same published period             0.05s

   PASS  Tests\Feature\AdminActivityLogTest
  ✓ authenticated changes are attributed and filterable                  0.02s
  ✓ history lists predefined and recorded features and formats diff dat… 0.01s
  ✓ table updates ignore trimmed matches and keep actual changes         0.01s
  ✓ audit entry rejects updates                                          0.01s
  ✓ audit entry rejects deletes                                          0.01s

   PASS  Tests\Feature\AspirasiCsrfTest
  ✓ browser posts aspirasi with its session cookie and form token        0.04s

   PASS  Tests\Feature\DivisionMandateTest
  ✓ current divisions list their mandates and archives have none         0.05s
  ✓ editor validates authorizes and records one field diff               0.02s
  ✓ current and legacy snapshots restore division metadata               0.04s

   PASS  Tests\Feature\ExamScheduleTest
  ✓ text and file import replace atomically and log activity             0.03s
  ✓ exam pagination renders indonesian labels and preserves the filter   0.04s
  ✓ replacing evening schedule preserves regular courses and both class… 0.04s
  ✓ manual store update and destroy are validated and logged             0.02s
  ✓ import resolves course semesters for the dropdown                    0.02s
  ✓ displayed template can be imported without editing                   0.02s
  ✓ public schedule and server rendered share preview                    0.02s

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response                        0.02s

   PASS  Tests\Feature\NavigationPolishTest
  ✓ sidebar keeps shared groups and simplifies academic destinations     0.02s
  ✓ public navigation preserves configured top level and dropdown links  0.02s

   PASS  Tests\Feature\PhaseEightTest
  ✓ mobile navigation links fill their rows                              0.02s
  ✓ scroll button is present once on public and admin pages              0.08s
  ✓ admin rich content saves and renders safely on all three modules     0.08s
  ✓ sanitizer rejects encoded unsafe link schemes                        0.01s
  ✓ rich editor renders on all admin content forms                       0.04s
  ✓ blog sort and shared filter contract preserve html json parity       0.05s

   PASS  Tests\Feature\PhaseFiveBatchATest
  ✓ settings resolve database then legacy then safe default and keep fa… 0.01s
  ✓ settings off validation and version conflict                         0.03s
  ✓ structured navigation slides footer links and settings layout        0.03s

   PASS  Tests\Feature\PhaseFiveBatchBTest
  ✓ legacy import counts and is idempotent                               0.02s
  ✓ crud validation conflict warning and mobile safe admin               0.04s
  ✓ scoped fallback and public data bindings                             0.06s
  ✓ empty timeline and group links do not render on academic page        0.02s
  ✓ academic admin only shows active period and workspace tabs           0.03s
  ✓ admin edit button and edit query open a populated modal              0.02s

   PASS  Tests\Feature\PhaseFiveBatchCTest
  ✓ blog json html parity and database to legacy boundary                0.04s
  ✓ events support query category sort and page filters                  0.04s
  ✓ module json html parity preserves schedule params and missing file…  0.04s

   PASS  Tests\Feature\PhaseFourTest
  ✓ admin navigation has separate desktop and accessible drawer          0.02s
  ✓ anonymous form discards identity and preserves the choice            0.01s
  ✓ coming soon pages link to existing destinations                      0.06s

   PASS  Tests\Feature\PhaseOneTest
  ✓ aspirasi requires identifiers only for named submissions             0.02s
  ✓ failed aspirasi insert logs safe context and shows failure           0.05s
  ✓ public aspirasi is rate limited                                      0.02s
  ✓ admin routes require explicit permissions                            0.02s
  ✓ new public aspirasi is first in the authenticated inbox              0.04s
  ✓ only admins can review and delete aspirasi                           0.03s
  ✓ imported event shows drive link and its persisted gallery            0.01s
  ✓ reimport keeps changes and does not restore deleted events           0.01s
  ✓ curation publishes once and retains the public slug and photos       0.25s
  ✓ event updates keep legacy slugs and validate covers                  0.03s
  ✓ module replacement keeps old file on invalid upload and checks seme… 0.02s
  ✓ module keeps previous download when metadata update is cancelled     0.12s
  ✓ non admin cannot sign in and login attempts are rate limited         1.02s

   PASS  Tests\Feature\PhaseSevenTest
  ✓ tracking hash exclusions and locations                               0.05s
  ✓ dashboard ranges and bucket counts                                   0.06s
  ✓ dynamic seo and sitemap                                              0.03s
  ✓ exports are authorized and contain related data                      0.03s
  ✓ information text limits apply to create and update                   0.02s
  ✓ academic optional fields and sort order are normalized               0.02s
  ✓ repeated period activation keeps exactly one active period           0.02s
  ✓ period edit validation retains update mode and native modal          0.02s
  ✓ banner requires upload unless reset and preserves old photo on stor… 0.02s
  ✓ academic publication uses the same current term as dashboard         0.02s
  ✓ admin created cms records are visible without import markers         0.02s
  ✓ article media urls match across public surfaces                      0.19s
  ✓ full backup streams multiple ordered chunks                          0.03s
  ✓ settings overlay preserves saved scalars and explicit lists          0.02s
  ✓ rolling year includes exactly 365 dates including leap year          0.02s
  ✓ location headers require trusted proxy and public client ip          0.05s
  ✓ admin articles paginate at 25 records                                0.03s

   PASS  Tests\Feature\PhaseSixBatchATest
  ✓ creation cloning and activation preserve archive                     0.04s
  ✓ archive recovery is repeatable and uses matching divisions           0.03s
  ✓ banner upload clone and reset are period scoped                      0.02s

   PASS  Tests\Feature\PhaseSixBatchBTest
  ✓ imports are idempotent and preserve edits and deletions              0.02s
  ✓ fallback then database content and public routes                     0.05s
  ✓ imported blog and events have database only pagination and categori… 0.05s
  ✓ admin modals course validation and persistence                       0.06s
  ✓ public users cannot mutate content                                   0.01s

   PASS  Tests\Feature\PhaseThreeTest
  ✓ unchecked information stays private until published                  0.04s
  ✓ module download requires a real file                                 0.03s
  ✓ pending photos require admin access and are published only after ap… 0.04s
  ✓ rejection removes private files                                      0.03s
  ✓ empty markup fails public admin and curation validation              0.01s
  ✓ information replacement preserves the old file on database failure   0.11s
  ✓ member period scope survives deleting the last member                0.04s
  ✓ blog paginates across database and archive without exposing bodies   0.04s

   PASS  Tests\Feature\Release320Test
  ✓ media upload requires admin and stores an eight mb image             0.03s
  ✓ article and event create update accept eight mb and reject larger p… 0.05s
  ✓ public submission keeps photos private and validates all three size… 0.02s
  ✓ figure sanitizer normalizes whitespace and drops base64 scripts and… 0.01s
  ✓ snapshot round trip is idempotent and preserves metadata without fo… 0.01s
  ✓ snapshot missing file is safe and invalid records do not partially…  0.01s
  ✓ editor guards toasts and sizes render on public and admin forms      0.03s

METRIK jpeg: 2400x1200 974635 byte -> 1600x800 144453 byte

METRIK png: 2400x1200 11539676 byte -> 1600x800 7071 byte

METRIK webp: 2400x1200 9892 byte -> 1600x800 8606 byte

CONTOH DRY-RUN (disk uji):
content-media/old-orphan.png
Kandidat tanpa penghapusan: 1 berkas, 1.00 KB (0.00 MB).

   PASS  Tests\Feature\Release330Test
  ✓ optimization resizes compresses and preserves original format and a… 0.83s
  ✓ small images are not upscaled and configured width is used           0.01s
  ✓ jpeg exif rotations are applied before resizing                      0.01s
  ✓ invalid images and missing gd fall back to the original              0.01s
  ✓ prepared request replaces cached uploads and cleans temporary files  0.12s
  ✓ upload routes use optimization for inline article event and private… 0.80s
  ✓ prune dry run and execution keep every reference and recent files    0.02s
  ✓ escaped inline html references survive pruning in every content mod… 0.03s
  ✓ optimizer rejects extreme dimensions before decoding and skips gif…  0.01s
  ✓ prune validates age and honors configured default                    0.01s
  ✓ content snapshot round trip merges modules and restores event slug   0.03s
  ✓ content snapshot seeder aborts before writing on invalid input       0.02s
  ✓ editorial visibility across public surfaces                          0.18s
  ✓ admin validates and saves publication transitions                    0.07s
  ✓ legacy content snapshot round trips publication and defaults missin… 0.02s

   PASS  Tests\Feature\Release340Test
  ✓ missing page renders the branded 404                                 0.02s
  ✓ expired form renders the branded 419                                 0.01s
  ✓ production exception renders the branded 500 without a database or…  0.01s
  ✓ draft and scheduled details and quick links require admin preview    0.18s
  ✓ empty filtered catalogs offer a one click reset                      0.04s
  ✓ admin can schedule information from wib and keep it inactive         0.02s
  ✓ inactive period can be deleted but active period is protected        0.02s
  ✓ admin guide is available only to admins                              0.01s
  ✓ dashboard reports handover status and only counts unpublished workf… 0.03s
  ✓ member archive mutations require explicit unlock for both source an… 0.04s
  ✓ populated period archive protects metadata banners and cascading de… 0.04s
  ✓ public module download uses the disk and returns 404 if missing      0.03s
  ✓ anonymous aspirasi failures flash no identifiers                     0.01s
  ✓ sitemap includes only effectively published information              0.01s
  ✓ site settings fall back when a database lookup fails                 0.01s
  ✓ analytics retention keeps the boundary date                          0.01s

   PASS  Tests\Feature\Release350Test
  ✓ import accepts single class without explicit semester                0.02s
  ✓ import accepts combined time ranges and reports invalid ranges       0.01s
  ✓ single class uses existing semester and requires it if the code is…  0.01s

   PASS  Tests\Feature\Release360Test
  ✓ rollover preserves schedules promotes cohorts and starts each term…  0.05s
  ✓ workspace saves missing sks with a reminder and keeps zero           0.02s
  ✓ json overwrite updates the existing row and skip keeps it            0.03s
  ✓ public dropdowns follow the active period even with no schedules     0.03s

   PASS  Tests\Feature\Release361Test
  ✓ rollover requires acknowledgment and the exact phrase                0.03s
  ✓ archive tab lists saved schedules and filters by semester and class  0.05s
  ✓ restore swaps two periods and restores the original cohort map and…  0.06s
  ✓ restore can recover an archive when no period is active              0.03s

   PASS  Tests\Feature\Release370Test
  ✓ legacy writes cannot change archived data and gets preserve archive… 0.32s
  ✓ public storage fallback restricts paths and sets explicit headers    0.01s
  ✓ snapshot exports public records and restores media and remapped arc… 0.07s
  ✓ homepage links directly to the class schedule                        0.03s

  Tests:    146 passed (2375 assertions)
  Duration: 8.09s
```

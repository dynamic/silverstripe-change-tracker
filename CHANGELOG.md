# Changelog

All notable changes to this module are listed here. The module follows [Semantic Versioning](https://semver.org/).

Line `1` supports Silverstripe CMS 5, line `2` Silverstripe CMS 6. Class names are the same on both lines.

## 2.0.1 (2026-12-07)

### Fixed

- The fix of `1.0.1` on line `2`: the Record Type column of the Data Changes admin no longer throws a `TypeError` for
  a change record whose class has been renamed or removed since the change was recorded.

## 2.0.0 (2026-11-17)

Line `2` for Silverstripe CMS 6. Class names, table names and configuration are the same as line `1`, so a site moves
by changing the constraint from `^1.0` to `^2.0`. The characterization goldens are byte-identical on both lines.

### Security

- Sites should require at least `silverstripe/framework` `6.2.2`, `silverstripe/cms` `6.2.1` and `silverstripe/versioned`
  `3.2.1`. These are the releases that fix CVE-2026-54720, CVE-2026-54717 and CVE-2026-55779. The module's own
  constraints stay `^6`, so the floors belong in the site's `composer.json`.

### Requirements

- `silverstripe/framework` `^6`, `silverstripe/cms` `^6`, `silverstripe/versioned` `^3`, `silverstripe/admin` `^3`.
- PHP `^8.3`.
- Development: `silverstripe/recipe-testing` `^4` (PHPUnit 11), `dnadesign/silverstripe-elemental` `^6` and
  `symbiote/silverstripe-queuedjobs` `^6`.

### Changed

- The extensions (`ChangeRecordable`, `SiteTreeChangeRecordable`, `DataChangeRecordExtension`,
  `LastModifiedExtension` and `AuditListingExtension`) extend `SilverStripe\Core\Extension`. Silverstripe 6 has no
  `DataExtension`, and its extensions have no parent hooks, so none of them calls `parent::`. They read the record
  through `getOwner()`.
- `TrackedManyManyList::add(mixed $item, array $extraFields = []): void`, with `#[\Override]`. Silverstripe 6 declares
  `add()` without a return value. `remove()` keeps the signature of the parent.
- `SiteTreeChangeRecordable` adds the Published States grid with `addFieldsToTab()`, given an array of fields as
  Silverstripe 6 requires.
- Change records read form field values with `getValue()`. Silverstripe 6 removed `FormField::Value()`.
- Change records are written with `skipValidation`, after their values are cut to the size of their columns.
  Silverstripe 6 rejects a value that is too long instead of cutting it. The stored values are the same.
- `AffectedPagesService` reads a has_one relation as a list of one page. Silverstripe 6 models are not iterable, and
  Silverstripe 5 iterated them as themselves. The pages found and the rows written are the same.
- `CleanupDataChangeHistoryTask` is a Silverstripe 6 build task. Its command name is
  `Dynamic-ChangeTracker-Job-CleanupDataChangeHistoryTask` (run with `sake tasks:` and that name). Its options
  (`older`, `run` and `force`) are declared with `getOptions()`, and the task runs in `execute()`.
- `phpunit.xml.dist` uses the PHPUnit 11 schema (`source` instead of `coverage`) and keeps `failOnWarning`.

### Intentional behaviour changes (line 2)

- The `run` and `force` options of the history cleanup task are read as booleans, as Silverstripe 6 reads boolean
  options. `run=false` and `run=no` no longer run the task. Silverstripe 5 treated any non-empty value as set.

### Unchanged

- The tables, the class names, the Injector configuration, and the build migration in `_config/legacy.yml`, which
  carries the `DbBuild` key that Silverstripe 6 reads.

## 1.0.1 (2026-12-07)

### Fixed

- The Record Type column of the Data Changes admin no longer throws a `TypeError` for a change record whose class has
  been renamed or removed since the change was recorded. `getRecordClassSingularName()` returns the stored class
  name for such a record and does not resolve the polymorphic relation.

## 1.0.0 (2026-11-17)

First release of `dynamic/silverstripe-change-tracker`. It continues
[symbiote/silverstripe-datachange-tracker](https://github.com/symbiote/silverstripe-datachange-tracker) 5.1.0 together
with the Dynamic fork of it (`dynamic/silverstripe-datachange-tracker`, branch `custom-changeDetection-5`, commit
`7aa2fd7`), and takes over the change tracking code that the sites using the fork carried themselves.

### Added

- `DataChangeRecordExtension`, applied to `DataChangeRecord` by the module: the Page URL, Change Type and Record Type
  columns of the Data Changes admin, the AffectedPages join rows, and the update of the live `LastEdited` value of
  affected pages when a record that is not a page is published. It replaces the `DataChangeRecordDataExtension` each
  site copied.
- `AffectedPagesService`, the affected pages lookup of that extension, unchanged. `element_class` is set to the
  elemental `BaseElement` when elemental is installed.
- `LiveLastEditedPropagator`, the live `LastEdited` update used by the extension and by the tracked many_many list.
- `LastModifiedExtension` with `EffectiveLastEdited()` and `withLastModifiedMetaTags()`, the last-modified meta tags
  of the sites' `Page` class. It adds methods only and no hook.
- `AuditListingExtension` with the `listpages` and `listdocs` review listings of the sites' `PageController`,
  restricted to ADMIN in the extension's own `allowed_actions`, with a `document_extensions` setting.
- `SiteTreeChangeRecordable.published_state_permission`, the permission code for the Published States tab.
- `_config/legacy.yml` and `DataChangeRecord::requireDefaultRecords()`, which carry data of the old package over on
  build: ClassName of change records, the admin permission code in groups and roles, and pending pruning jobs.
- `conflict` with `symbiote/silverstripe-datachange-tracker`, `sheadawson/silverstripe-datachange-tracker` and
  `silverstripe-australia/datachange-tracker`, which define the same tables.

### Changed

- Package `dynamic/silverstripe-change-tracker`, namespace `Dynamic\ChangeTracker`. `TrackedManyManyList` moved to
  `Dynamic\ChangeTracker\ORM`. The table names `DataChangeRecord` and `DataChangeRecord_AffectedPages` are unchanged.
- The module replaces `ManyManyList` with `TrackedManyManyList` through the Injector, as every site did in its own
  configuration. Join tables are still only tracked when listed in its `trackedRelationships` property.
- `DataChangeRecord.field_blacklist` contains `SearchContent` by default, as every site configured.
- The Data Changes admin requires the fixed code `CMS_ACCESS_DataChangeAdmin`.

### Removed

- `DataChangeConvertJsonTask`, which converted records stored by the Silverstripe 3 versions from PHP serialisation
  to JSON. It imported a class that does not exist and failed whenever it was run.
- `SignificantChangeRecordable`, which no site using this module applied. A site that applies it should keep a copy.

### Fixed

- `AffectedPagesService` reads a has_one relation as a list of one object instead of iterating the object through
  `ViewableData::getIterator()`, which Silverstripe 5.2 deprecated. The pages found are unchanged.

### Intentional behaviour changes vs fork 7aa2fd7

Each change below is pinned by a test; `tests/Characterization/CHANGES.md` names the assertions that changed.

- **Data Changes admin permission code.** The code is `CMS_ACCESS_DataChangeAdmin` instead of
  `CMS_ACCESS_Symbiote\DataChange\Admin\DataChangeAdmin`. Existing grants in groups and roles are migrated on build.
- **Admin record links.** Links to a single change record contain `Dynamic-ChangeTracker-Model-DataChangeRecord`
  instead of `Symbiote-DataChange-Model-DataChangeRecord`. `admin/datachanges` itself is unchanged.
- **Published States tab.** The tab checks `published_state_permission` (`CMS_ACCESS_LeftAndMain`) instead of the
  literal code `CMS_ACCESS_DataChangeAdmin`. The people who see it stay the same: administrators and holders of
  `CMS_ACCESS_LeftAndMain`. A group given the literal code by hand would no longer see the tab.
- **Affected pages lookup runs once per write.** The live `LastEdited` update and the join rows share one lookup per
  record write. The pages found and the rows written are unchanged.
- **Live `LastEdited` update.** The value is passed as a query parameter instead of being formatted into the SQL.
  The same rows get the same values.
- **Long values are cut before writing.** ChangeType, ObjectTitle, CurrentURL, Referer, Agent and RemoteIP are cut to
  their column size by characters in `track()`, and a non-string ObjectTitle is stored as a string. The stored values
  are the ones the database kept before; the record object now holds them too. Silverstripe 6 rejects over-long
  values instead of cutting them, so this is needed for line `2`.
- **Ids in many_many `add()`.** A numeric string id (as submitted by a CheckboxSetField or TagField) is treated as an
  id: no "Attempt to read property ID" warning, and an item that is already linked is not recorded again. An id passed
  with extra fields for an item that is already linked is now compared with the stored extra data, as a record object
  was, so unchanged extra data no longer adds a row. This affects sites that track relations with extra fields.
- **No extra query for untracked joins.** Since the tracked list replaces every many_many list, `add()` now checks
  that the join table is tracked before it looks the item up. Untracked relations run the same queries as the stock
  list.
- **No warning when nobody is logged in.** Saving a tracked record with no logged-in user raised two "Attempt to read
  property ID on null" warnings from `track()`. The current user is now read once and used only when it exists. The
  stored values are unchanged: `ChangedByID` is 0 and `CurrentEmail` is null. This comes with the upstream 5.1.0 merge.
- **No warning when no pages are found.** `track()` passes an empty list to `addMany()` when the affected pages lookup
  returns null, instead of null.
- **Referer fallback of the Page URL column.** For a change record without AffectedPages rows and without a CurrentURL,
  the column now falls back to the Referer field, as intended. It read a misspelt `Referrer` property before, which is
  always empty. `track()` always sets CurrentURL, so records it writes are not affected.
- **History cleanup task works.** `CleanupDataChangeHistoryTask` imported a class that does not exist and failed when
  run with a valid date. It now prunes as its messages describe. Its URL is
  `dev/tasks/Dynamic-ChangeTracker-Job-CleanupDataChangeHistoryTask`.
- **Pruning removes orphan join rows.** `PruneChangesBeforeJob` and `CleanupDataChangeHistoryTask` delete the
  AffectedPages rows of the change records they deleted (and any other row whose record no longer exists). Which
  change records are pruned is unchanged: every record with a lower id than the newest record older than the date.

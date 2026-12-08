# Changelog

All notable changes to this project are documented in this file. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), the project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [11.0.1] - 2026-12-08

### Fixed

- The links to the success and error page follow the language of the page. Before, the locale string was passed to the router, which resolved it to the default language. A language that is not enabled on the site of the element, or a target page that is not available in it, is linked in the default language

## [11.0.0] - 2026-12-05

TYPO3 13.4 and 14.3. Breaking release: read [Upgrade from 10.x](README.md#upgrade-from-10x) before updating, then
run the database compare and flush all caches.

### Breaking

- One content object renders every formcycle element: `tt_content.formcycle.20.10` (FLUIDTEMPLATE inside an uncached `COA_INT`; `tt_content.formcycle.10` registers the element for the Content-Security-Policy). The 10.x objects `tt_content.formcycle.10`–`60` (`<n>.1` per integration mode, `60.1` for the list) are gone. AJAX and iFrame elements are uncached now, like the "Default" mode already was
- One data processor `Xima\XmFormcycle\DataProcessing\FormcycleProcessor` (identifier `formcycle`) replaces `AbstractProcessor`, `AjaxProcessor`, `IntegratedProcessor` and `iFrameProcessor` (identifiers `formcycle-ajax`, `formcycle-integrated`, `formcycle-iframe`)
- `Formcycle.html` switches the rendered markup on the new `mode` variable (`list`, `integrated`, `ajax`, `iframe`, `error`; none if the form can't be determined); copies of the template need the same switch
- The site set `xima/xm-formcycle` is the only TypoScript entry point (`Configuration/Sets/Formcycle/setup.typoscript`)
- Content-Security-Policy: only pages with a formcycle element get a relaxed frontend policy, depending on the integration mode (iFrame: `frame-src` only; integrated/AJAX: `'unsafe-inline'` as before)
- `FormcycleService` returns `Xima\XmFormcycle\Dto\Form` objects instead of arrays (`getAvailableForms()`, `loadAvailableFormsFromRemoteServer()`), `getAvailableFormConfigurationByFormId(string)` is replaced by `getForm(int): ?Form`. `FormcycleService` and `FormcycleServiceFactory` get TYPO3's `RequestFactory` (and the factory `SiteFinder`) injected; `createFromPageUid()` takes an `int`
- `FormcycleService::getFormHtml()` throws `FormcycleConnectionException` if the formcycle server fails (it returns an empty string only for unknown forms)
- `IntegrationMode` is an int-backed enum with the database values (`Default` = 0 … `Iframe` = 4); use `->value` instead of `forDatabase()`
- All PHP classes use `declare(strict_types=1)` and native types. Final now: `FormcycleProcessor`, `FormMiddleware`, `FormcycleSelection`, `FormcyclePreviewRenderer`, `ElementSettings`, `FormcycleConfigurationException`, `FormcycleConnectionException`
- `ext_tables.sql` only defines columns TYPO3 can't derive from TCA; run the database compare (column types of the integration mode and the jQuery checkboxes change, no data loss)

### Added

- TYPO3 14.3 support (TYPO3 13.4 stays supported)
- Filter field in the backend form selection (by form title)
- Frontend states: configuration and connection errors, a loading text and a failure message for AJAX forms, an empty-list message in list mode and in the backend form selection

### Changed

- Requests to the formcycle server use TYPO3's HTTP client (proxy and TLS settings of `$GLOBALS['TYPO3_CONF_VARS']['HTTP']` apply) with a 10 second timeout
- Integrated mode shows a connection error if the formcycle server fails; the AJAX (TYPO3) endpoint answers 404 for unknown forms and 502 if the server fails, so the AJAX failure message appears
- The backend form selection shows connection errors after reloading and reads imported forms without a loading step
- Backend preview texts are translated (English, German)
- PHPStan level 8 (was 5), without baseline entries

### Fixed

- The cached form list of one formcycle client no longer shows up for sites with another URL or client ID
- Form groups in the backend selection are sorted by name with "Ungrouped" last

### Removed

- Static TypoScript template "Formcycle" and `Configuration/TypoScript/`
- Upgrade wizard `xmFormcycle_flexformMigration` (9.x FlexForms → 10.x fields): update from 9.x via 10.x
- `Configuration/ContentSecurityPolicies.php`, `FormcycleService::getCspUrl()`, `IntegrationMode::Ajax`, `IntegrationMode::forDataProcessing()`, `IntegrationMode::forDatabase()`

### Security

- Form titles and thumbnails in the backend preview are escaped
- iFrame height messages are only accepted from the form iframes themselves (`event.source`), not from any window that knows the iframe URL
- Only positive integer form ids reach the formcycle server (also in 10.1.1)

## [10.1.1] - 2026-12-04

### Security

- Only positive integer form ids reach the formcycle server: the AJAX endpoint (`type=1464705954`) answers any other `formId` with HTTP 400, the `xfc_form` argument is ignored if invalid, and content elements with an invalid form id show the "form not found" message

## [10.1.0] - 2026-12-04

No breaking changes: TypoScript paths, template variables of the single form mode, PHP classes and TCA fields of
10.0 keep working. New database table, so run the database compare after updating.

### Added

- Form records (`tx_xmformcycle_domain_model_form`) with categories, filled by an import command from the formcycle server. Run the database compare after updating
- List display mode with links to a detail page, configured by the site settings `formcycle.detailPid` and `formcycle.storagePid`. Its TypoScript lives in `tt_content.formcycle.60`; `10`–`50` keep their 10.0 meaning (one object per integration mode)
- Integrated mode shows "The requested form could not be found" if the form can't be loaded
- Forms in the link wizard, a link handler and a route enhancer for form detail links
- Playwright acceptance tests, static code analysis (Rector, PHP-CS-Fixer, PHPStan, EditorConfig, TypoScript, YAML and XLIFF linters), coverage upload and a DDEV demo with an admin and an editor user
- Mock formcycle server for the DDEV demo, functional and acceptance tests (all integration modes, form import)

### Changed

- TYPO3 13.4 is required (`ext_emconf.php` previously allowed 13.0–13.5)
- Better error handling in the backend preview; it no longer relies on an existing cache entry
- `FormcycleService` and `FormcycleServiceFactory` get the `ConnectionPool` injected
- Security contact points to the TYPO3 Security Team
- README describes the 10.x configuration, form import, form links, CSP handling and the headless limitation; the TYPO3 v11/v12 section is replaced by a version table

### Fixed

- Content Security Policy: `script-src` and `style-src-elem` are extended instead of replaced, so sources of other extensions are kept. A nonce (and `'strict-dynamic'` in `script-src`) is still removed, as 'unsafe-inline' has no effect next to it
- JavaScript error (`settingsButton is not defined`) on the reload button of the form selection
- Missing `Form.svg` icon of the form record
- Form import skips sites without formcycle configuration
- Form list respects the configured storage page
- Translation key `error.unkown.message` renamed to `error.unknown.message`

## [10.0.3] - 2026-05-11

### Fixed

- Respect additional parameters ([#65](https://github.com/xima-media/xm_formcycle/pull/65))

## [10.0.2] - 2025-05-23

### Fixed

- Add the formcycle URL to the `style-src` CSP directive ([#51](https://github.com/xima-media/xm_formcycle/pull/51))

## [10.0.1] - 2025-05-15

### Added

- Extend the CSP for the `style-src-elem` directive ([#50](https://github.com/xima-media/xm_formcycle/pull/50))

## [10.0.0] - 2024-12-16

### Added

- TYPO3 v13 support ([#36](https://github.com/xima-media/xm_formcycle/pull/36))

## [9.1.5] - 2025-05-23

### Fixed

- Add the formcycle URL to the `style-src` CSP directive

## [9.1.4] - 2025-05-15

### Fixed

- Extend the CSP for the `style-src-elem` directive ([#49](https://github.com/xima-media/xm_formcycle/pull/49))

## [9.1.3] - 2024-09-17

### Fixed

- Refresh icon in the backend form ([#39](https://github.com/xima-media/xm_formcycle/pull/39))
- Extension key in `ext_emconf.php`

## [9.1.2] - 2024-07-29

### Fixed

- Missing jQuery UI images ([#38](https://github.com/xima-media/xm_formcycle/pull/38))

## [9.1.1] - 2024-07-03

### Fixed

- Extension configuration ([#34](https://github.com/xima-media/xm_formcycle/pull/34))

## [9.1.0] - 2024-06-30

### Added

- TYPO3 v11 support ([#28](https://github.com/xima-media/xm_formcycle/pull/28))

## [9.0.3] - 2024-05-25

### Fixed

- Disable the cache in default and integrated mode ([#32](https://github.com/xima-media/xm_formcycle/pull/32))

## [9.0.2] - 2024-05-01

### Added

- Language parameter in the formcycle URL ([#31](https://github.com/xima-media/xm_formcycle/pull/31))
- Include the jQuery UI CSS ([#30](https://github.com/xima-media/xm_formcycle/pull/30))

## [9.0.1] - 2024-03-11

### Fixed

- Extend the CSP `font-src` directive for the formcycle URL ([#22](https://github.com/xima-media/xm_formcycle/pull/22))

## [9.0.0] - 2024-03-11

### Added

- TYPO3 v12 support ([#16](https://github.com/xima-media/xm_formcycle/pull/16))
- Release workflow with TER upload ([#17](https://github.com/xima-media/xm_formcycle/pull/17))

Older releases are listed on the [GitHub releases page](https://github.com/xima-media/xm_formcycle/releases) and in the [tags](https://github.com/xima-media/xm_formcycle/tags).

[Unreleased]: https://github.com/xima-media/xm_formcycle/compare/11.0.1...HEAD
[11.0.1]: https://github.com/xima-media/xm_formcycle/compare/11.0.0...11.0.1
[11.0.0]: https://github.com/xima-media/xm_formcycle/compare/10.1.1...11.0.0
[10.1.1]: https://github.com/xima-media/xm_formcycle/compare/10.1.0...10.1.1
[10.1.0]: https://github.com/xima-media/xm_formcycle/compare/10.0.3...10.1.0
[10.0.3]: https://github.com/xima-media/xm_formcycle/compare/10.0.2...10.0.3
[10.0.2]: https://github.com/xima-media/xm_formcycle/compare/10.0.1...10.0.2
[10.0.1]: https://github.com/xima-media/xm_formcycle/compare/10.0.0...10.0.1
[10.0.0]: https://github.com/xima-media/xm_formcycle/compare/9.1.3...10.0.0
[9.1.5]: https://github.com/xima-media/xm_formcycle/compare/9.1.4...9.1.5
[9.1.4]: https://github.com/xima-media/xm_formcycle/compare/9.1.3...9.1.4
[9.1.3]: https://github.com/xima-media/xm_formcycle/compare/9.1.2...9.1.3
[9.1.2]: https://github.com/xima-media/xm_formcycle/compare/9.1.1...9.1.2
[9.1.1]: https://github.com/xima-media/xm_formcycle/compare/9.1.0...9.1.1
[9.1.0]: https://github.com/xima-media/xm_formcycle/compare/9.0.3...9.1.0
[9.0.3]: https://github.com/xima-media/xm_formcycle/compare/9.0.2...9.0.3
[9.0.2]: https://github.com/xima-media/xm_formcycle/compare/9.0.1...9.0.2
[9.0.1]: https://github.com/xima-media/xm_formcycle/compare/9.0.0...9.0.1
[9.0.0]: https://github.com/xima-media/xm_formcycle/releases/tag/9.0.0

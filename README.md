<div align="center">

![Extension icon](Resources/Public/Icons/Extension.svg)

# TYPO3 extension `xm_formcycle`

[![Latest version](https://typo3-badges.dev/badge/xm_formcycle/version/shields.svg)](https://extensions.typo3.org/extension/xm_formcycle)
[![Supported TYPO3 versions](https://typo3-badges.dev/badge/xm_formcycle/typo3/shields.svg)](https://extensions.typo3.org/extension/xm_formcycle)
[![Total downloads](https://typo3-badges.dev/badge/xm_formcycle/downloads/shields.svg)](https://packagist.org/packages/xima/xima-typo3-formcycle/stats)
[![TYPO3 extension](https://typo3-badges.dev/badge/xm_formcycle/extension/shields.svg)](https://extensions.typo3.org/extension/xm_formcycle)
[![Tests](https://github.com/xima-media/xm_formcycle/actions/workflows/tests.yml/badge.svg)](https://github.com/xima-media/xm_formcycle/actions/workflows/tests.yml)
[![codecov](https://codecov.io/gh/xima-media/xm_formcycle/graph/badge.svg?token=VUMQ5EUG02)](https://codecov.io/gh/xima-media/xm_formcycle)
[![Composer](https://typo3-badges.dev/badge/xm_formcycle/composer/shields.svg)](https://packagist.org/packages/xima/xima-typo3-formcycle)

</div>

A TYPO3 extension that connects to [formcycle](https://www.formcycle.eu/). Select your created forms and embed
them into your TYPO3 site.

## Requirements

* formcycle version 8 + installed plugin `Formularliste`
* TYPO3 13.4 or 14.3, PHP 8.2–8.4

| Extension | TYPO3       | PHP     | Branch                                                      |
|-----------|-------------|---------|-------------------------------------------------------------|
| 11.x      | 13.4, 14.3  | 8.2–8.4 | [`master`](https://github.com/xima-media/xm_formcycle)      |
| 10.x      | 13.4        | 8.2–8.4 | [`10.x`](https://github.com/xima-media/xm_formcycle/tree/10.x) |
| 9.x       | 11.5, 12.4  | 8.1+    | [`v12`](https://github.com/xima-media/xm_formcycle/tree/v12)  |

## Installation

### Composer

```bash
composer require xima/xima-typo3-formcycle
```

### TER

[![TER version](https://typo3-badges.dev/badge/xm_formcycle/version/shields.svg)](https://extensions.typo3.org/extension/xm_formcycle)

Download the zip file from
[TYPO3 extension repository (TER)](https://extensions.typo3.org/extension/xm_formcycle).

## Configuration

The formcycle connection is configured per site via
[site sets](https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/SiteHandling/SiteSets.html).
Add the Formcycle site set to your site configuration:

![Site set](./Documentation/Images/site_set.png)

Then enter your formcycle URL and client ID in the Site Settings module:

![Site settings](./Documentation/Images/site_settings.png)

| Site setting                       | Description                                                                    |
|------------------------------------|--------------------------------------------------------------------------------|
| `formcycle.url`                    | URL of the formcycle server                                                    |
| `formcycle.clientId`               | formcycle client ID                                                            |
| `formcycle.defaultIntegrationMode` | Integration mode of content elements set to "Default"                          |
| `formcycle.storagePid`             | Folder with the imported form records (0: load the forms from the server)      |
| `formcycle.detailPid`              | Page that shows a form selected in a form list                                 |

The site set contains the TypoScript of the content element; there is no static TypoScript template.

## Content element

Add the content element "formcycle" and pick a form in the *Formcycle* tab.

**Integration modes**

* Integrated: TYPO3 fetches the form HTML and renders it into the page
* AJAX (TYPO3): the browser loads the form through TYPO3 after the page has loaded
* AJAX (formcycle): the browser loads the form directly from the formcycle server
* iFrame: the form is shown in an iframe

**Display modes**

* Single form: shows the selected form
* Form list: lists all imported forms (see below) with their categories. A link opens the form either on the
  `formcycle.detailPid` page (which needs a formcycle element in list mode as well) or directly on the formcycle
  server.

## Form import

By default the extension fetches the list of available forms from the formcycle server (cached). Alternatively,
import the forms into TYPO3 records. This avoids remote calls in the backend and is required for the form list,
categories and form links.

1. Create a folder for the form records and set its page id as `formcycle.storagePid`. As soon as it is set,
    the backend reads forms from this folder instead of the remote server.
2. Import the forms of all sites with the site set. When updating from 10.0, run the database compare first, as
    the form table is new in 10.1.

    ```bash
    vendor/bin/typo3 formcycle:import-forms
    ```

    The command creates new form records, updates changed ones and removes forms that no longer exist on the
    formcycle server. Schedule it (cron or scheduler) to keep the records in sync.
3. Assign system categories to the form records in the List module; the form list shows them.

### Form links

Editors can link to imported forms in the link wizard ("Formcycle Form" tab). The link points to
`formcycle.detailPid` with the form id. For readable URLs, import the route enhancer into your site configuration:

```yaml
imports:
    - { resource: 'EXT:xm_formcycle/Configuration/Sets/Formcycle/route-enhancers.yaml' }
```

To limit the page tree of the link wizard to the storage folder, use page TSconfig:

```
// all configuration options are optional
TCEMAIN.linkHandler.formcycleForm {
    configuration {
        storagePid = 42
        pageTreeMountPoints = 42
        hidePageTree = 1
    }
}
```

## Content Security Policy

The extension changes the frontend policy only on pages that render a formcycle element, depending on its
integration mode:

| Integration mode         | Policy changes                                                                                     |
|--------------------------|----------------------------------------------------------------------------------------------------|
| iFrame                   | formcycle URL in `frame-src`                                                                       |
| Integrated, AJAX (both)  | formcycle URL in `connect-src`, `style-src`, `style-src-elem`, `font-src`; `'unsafe-inline'` in `script-src` and `style-src-elem` |

Integrated and AJAX forms are formcycle HTML with inline scripts and styles without a nonce, so they need
`'unsafe-inline'`. Browsers ignore `'unsafe-inline'` next to a nonce or `'strict-dynamic'`, so these are removed from
the two directives on such pages. Sources of other extensions are kept; hash sources added by other extensions also
disable `'unsafe-inline'`. Use the iFrame mode to keep a strict, nonce-based policy.

## Headless

Headless setups can use the form selection and form links, but not the form output: formcycle forms only work
with formcycle's own HTML and JavaScript (mostly jQuery and jQuery UI). The frontend client would have to load and
execute them itself, like the AJAX (formcycle) mode does.

## Developer

To modify the [Fluid template](Resources/Private/Templates/Formcycle.html), add template paths via TypoScript
constants and copy `Formcycle.html` to your templates directory:

```typo3_typoscript
plugin.tx_xmformcycle {
    view {
        templateRootPath = EXT:your_ext/Resources/Private/Templates
        partialRootPath = EXT:your_ext/Resources/Private/Partials
        layoutRootPath = EXT:your_ext/Resources/Private/Layouts
    }
}
```

`tt_content.formcycle.20.10` (FLUIDTEMPLATE, uncached) renders every formcycle element; `tt_content.formcycle.10`
registers the element for the Content-Security-Policy. The data processor `formcycle` assigns `mode`
(`list`, `integrated`, `ajax`, `iframe` or `error`) and the data for it; the template switches on `mode`.

See [CONTRIBUTING.md](CONTRIBUTING.md) for the local DDEV setup and tests.

## Upgrade from 10.x

Version 11 adds TYPO3 14.3 and cleans up the frontend rendering. Check the following if you customized the
extension:

* **TypoScript:** one object renders all formcycle elements. Move overrides of `tt_content.formcycle.<10–60>.1.*`
  (e.g. `tt_content.formcycle.20.1.templateRootPaths.10`) to `tt_content.formcycle.20.10.*`, or better use the
  `plugin.tx_xmformcycle.view` constants.
* **Data processors:** `AjaxProcessor`, `IntegratedProcessor`, `iFrameProcessor` and `AbstractProcessor` are
  replaced by `Xima\XmFormcycle\DataProcessing\FormcycleProcessor` (identifier `formcycle`).
* **Site set:** the static TypoScript template "Formcycle" and `EXT:xm_formcycle/Configuration/TypoScript/` are
  removed. Add the site set `xima/xm-formcycle` to your site (and remove the static template from your
  `sys_template` record) or import `EXT:xm_formcycle/Configuration/Sets/Formcycle/setup.typoscript`.
* **Database:** run the database compare. Columns that TYPO3 derives from TCA change their type (no data loss).
* **Upgrade wizard:** the 9.x FlexForm migration wizard is removed; update from 9.x via 10.x.
* **PHP API:** `FormcycleService` returns `Xima\XmFormcycle\Dto\Form` objects (`$form->title` instead of
  `$form['title']`); `getAvailableFormConfigurationByFormId($id)` becomes `getForm((int)$id)`.
* **Final classes:** the extension's PHP classes are final; use TypoScript, templates, events or own data
  processors instead of extending them.
* **Template copies:** `Formcycle.html` renders by the `mode` variable (`list`, `integrated`, `ajax`, `iframe`,
  `error`). Copy the new template and re-apply your changes.
* **Content-Security-Policy:** the policy is only relaxed on pages with a formcycle element, iFrame elements no
  longer add `'unsafe-inline'` (see [Content Security Policy](#content-security-policy)).

Then run the database compare and flush all caches.

## Upgrade from 9.x

Version 11 no longer contains the 9.x upgrade wizard. Update to the latest 10.x release first and follow its
[migration guide](https://github.com/xima-media/xm_formcycle/tree/10.x#migration-from-version-9-to-10), then
update to 11.

## License

This project is licensed under [GNU General Public License 2.0 (or later)](LICENSE.md).

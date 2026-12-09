# Changelog

## 2.0.46/1.7.46/1.6.46/1.5.46 12.2026
- `cms/render-element`: optional `salesChannelId` and `languageId` render the element in the sales channel and language of the page; the response reports the ones used; an unusable channel or language answers 400

## 2.0.45/1.7.45/1.6.45/1.5.45 11.2026
- `translation-tables/{table}`: reports `writeProtectedRows` and `writeProtectedScopes` for fields carrying the DAL `WriteProtected` flag; the column route adds `rowDetails.writeProtected`

## 2.0.44/1.7.44/1.6.44/1.5.44 10.2026
- `media/upload`: also accepts PDF documents

## 2.0.43/1.7.43/1.6.43/1.5.43 10.2026
- Language flags: streamlined loading of flag images

## 2.0.42/1.7.42/1.6.42/1.5.42 09.2026
- Custom fields usage: Twig scan resolves keys read through a config-bound index (e.g. `{% set f = config('Theme.config.subTitle') %}{{ product.customFields[f] }}`); `accessPatterns` marks these `dynamic`

## 2.0.41/1.7.41/1.6.41/1.5.41 08.2026
- Language redirect: supports more templates and configurations

## 2.0.40/1.7.40/1.6.40/1.5.40 08.2026
- `database/translation-tables`: skips tables of deactivated or uninstalled plugins

## 2.0.39/1.7.39/1.6.39/1.5.39 07.2026
- New `media/upload` route to support image translations

## 2.0.38/1.7.38/1.6.38/1.5.38 07.2026
- Custom fields usage: `accessPatterns` now includes `payload` for line-item payload access
- Custom fields usage: `twigFiles` no longer lists the same template twice via overlapping Twig roots

## 2.0.37/1.7.37/1.6.37/1.5.37 07.2026
- `translations/search` + `translations/list`: media entity now excludes private media (except the product_download folder)

## 2.0.36/1.7.36/1.6.36/1.5.36 07.2026
- Custom fields usage: Twig and CMS scans now detect bracket access on `customFields` itself (e.g. `product.translated["customFields"]["KEY"]`, `product["customFields"]["KEY"]`)

## 2.0.35/1.7.35/1.6.35/1.5.35 07.2026
- `cms/render-element`: hydrate slot data via Shopware resolvers,  unrenderable elements return HTTP 200 with `renderable:false`

## 2.0.34/1.7.34/1.6.34/1.5.34 06.2026
- `snippets/storefront`: optional `salesChannelId` request parameter for theme-scoped resolution

## 2.0.33/1.7.33/1.6.33/1.5.33 06.2026
- New `snippets/storefront` route: returns the storefront-effective snippet values, so file-only snippets resolved via a fallback locale are no longer reported as empty

## 2.0.32/1.7.32/1.6.32/1.5.32 06.2026
- `cms/twig-files`: fall back to reading the physical source file when a Twig ref cannot be resolved, so structural core templates are still captured

## 2.0.31/1.7.31/1.6.31/1.5.31 05.2026
- Custom fields usage: CMS scan also detects `source: "static"` Twig references (e.g. `{{ category.customFields.category_text }}`)
- `cms/twig-files`: scan `Resources/app/storefront/dist` templates when Shopware registers the loader path as `Resources/views/../app/storefront/dist`

## 2.0.30/1.7.30/1.6.30/1.5.30 05.2026
- `cms/twig-files`: improved storefront template discovery; unresolved refs in `data._warnings`

## 2.0.29/1.7.29/1.6.29/1.5.29 05.2026
- `plugin:update` completes smoothly on first upgrade by registering `ReqserNotificiationRemovalHandler` when the container needs it

## 2.0.28/1.7.28/1.6.28/1.5.28 05.2026
- `cms/twig-files`: walks `sw_extends` parent chain — each entry carries `templateKey`, `role` (`effective`/`ancestor`), `extendsTemplate`, `extendsTemplateRef`; ancestors that were silently invisible (parents that an active template overrides) now surface alongside their child

## 2.0.27/1.7.27/1.6.27/1.5.27 05.2026
- Custom fields usage route also detects CMS references

## 2.0.26/1.7.26/1.6.26/1.5.26 05.2026
- Fix `cms/render-element` 500 errors by providing a `SalesChannelContext` to Twig
- `cms/twig-files`: discover templates from every active bundle (custom/static-plugins/, vendor/, apps), `source` now returns the bundle name

## 2.0.25/1.7.25/1.6.25/1.5.25 04.2026
- Fail-safe debug routes with partial results via `data._warnings`
- Theme config: PHP-side sort to avoid MySQL sort_buffer_size errors

## 2.0.24/1.7.24/1.6.24/1.5.24 04.2026
- Theme config debug route includes raw theme.json source files

## 2.0.23/1.7.23/1.6.23/1.5.23 04.2026
- Entitiy debug route
- Storefront Twig files debug route
- Removed deprecated ReqserWebhookService

## 2.0.22/1.7.22/1.6.22/1.5.22 04.2026
- Remove language switcher flag override logic

## 2.0.21/1.7.21/1.6.21/1.5.21 04.2026
- Fix DI compatibility with third-party SyncService decorators

## 2.0.20/1.7.20/1.6.20/1.5.20 04.2026
- Use Shopware's TemplateFinder for namespace-aware template discovery and rendering

## 2.0.19/1.7.19/1.6.19/1.5.19 03.2026
- Improve snippet route for filtering option

## 2.0.18/1.7.18/1.6.18/1.5.18 03.2026
- Language switcher flag override

## 2.0.17/1.7.17/1.6.17/1.5.17 03.2026
- Snippet list route: add optional `translationKeys` filter for efficient single-entry lookups

## 2.0.16/1.7.16/1.6.16/1.5.16 03.2026
- New Routes for accessing _translation tables

## 2.0.15/1.7.15/1.6.15/1.5.15 03.2026
- Remove testing exception
- Webhook status change fix

## 2.0.14/1.7.14/1.6.14/1.5.14 02.2026
- New webhook status management route

## 2.0.13/1.7.13/1.6.13/1.5.13 02.2026
- Bugfix on compile template

## 2.0.12/1.7.12/1.6.12/1.5.12 02.2026
- Custom fields usage route updates

## 2.0.11/1.7.11/1.6.11/1.5.11 02.2026
- Webook limiter
- Analytic routes
- New custom fields usage route

## 2.0.10/1.7.10/1.6.10/1.5.10 01.2026
- Replace Custom Route with new logic

## 2.0.9/1.7.9/1.6.9/1.5.9 12.2025
- New custom route to support 3th party plugin detection

## 2.0.8/1.7.8/1.6.8/1.5.8 12.2025
- Update Snippet Custom Route Answer Structure

## 2.0.7/1.7.7/1.6.7/1.5.7 12.2025
- Add fallback country flag support

## 2.0.6/1.7.6/1.6.6/1.5.6 12.2025
- Extend Snippet call with new parameters

## 2.0.5/1.7.5/1.6.5/1.5.5 11.2025
- Remove Snippet Schedule Task and replace with new custom route
- Enables translation of languages outside of available language packs like arabic or chinese

## 2.0.4/1.7.4/1.6.4/1.5.4 10.2025
- SEO Improvements prevent redirect if Bot detected
- Add nofollow to redirect response in header

## 1.6.3/1.5.3 10.2025
- Backwards Compatability route annotation Support for < 6.4.9.0
https://developer.shopware.com/docs/v6.4/resources/references/adr/api/2022-02-09-controller-configuration-route-defaults.html
- Version Overview
    2.x.x: ~6.6.0 || ~6.7.0
    1.7.x: >=6.5.8 <6.6.0
    1.6.x: >=6.4.11 <6.5.8
  >=1.5.3: >=6.4.0 <6.4.11

## 2.0.2/1.7.2/1.6.2 10.2025
- Prevent Version Check warning
- Improve Shopware Version splitting

## 2.0.1/1.7.1/1.6.1 - 09.2025
- Minor Syntax Adaption for better backwards compatiability PHP
- Seperated Legacy Version 1.6.1 for Shopware 6.4
- Version Overview:
    2.x => 6.6/6.7
    1.7.x => 6.5
    1.6.x => 6.4

## 2.0.0/1.7.0 - 09.2025
- SEO Friendly Redirect
- Improved performance and caching

## 1.7.0 - 09.2025
- Legacy Version for Shopware 6.4 and 6.5
- Similar Logic to 2.0.0

## 1.5.0
- Improved redirect settings

## 1.4.0
- Added auto update functionality

## 1.3.0
- Redirect
- Support Shopware >= 6.6

## 1.2.0
- Notifications and Snippet Handler

## 1.0.0
- Snippet Handling

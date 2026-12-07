> Draft for the module's owners to edit; written from the repo at onboarding to dg-agent-bot. Correct and extend it.

# dgi_image_discovery: instructions for coding agents

This is `discoverygarden/dgi_image_discovery` ("DGI Image Discovery", package "DGI Helpers"), which
finds a representative image for an Islandora repository item and exposes it to Views, field display
and Search API. Default branch: `main`. Lookup order and Search API options are in `README.md`; the
README's detail (fields, media use term, depth 3 for child lookup) is the source for behaviour.

## Structure

- **Service** `dgi_image_discovery.service` (`ImageDiscovery`) dispatches `ImageDiscoveryEvent` /
  `ImageDiscoveredEvent`. Subscribers (`src/EventSubscriber`): representative image, owned thumbnail,
  child thumbnail, model default fallback, and `ViewsFieldSubscriber`.
- **Plugins** (attribute-based, two plugin managers): URL generators `pre_generated` and `deferred`
  (`dgi_image_discovery/url_generator`), and deferred-resolution plugins `redirect` and `subrequest`.
- **Route** `/node/{node}/dgi_image_discovery/{style}` (`DeferredResolutionController`, access `_entity_access: node.view`).
- **Field/Views/Search API**: computed field type `DIDImageItem`, views fields, and the Search API
  processor `DgiImageDiscovery` with property config `image_style` (`config/schema/search_api.processor.schema.yml`).
- **Config**: install config adds `field_default_image` on `islandora_models` terms; `dgi_image_discovery_update_8001`
  creates it on existing sites.
- **Service provider** reads env: `DGI_IMAGE_DISCOVERY_DEFERRED_PLUGIN` (default `subrequest`),
  `DGI_IMAGE_DISCOVERY_DEFERRED_SUBREQUEST_AUTO_CACHE_ETAG` (default true),
  `DGI_IMAGE_DISCOVERY__FALLBACK_TO_ORIGINAL_FILE` (default false); invalid booleans throw.
- No JS or CSS.

## Support

- Drupal `^10.2 || ^11` (`.info.yml`); `composer.json` conflicts with `drupal/core <10.2` and requires
  `drupal/search_api ^1.19`. PHP: unknown, not declared. TODO(owners).
- `.info.yml` depends on `drupal:image`, `islandora:islandora`, `drupal:file`. The CI matrix is in the shared workflow. TODO(owners): confirm.

## Tests and lint

- CI: `lint.yml` only (discoverygarden/CodeSniffer `@v1`, PRs to `main`). No phpunit, no `tests/`:
  verify in a browser: a collection, compound and paged object with and without thumbnails, a Views
  field, and a Search API reindex using both `deferred` and `pre_generated`.

## Release

`semver.yml` (`pull_request_target`, closed, on `main`) calls discoverygarden/auto-semver `@v1`.
Branch from and PR to `main`. Latest tag seen at clone: `v1.9.0`.

## Risky to change

- **Access and caching**: results are cached and the deferred endpoint serves files
  (`CacheableBinaryFileResponse`, ETag handling). A mistake can show a stale or restricted image.
- **`pre_generated` URLs are stored in the index**, so changing URL shape or style handling means a reindex on sites.
- **Plugin ids and the Search API property id** are stored in index config; renaming them breaks existing indexes.
- **Subscriber order and the event classes** are a public extension point; other modules may subscribe.
- **Update hook `8001`** and install config touch live fields; keep them idempotent.

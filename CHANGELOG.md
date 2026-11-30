# Changelog

All notable changes to this module are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.0.1] - 2026-11-30

### Fixed
- `composer.json` limits PHP to the tested 8.3, 8.4 and 8.5 instead of every future 8.x

## [1.0.0] - 2026-11-30

The first open-source release, under the MIT licence.

### Added
- Search for Agents: a public Markdown search over the store view's products, categories and CMS pages at `/.well-known/search?q=`, advertised in the storefront's HTML head
- The API catalog, Agentic Resource Discovery and browser WebMCP for the storefront, and robots.txt rules for AI crawlers
- Settings under Stores → Configuration → General → Agent Readiness, disabled by default

### Fixed
- Search for Agents dropped a product only when it was saved or deleted one at a time. Products disabled, hidden or moved between websites with Update attributes or the product grid's mass actions, or changed by an import, now leave the search at once instead of staying in it, linking to a page that no longer exists, until the search index expired

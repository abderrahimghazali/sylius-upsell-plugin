# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.2.0] - 2026-12-28

Upgrading: add `cart-offer` (replacing `post-purchase`) to `assets/shop/controllers.json`, rebuild assets, and run a migration (`upsell_relation.discount` and `upsell_configuration.show_discount_badge` are dropped).

### Changed

- The upsell offer is now a card on the cart page instead of a modal that intercepted "Place order"; declined offers stay hidden for the session
- Frequently Bought Together sits below the add-to-cart form as a compact list with a total; new installs show 3 hand-picked products and no longer fall back to co-purchase detection unless enabled
- Removed the relation discount and the "show discount badges" setting, which were never applied to the cart

### Fixed

- Frequently Bought Together now renders on the product page (it was attached to a hook that does not exist) and adds items through a new shop endpoint instead of a missing API route
- FBT relations can be managed from a tab on the admin product form; saving a product no longer deletes its relations
- Upsell offer: the cart is re-checked against the offer when it is accepted, the discounted line stays at one unit, and offers without a channel price or stock are skipped
- Impressions: accepting no longer records a second "shown" row, FBT acceptance is recorded server-side
- Co-purchase suggestions are limited to the current channel and cached as product ids

## [2.1.0] - 2026-03-28

### Added

#### Analytics Dashboard
- `UpsellImpression` entity tracking every upsell shown/accepted/declined with revenue
- `UpsellAnalyticsService` for recording impressions and querying analytics
- Admin dashboard: Marketing > Upsell Analytics with summary cards, daily revenue chart (Chart.js), and breakdown by offer table
- Date range filter for analytics
- Automatic impression tracking wired into FBT and checkout upsell flows

## [2.0.0] - 2026-03-28

### Added

#### Frequently Bought Together
- `UpsellRelation` entity for manual product-to-product upsell links with position and optional discount
- `UpsellConfiguration` entity (singleton) for global FBT settings
- `FrequentlyBoughtTogetherResolver` with manual-first, algorithmic fallback (co-purchase query on `sylius_order_item`)
- Cached algorithmic results per product + channel (1h TTL)
- FBT section injected on product page via Twig hooks
- Stimulus `fbt-controller` with checkbox toggling and one-click add-all-to-cart
- Admin: Configuration > Upsell Settings page (enable/disable, threshold, max products, section title, fallback strategy)

#### Checkout Upsell Modal
- `UpsellOffer` entity with trigger/offer products, discount %, scheduling, priority, and customizable copy
- `PostPurchaseOfferResolver` matching offers by order products or catch-all, respecting date range and excluding already-purchased products
- Upsell modal on checkout complete page — intercepts "Place order" click
- "Yes, add it!" adds product to current cart at discounted price, redirects to cart for review
- "No thanks" submits the order normally
- Admin CRUD: Marketing > Upsell Offers with grid and full create/update forms
- Unit tests for `FrequentlyBoughtTogetherResolver` and `PostPurchaseOfferResolver`

#### Infrastructure
- Doctrine XML mappings for all entities
- Sylius resource + grid integration for UpsellOffer
- Twig hook injection (no template overrides)
- EN/FR translations
- PHPStan level 5 configuration
- GitHub Actions CI (PHP 8.2/8.3, PHPStan, PHPUnit)

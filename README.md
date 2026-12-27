<p align="center">
    <a href="https://sylius.com" target="_blank">
        <picture>
            <source media="(prefers-color-scheme: dark)" srcset="https://media.sylius.com/sylius-logo-800-dark.png">
            <source media="(prefers-color-scheme: light)" srcset="https://media.sylius.com/sylius-logo-800.png">
            <img alt="Sylius Logo" src="https://media.sylius.com/sylius-logo-800.png" width="300"/>
        </picture>
    </a>
</p>

<h1 align="center">Sylius Upsell Plugin</h1>

<p align="center">
    Upsell and cross-sell plugin for <a href="https://sylius.com">Sylius 2.x</a> stores — Frequently Bought Together on the product page and upsell offers on the cart page.
</p>

<p align="center">
    <a href="https://github.com/abderrahimghazali/sylius-upsell-plugin/actions/workflows/ci.yaml"><img src="https://github.com/abderrahimghazali/sylius-upsell-plugin/actions/workflows/ci.yaml/badge.svg" alt="CI"/></a>
    <a href="https://packagist.org/packages/abderrahimghazali/sylius-upsell-plugin"><img src="https://img.shields.io/packagist/v/abderrahimghazali/sylius-upsell-plugin.svg" alt="Latest Version"/></a>
    <a href="https://packagist.org/packages/abderrahimghazali/sylius-upsell-plugin"><img src="https://img.shields.io/packagist/php-v/abderrahimghazali/sylius-upsell-plugin.svg" alt="PHP Version"/></a>
    <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue.svg" alt="License"/></a>
    <a href="https://packagist.org/packages/abderrahimghazali/sylius-upsell-plugin"><img src="https://img.shields.io/badge/sylius-2.x-green.svg" alt="Sylius 2.x"/></a>
    <a href="https://packagist.org/packages/abderrahimghazali/sylius-upsell-plugin"><img src="https://img.shields.io/badge/symfony-7.x-black.svg" alt="Symfony 7.x"/></a>
    <img src="https://img.shields.io/badge/PHPStan-level%207-brightgreen.svg" alt="PHPStan Level 7"/>
</p>

---

## Screenshots

### Admin — Upsell Offers Grid
![Admin Offers Grid](docs/images/admin-offers-grid.png)

### Admin — Upsell Offer Form
![Admin Offer Form](docs/images/admin-offer-form.png)

### Shop — Checkout Upsell Modal
![Checkout Upsell Modal](docs/images/checkout-upsell-modal.png)

### Admin — Upsell Analytics Dashboard
![Admin Analytics](docs/images/admin-analytics.png)

## Features

- **Frequently Bought Together section** on the product page, below the add-to-cart form, with hand-picked products
- **One-click add-to-cart** for the selected FBT products, with a live total
- **Algorithmic co-purchase detection** from order history as an opt-in fallback, with configurable thresholds
- **Cart upsell offer** — a non-blocking offer card on the cart page, with accept and decline
- **Trigger product targeting** — tie offers to specific products in the cart, or use catch-all
- **Discount percentage** — upsell product added to cart at discounted price
- **Customizable copy** — headline, body, CTA label, and decline label per offer
- **Date scheduling** — start and end dates for time-limited offers
- **Priority system** — control which offer wins when multiple match
- **Admin CRUD** for upsell offers under Marketing, and global FBT settings under Configuration
- **FBT tab on the product form** to add, remove and order related products
- **Analytics dashboard** — impressions, acceptance rate, extra revenue, daily chart (Chart.js)
- **Impression tracking** — automatic for both FBT and the cart offer (shown / accepted / declined)

## Requirements

- Sylius 2.1+
- Symfony 7.0+
- PHP 8.2+

## Installation

1. Require the plugin:

```bash
composer require abderrahimghazali/sylius-upsell-plugin
```

2. Register the bundle in `config/bundles.php` (if not auto-discovered):

```php
return [
    // ...
    Abderrahim\SyliusUpsellPlugin\SyliusUpsellPlugin::class => ['all' => true],
];
```

3. Import routes — create `config/routes/sylius_upsell.yaml`:

```yaml
sylius_upsell:
    resource: '@SyliusUpsellPlugin/config/routes.yaml'
```

4. Generate and run the migration:

```bash
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

5. Register the Stimulus controllers in `assets/shop/controllers.json`:

```json
{
    "controllers": {
        "@abderrahimghazali/sylius-upsell-plugin": {
            "fbt": {
                "enabled": true,
                "fetch": "eager"
            },
            "cart-offer": {
                "enabled": true,
                "fetch": "eager"
            }
        }
    }
}
```

6. Symlink the plugin assets and rebuild:

Add to your project's `package.json` dependencies:

```json
"@abderrahimghazali/sylius-upsell-plugin": "file:vendor/abderrahimghazali/sylius-upsell-plugin/assets"
```

Then install and rebuild:

```bash
npm install
npm run build
```

## Entity: UpsellRelation

| Field | Type | Description |
|-------|------|-------------|
| `sourceProduct` | ManyToOne (Product) | The product page where the FBT section appears |
| `relatedProduct` | ManyToOne (Product) | The product suggested alongside the source |
| `position` | int | Display order (lower = first) |
| `createdAt` | datetime | Timestamp of creation |

## Entity: UpsellOffer

| Field | Type | Description |
|-------|------|-------------|
| `name` | string | Admin label for the offer |
| `enabled` | boolean | Active/inactive toggle |
| `triggerProduct` | ManyToOne (Product) | The purchased product that triggers this offer |
| `offerProduct` | ManyToOne (Product) | The product offered on the cart page |
| `offerVariant` | ManyToOne (ProductVariant)? | Optional specific variant to offer |
| `discountPercent` | int | Discount applied to one unit of the offered product |
| `headline` | string | Offer heading (default: "Wait! A special offer just for you") |
| `body` | text? | Optional body text |
| `ctaLabel` | string | Accept button text (default: "Yes, add it!") |
| `declineLabel` | string | Decline button text (default: "No thanks") |
| `priority` | int | Higher = shown first when multiple offers match |
| `startsAt` | datetime? | Optional start date |
| `endsAt` | datetime? | Optional end date |

## Entity: UpsellConfiguration

| Field | Type | Description |
|-------|------|-------------|
| `enabled` | boolean | Global FBT feature toggle |
| `minCoPurchaseThreshold` | int | Minimum co-purchase count for algorithmic suggestions (default: 3) |
| `maxProductsShown` | int | Maximum products in the FBT section (default: 3) |
| `sectionTitle` | string | Heading text (default: "Frequently bought together") |
| `fallbackStrategy` | string | `manual_only` (default), `algorithmic`, or `disabled` |

## Architecture

```
src/
├── Controller/
│   ├── Admin/
│   │   ├── UpsellConfigurationController.php    # Global FBT settings
│   │   └── UpsellOfferController.php            # CRUD for upsell offers
│   └── Shop/
│       ├── FbtController.php                    # Add FBT items to cart
│       ├── ImpressionController.php             # FBT impression tracking API
│       └── PostPurchaseController.php           # Cart offer shown/accept/decline API
├── DependencyInjection/
│   ├── Configuration.php
│   └── SyliusUpsellExtension.php                # Prepends resources, grids, hooks
├── Entity/
│   ├── UpsellConfiguration.php
│   ├── UpsellImpression.php
│   ├── UpsellOffer.php
│   ├── UpsellOfferInterface.php
│   ├── UpsellRelation.php
│   └── UpsellRelationInterface.php
├── EventListener/
│   ├── AdminMenuListener.php                    # Marketing menu items
│   └── ProductFormListener.php                  # FBT tab on product form
├── Form/
│   ├── Extension/ProductTypeExtension.php       # Adds FBT relations to the admin product form
│   └── Type/
│       ├── UpsellConfigurationType.php          # Global settings form
│       ├── UpsellOfferType.php                  # Upsell offer form
│       └── UpsellRelationType.php               # Single relation row form
├── OrderProcessing/
│   └── DiscountedItemQuantityProcessor.php      # Keeps a discounted upsell line at one unit
├── Repository/
│   ├── UpsellImpressionRepository.php           # Analytics queries
│   ├── UpsellOfferRepository.php                # Active offers query
│   └── UpsellRelationRepository.php             # Relations by product
├── Service/
│   ├── CartOfferProvider.php                    # Offer, variant and prices for the current cart
│   ├── FrequentlyBoughtTogetherResolver.php     # FBT logic (manual + algorithmic)
│   ├── PostPurchaseOfferResolver.php            # Best matching offer for an order
│   ├── UpsellAnalyticsService.php               # Impression recording + analytics
│   └── UpsellConfigurationProvider.php          # Cached config access
├── Twig/UpsellExtension.php                     # Twig function bridge
└── SyliusUpsellPlugin.php                       # Bundle class

assets/
├── controllers/
│   ├── cart-offer-controller.js                 # Cart offer Stimulus controller
│   └── fbt-controller.js                        # FBT add-to-cart Stimulus controller
└── package.json

templates/
├── Admin/
│   ├── analytics.html.twig                      # Analytics dashboard with Chart.js
│   ├── configuration.html.twig                  # Global settings page
│   ├── product/form/                            # FBT tab on the product form
│   └── upsell_offer/
│       ├── create.html.twig
│       ├── update.html.twig
│       └── grid/field/product.html.twig
└── Shop/
    ├── cart_offer.html.twig                     # Upsell offer on the cart page
    └── frequently_bought_together.html.twig     # FBT section on product page
```

## Testing

```bash
vendor/bin/phpunit
```

## License

MIT. See [LICENSE](LICENSE).

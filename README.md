# Razecode Product Label (Pro)

Magento 2 product label extension with indexer, smart rules, GraphQL, import/export, and analytics.

## Features

### Phase 1 — Foundation
- **Label indexer** (`razecode_productlabel_index`) for fast storefront lookups
- **Store view scope** — restrict labels to specific stores
- **Customer group scope** — show labels per customer group
- **Schedule** — `date_from` / `date_to` campaign dates
- **Config** — max labels per product, per-page toggles

### Phase 2 — Pro rules
- **Label types** — image, text, CSS badge
- **Condition builder** — Magento rule conditions tab on label edit
- **Smart templates** — On Sale, New Product, Low Stock, Bestseller
- **After-price position** — labels rendered next to product price
- **Clickable labels** — optional link URL + target

### Phase 3 — Enterprise
- **GraphQL** — `razecode_labels` field on `ProductInterface`
- **Import / Export** — CSV from admin grid toolbar
- **Admin preview** — preview tab on label edit (enter SKU)
- **Analytics** — impression/click tracking + admin report
- **Duplicate label** — grid action + edit screen button

## Install / upgrade

```bash
php bin/magento setup:upgrade
php bin/magento indexer:reindex razecode_productlabel
php bin/magento setup:di:compile
php bin/magento cache:flush
```

## Admin

- **Razecode → Product Labels** — manage labels
- **Razecode → Label Analytics** — view impressions, clicks, CTR
- **Stores → Configuration → Razecode → Product Label** — global settings

## GraphQL example

```graphql
{
  products(filter: { sku: { eq: "SKU123" } }) {
    items {
      sku
      razecode_labels {
        label_id
        type
        text
        image_url
        position
        link_url
      }
    }
  }
}
```

## Cron

- `razecode_productlabel_cron` — less-days product assignments (hourly)
- `razecode_productlabel_reindex` — full label reindex (daily 2:30 AM)

## CSV import/export

Export/import columns include all label fields. Reindex runs automatically after import.

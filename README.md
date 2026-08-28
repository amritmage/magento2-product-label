# Razecode Product Label (Pro)

Magento 2 product label extension with indexer, smart rules, GraphQL, import/export, analytics, visual designer, and variant inheritance.

## Features

### Core
- Image, text, and CSS badge labels
- Manual, category, catalog rule, smart template, and condition-based assignment
- Label indexer for storefront performance
- Store view + customer group scope
- Campaign scheduling (`date_from` / `date_to`)

### Pro
- **Visual Label Designer** — live preview canvas with shape, color, font, and position controls
- **Variant inheritance** — configurable/bundle/grouped parent ↔ variant label propagation
- **Catalog rule labels** — stored in `razecode_productlabel_catalogrule_rel` (no core table modification)
- GraphQL `razecode_labels` on products
- CSV import/export
- Admin SKU preview
- Analytics (impressions, clicks, CTR)
- Duplicate label action

## Install / upgrade

```bash
php bin/magento setup:upgrade
php bin/magento indexer:reindex razecode_productlabel
php bin/magento setup:di:compile
php bin/magento cache:flush
```

If upgrading from a version that stored labels in `catalogrule.promotion_rule`, run the migration command first (see Catalog price rules section below).

## Admin tabs (label edit)

1. Label Information — name, image, categories, priority
2. **Visual Designer** — live preview, colors, shapes, position, variant inheritance
3. Display & Smart Rules — smart templates, links
4. Scope & Schedule — stores, groups, dates
5. Conditions — rule builder
6. Preview — SKU preview
7. Assign to product

## Variant inheritance

**Stores → Configuration → Razecode → Product Label**

- **Enable Variant Inheritance** — master switch
- **Default Inheritance Mode**:
  - Parent → Variants (label on configurable/bundle/grouped applies to all children)
  - Variant → Parent (label on simple variant shows on parent)
  - Both Directions

Per label, override via **Visual Designer → Variant Inheritance**.

## Catalog price rules

Promotion labels are linked via **Marketing → Catalog Price Rules → Promotion Label** multiselect. Data is stored in `razecode_productlabel_catalogrule_rel` — the module no longer modifies the core `catalogrule` table.

### Upgrading from legacy `promotion_rule`

If the old `catalogrule.promotion_rule` column still exists:

```bash
# Migrates data and drops the legacy column (recommended)
php bin/magento razecode:productlabel:migrate-catalog-rules

# Or drop the column only (after data is already in razecode_productlabel_catalogrule_rel)
php bin/magento razecode:productlabel:drop-legacy-promotion-rule

php bin/magento setup:upgrade
php bin/magento indexer:reindex razecode_productlabel
```

`setup:upgrade` also runs data patches that migrate any remaining data and drop the legacy column automatically.

## GraphQL

```graphql
{
  products(filter: { sku: { eq: "SKU123" } }) {
    items {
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

- `razecode_productlabel_cron` — less-days assignments (hourly)
- `razecode_productlabel_reindex` — full reindex (daily 2:30 AM)

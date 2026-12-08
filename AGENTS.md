# MageSuite_Review

## Overview

- Module: `MageSuite_Review`
- Namespace: `MageSuite\Review`
- Package: `creativestyle/magesuite-review`
- GitLab repo: `magesuite/review`
- Project: reusable MageSuite module
- Depends on:
  - `Magento_Review`, `Magento_Catalog`: plugged review models, blocks and the product form
  - `Magento_ConfigurableProduct`, `Magento_GroupedProduct`: child IDs of configurable and grouped products (not in `module.xml` sequence)
  - `MageSuite_Frontend`: `MageSuite\Frontend\Helper\Review` is plugged (not in `module.xml` sequence)
  - `MageSuite_ServerSideSwatches`: swatch templates in the review form layout and the JS mixin target (sequenced, but not required in `composer.json`)
  - `MageSuite_AiCore`: AI provider client pool for the AI review summary
  - theme-creativeshop: `Magento_Review/templates/review.phtml` renders the child `ai_product_review_summary`; `product/view/list.phtml` reads `review_configuration_data`
- Admin config: MageSuite tab, section `review`
- ACL: `MageSuite_Review::config_review` (config); the AI summary controllers use `Magento_Catalog::products`
- Config reader: `Helper/Configuration.php`
- Confluence: README links to the MGSDEV page "Review (optional)"

## Summary

Extends Magento reviews: optionally lets customers review child products of a configurable (also by picking a variant with swatches in the configurable's review form) and shows those reviews, their count and rating summary on the configurable, does the same for products assigned to a grouped product, and can show which variant a review refers to. It can share reviews between store views (on save and via the `magesuite:review:assign` CLI command) and fixes "My Product Reviews" links of simple children to point to the parent. It also generates an AI review summary (verdict, pros, cons) per product and store view through MageSuite AI Core on demand from the admin product form and shows it above the PDP review list.

## Features

### 1. Reviews of configurable children shown on the configurable

- Config: `review/configurable_products/allow_attaching_review_to_simple_products`, default `0` (default scope only, read without scope)
- Entry (all global `etc/di.xml` unless noted):
  - `Plugin/Catalog/Model/Product/AllowAddingOfReviewToChildOfAConfigurable.php`: after `isVisibleInCatalog` / `isVisibleInSiteVisibility` return `true` on `review_product_post` (`etc/frontend/di.xml`), so a not-visible child can be reviewed
  - `Plugin/Review/Block/Product/View/AddReviewsFromRelatedSimpleProducts.php`: after `getReviewsCollection` swaps in the parent + children collection
  - `Plugin/Review/Block/Product/Review/SummarizeReviewsCount.php` (around `getCollectionSize`) and `Plugin/Review/Block/Product/ReviewRenderer/SummarizeReviewsInBuyBox.php` (after `getReviewsCount`)
  - `Plugin/Review/Model/ResourceModel/Rating/CollectRatingSummaryForConfigurableAndGrouped.php` (around `getEntitySummary`, sortOrder 10) and `Plugin/Review/Model/ResourceModel/Review/CalculateTotalReviewsCountIncludingChildren.php` (around `getTotalReviews`, sortOrder 20)
  - `Plugin/Review/Model/ResourceModel/Review/AggregateParentAfterChildAggregation.php`: after `aggregate`, re-aggregates every configurable/grouped parent of the reviewed product (sortOrder 10)
  - `Plugin/MageSuite/Frontend/Helper/Review/AddReviewsSummaryFromRelatedSimpleProducts.php`: after `getReviewSummary` adds children's star votes and recomputes `activeStars` (rounded to 0.5)
- Logic:
  - collections come from `Service/Reviews/ConfigurableChildReviewsCollectionProcessor.php` (approved, current store, date order, `entity_pk_value IN (parent + children)`)
  - `review_entity_summary` of the parent includes children only because the parent is re-aggregated on each child aggregation; existing data needs a re-aggregation after enabling the flag
- Gotchas:
  - `ChildReviewsCollectionProcessor` and `AddReviewsFromRelatedSimpleProducts` memoize one collection per instance (shared), so the first product of a request wins; fine on a PDP, but `SummarizeReviewsInBuyBox` also runs for `ReviewRenderer` in listings (`summary_short.phtml`), where every configurable/grouped tile would get the first product's count
  - `CollectRatingSummary…` and `Model/ResourceModel/Product.php` build the `IN(...)` list by string concatenation and use `AdapterInterface::getTableName()` (no table prefix)

### 2. Reviewing a variant from the configurable PDP

- Config: `review/configurable_products/allow_reviewing_simple_products_from_configurable_view`, default `0`
- Entry: `view/frontend/layout/catalog_product_view_type_configurable.xml` adds a swatches block to `product.review.form.fields.before` (`ifconfig`), templates from `MageSuite_ServerSideSwatches`; `Plugin/Review/Controller/Product/Post/ChangeProductIdToSimpleWhilePostingReview.php` before `dispatch` replaces `id` with the child resolved from `super_attribute`
- Logic:
  - `view/frontend/web/js/swatch-renderer-mixin.js` (mixin on both `Magento_Swatches` and `MageSuite_ServerSideSwatches` renderers): inside `.cs-reviews__form` clicks only set the input, no gallery/price updates; prefixes `aria-label` with "review" (HAAR-4778, duplicated labels on PDP)
- Gotchas:
  - posting to a child also needs feature 1 enabled, otherwise the not-visible child fails Magento's visibility check

### 3. Variant shown on configurable reviews (MGS-4372, MGS-4731)

- Config: `review/configurable_products/show_variant_on_configurable_review`, default `0`
- Entry: `Plugin/Review/Model/ResourceModel/Review/Collection/AddReviewConfigurationDataToItems.php`, after `getItems` on any review collection
- Logic:
  - only when registry `product` is configurable; sets `review_configuration_data` (`attribute_code => [label, value]`) per review, read by theme-creativeshop `product/view/list.phtml`
- Gotchas:
  - kept as a collection plugin, not in the processor, because setting data there broke pagination (duplicated reviews, MGS-4372)

### 4. Grouped product shows reviews of assigned products (IPET-1411)

- Why: ratings of not-visible simple products must appear on the grouped PDP; reviews are linked, not moved
- Config: `review/grouped_products/show_reviews_from_assigned_products`, default `0` (default scope only)
- Entry: same plugins as feature 1, branch on `grouped` type, `Service/Reviews/GroupedChildReviewsCollectionProcessor.php`

### 5. Share reviews between store views (IPET-3336)

- Config: `review/share_between_stores/is_enabled` (default `0`), `additional_stores` (multiselect, empty), store scope
- Entry: observer `Observer/AssignReviewToMultipleStores.php` on `review_save_before` (global `etc/events.xml`); CLI `magesuite:review:assign` (`Console/Command/AssignReviewToMultipleStores.php` → `Service/ReviewMultipleStoreAssigner.php`)
- Logic:
  - observer acts only when the review has exactly one non-admin store; adds that store's `additional_stores`
  - CLI first links every rating to every store (`rating_store`, unconditionally), then for each enabled store adds its reviews to the additional stores in `review_store` and re-aggregates them, 500 per page
- Gotchas:
  - the CLI's rating linking runs even if no store has the feature enabled
  - uses `insertOnDuplicate()`, `AdapterInterface::getTableName()` (no prefix) and `setCurPage()` paging, against the coding standards

### 6. Customer review list links to the parent (MGS-4780)

- Why: "My Product Reviews" linked a not-visible child and led to a 404
- Entry: `Plugin/Magento/Review/Block/Customer/ListCustomer/FixSimpleProductUrl.php`, after `getProductUrl`, `etc/frontend/di.xml`, sortOrder 10
- Logic:
  - for simple products, first parent from `catalog_product_relation` with a non-redirect `url_rewrite` (lowest `store_id`, any store, any parent type) via `Model/ResourceModel/GetConfigurableProductUrl.php`

### 7. Preloaded review summaries (MGS-5032, MGS-5250)

- Why: fewer SQL queries on a PDP with many children
- Entry: `Model/Container/ReviewSummaryData.php` (filled in `AddReviewsSummaryFromRelatedSimpleProducts::preloadSummaries()`), read by `Plugin/Review/Model/Review/UsePreloadedSummary.php`, around `Magento\Review\Model\Review::getEntitySummary`, sortOrder 100
- Gotchas:
  - since MOV-420 `MageSuite\Frontend\Helper\Review::getReviewSummary()` uses `AppendSummaryData` instead of `Review::getEntitySummary()`, so the container no longer serves the helper's own flow; only other callers of `getEntitySummary()` (e.g. content-constructor `ProductTileData`) use it. Whether the preload still saves queries is unclear

### 8. AI product review summary (AI-10)

- Config: `review/ai_product_review_summary/is_enabled` (default `0`, store scope), `provider` (`anthropic`), `model` (empty = AI Core default), `max_tokens` (`16000`), `timeout` (`120`), `effort` (`low`, Anthropic only); provider settings and API keys live in MageSuite AI Core
- DB: `magesuite_ai_product_review_summary` (unique `product_id` + `store_id`, `summary` JSON verdict/pros/cons, `review_count`, `generated_at`), FKs cascade on product and store delete
- Entry:
  - admin: `Ui/DataProvider/Product/Form/Modifier/AiProductReviewSummary.php` (product form modifier pool, `etc/adminhtml/di.xml`, sortOrder 25) adds Generate/Delete buttons to the Reviews group; JS `view/adminhtml/web/js/form/components/ai-product-review-summary-action-button.js` POSTs with form key to `magesuite_review/aiProductReviewSummary/generate|delete` (`Controller/Adminhtml/AiProductReviewSummary/*`, POST only)
  - frontend: `view/frontend/layout/catalog_product_view.xml` adds `reviews.tab.ai_product_review_summary` (alias `ai_product_review_summary`, `ifconfig`) with `ViewModel/AiProductReviewSummary.php`
- Logic:
  - `Service/AiProductReviewSummary/StoreIdsResolver.php`: store view in the admin scope switcher, or at default scope every enabled store of the product's websites
  - `Generator`: needs at least 5 approved reviews (`MIN_REVIEW_COUNT`); reviews of children included per features 1/4 (`Service/Reviews/ReviewProductIdsResolver.php`); per-review rating = rounded average vote of ratings assigned to that store (`Model/ResourceModel/GetReviewRatings.php`)
  - `PromptBuilder` writes in the store locale's language and asks for a number of cons proportional to the share of ≤3-star reviews; `AiCoreClient` sends a JSON output schema; `ResponseParser` enforces limits (verdict ≤400, 3–5 pros, 0–5 cons, title ≤40, description ≤250) and throws otherwise
  - generate/delete clean the product's cache tag (`ProductCacheCleaner`)
- Gotchas:
  - generation is manual only: no cron or review-save trigger, so a summary goes stale until regenerated
  - customer-written review titles and texts are sent to the configured external AI provider (no nicknames)
  - the block renders only if the theme's `review.phtml` outputs child `ai_product_review_summary`
  - `ResponseParser` uses `json_decode()` instead of `SerializerInterface`

## Known inaccuracies

- `etc/changelog.xml` ends at v1.2.2 (2022); the MGS-4372 entry describes a "show more" button, while the ticket is about duplicated reviews across pages
- Commit ee94eea cites KRA-434 for "optimize reviews loading", but the ticket is about importing reviews from external services
- `etc/module.xml` lacks `Magento_ConfigurableProduct`, `Magento_GroupedProduct`, `Magento_Swatches` and `MageSuite_Frontend`; `composer.json` does not require `creativestyle/magesuite-server-side-swatches`
- `Helper/Configuration::getItemsPerPage()` reads `sales/orders/items_per_page`; no caller in this package

## Tests

- `Test/Integration/`: posting a review for a not-visible configurable child (`Controller/Product/PostTest`), rating summary of configurable incl. children, review summary helper for configurable and grouped, store sharing observer, `ReviewsProvider` store-scoped rating average
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-review/Test/` (run as in `mgs-cli`)
- Not covered: CLI assigner, customer list URL fix, variant data on reviews, AI summary generation/parsing/prompt, admin controllers, JS mixin

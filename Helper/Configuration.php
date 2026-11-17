<?php

declare(strict_types=1);

namespace MageSuite\Review\Helper;

/**
 * @SuppressWarnings(PHPMD.LongMethodName)
 */
class Configuration
{
    protected const XML_PATH_REVIEW_CONFIGURABLE_PRODUCTS_ALLOW_ATTACHING_REVIEW_TO_SIMPLE_PRODUCTS = 'review/configurable_products/allow_attaching_review_to_simple_products';
    protected const XML_PATH_REVIEW_CONFIGURABLE_PRODUCTS_SHOW_VARIANT_ON_CONFIGURABLE_REVIEW = 'review/configurable_products/show_variant_on_configurable_review';
    protected const XML_PATH_REVIEW_CONFIGURABLE_PRODUCTS_ALLOW_REVIEWING_SIMPLE_PRODUCTS_FROM_CONFIGURABLE_VIEW = 'review/configurable_products/allow_reviewing_simple_products_from_configurable_view'; //phpcs:ignore
    protected const XML_PATH_REVIEW_SHARE_BETWEEN_STORES_IS_ENABLED = 'review/share_between_stores/is_enabled';
    protected const XML_PATH_REVIEW_SHARE_BETWEEN_STORES_ADDITIONAL_STORES = 'review/share_between_stores/additional_stores';
    protected const XML_PATH_ITEMS_PER_PAGE = 'sales/orders/items_per_page';
    protected const XML_PATH_REVIEW_GROUPED_PRODUCTS_SHOW_REVIEWS_FROM_ASSIGNED_PRODUCTS = 'review/grouped_products/show_reviews_from_assigned_products';
    protected const XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_IS_ENABLED = 'review/ai_product_review_summary/is_enabled';
    protected const XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_PROVIDER = 'review/ai_product_review_summary/provider';
    protected const XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_MODEL = 'review/ai_product_review_summary/model';
    protected const XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_MAX_TOKENS = 'review/ai_product_review_summary/max_tokens';
    protected const XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_TIMEOUT = 'review/ai_product_review_summary/timeout';
    protected const XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_EFFORT = 'review/ai_product_review_summary/effort';

    protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig;

    public function __construct(\Magento\Framework\App\Config\ScopeConfigInterface $scopeConfigInterface)
    {
        $this->scopeConfig = $scopeConfigInterface;
    }

    public function isAttachingToSimpleProductsEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_REVIEW_CONFIGURABLE_PRODUCTS_ALLOW_ATTACHING_REVIEW_TO_SIMPLE_PRODUCTS);
    }

    public function isDisplayingVariantOnConfigurableReviewEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_REVIEW_CONFIGURABLE_PRODUCTS_SHOW_VARIANT_ON_CONFIGURABLE_REVIEW);
    }

    public function isReviewingSimpleProductsFromConfigurableViewEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_REVIEW_CONFIGURABLE_PRODUCTS_ALLOW_REVIEWING_SIMPLE_PRODUCTS_FROM_CONFIGURABLE_VIEW);
    }

    public function isGroupedProductsShowReviewsFromAssignedProductsEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_REVIEW_GROUPED_PRODUCTS_SHOW_REVIEWS_FROM_ASSIGNED_PRODUCTS);
    }

    public function isShareReviewsBetweenStoresEnabled(int|string|\Magento\Framework\App\ScopeInterface|null $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_REVIEW_SHARE_BETWEEN_STORES_IS_ENABLED, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function isAiProductReviewSummaryEnabled(int|string|\Magento\Framework\App\ScopeInterface|null $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_IS_ENABLED, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getAiProductReviewSummaryProvider(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_PROVIDER);
    }

    public function getAiProductReviewSummaryModel(): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_MODEL));
    }

    public function getAiProductReviewSummaryMaxTokens(): int
    {
        return (int) $this->scopeConfig->getValue(self::XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_MAX_TOKENS);
    }

    public function getAiProductReviewSummaryTimeout(): int
    {
        return (int) $this->scopeConfig->getValue(self::XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_TIMEOUT);
    }

    public function getAiProductReviewSummaryEffort(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_REVIEW_AI_PRODUCT_REVIEW_SUMMARY_EFFORT);
    }

    public function getAdditionalStoresForShareReviewsBetweenStores(int|string|\Magento\Framework\App\ScopeInterface|null $storeId = null): array
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_REVIEW_SHARE_BETWEEN_STORES_ADDITIONAL_STORES, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, $storeId);

        if (empty($value)) {
            return [];
        }

        return explode(',', $value);
    }

    public function getItemsPerPage(): int
    {
        return (int) $this->scopeConfig->getValue(self::XML_PATH_ITEMS_PER_PAGE);
    }
}

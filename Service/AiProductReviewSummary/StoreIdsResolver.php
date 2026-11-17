<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\AiProductReviewSummary;

class StoreIdsResolver
{
    public function __construct(
        protected \MageSuite\Review\Helper\Configuration $configuration,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository
    ) {
    }

    public function resolve(int $productId, int $storeId): array
    {
        if ($storeId !== \Magento\Store\Model\Store::DEFAULT_STORE_ID) {
            return $this->configuration->isAiProductReviewSummaryEnabled($storeId) ? [$storeId] : [];
        }

        $websiteIds = $this->productRepository->getById($productId)->getWebsiteIds();
        $storeIds = [];

        foreach ($this->storeManager->getStores() as $store) {
            if (in_array($store->getWebsiteId(), $websiteIds) && $this->configuration->isAiProductReviewSummaryEnabled($store->getId())) {
                $storeIds[] = (int)$store->getId();
            }
        }

        return $storeIds;
    }
}

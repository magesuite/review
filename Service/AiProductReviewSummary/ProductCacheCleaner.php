<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\AiProductReviewSummary;

class ProductCacheCleaner
{
    public function __construct(
        protected \Magento\Framework\Indexer\CacheContext $cacheContext,
        protected \Magento\Framework\Event\ManagerInterface $eventManager
    ) {
    }

    public function clean(int $productId): void
    {
        $this->cacheContext->registerEntities(\Magento\Catalog\Model\Product::CACHE_TAG, [$productId]);
        $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $this->cacheContext]);
    }
}

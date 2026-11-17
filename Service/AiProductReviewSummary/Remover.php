<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\AiProductReviewSummary;

class Remover
{
    public function __construct(
        protected \MageSuite\Review\Model\AiProductReviewSummaryFactory $summaryFactory,
        protected \MageSuite\Review\Model\ResourceModel\AiProductReviewSummary $summaryResource,
        protected \MageSuite\Review\Service\AiProductReviewSummary\ProductCacheCleaner $productCacheCleaner
    ) {
    }

    public function execute(int $productId, int $storeId): bool
    {
        $summary = $this->summaryFactory->create();
        $this->summaryResource->loadByProductAndStore($summary, $productId, $storeId);

        if (!$summary->getId()) {
            return false;
        }

        $this->summaryResource->delete($summary);
        $this->productCacheCleaner->clean($productId);

        return true;
    }
}

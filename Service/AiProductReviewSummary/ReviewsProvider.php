<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\AiProductReviewSummary;

class ReviewsProvider
{
    public function __construct(
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \Magento\Review\Model\ResourceModel\Review\CollectionFactory $reviewCollectionFactory,
        protected \MageSuite\Review\Service\Reviews\ReviewProductIdsResolver $reviewProductIdsResolver,
        protected \MageSuite\Review\Model\ResourceModel\GetReviewRatings $getReviewRatings
    ) {
    }

    /**
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getReviews(int $productId, int $storeId): array
    {
        $product = $this->productRepository->getById($productId, false, $storeId);
        $collection = $this->reviewCollectionFactory->create()
            ->addStoreFilter($storeId)
            ->addStatusFilter(\Magento\Review\Model\Review::STATUS_APPROVED)
            ->setDateOrder();

        $reviewEntityTable = $collection->getTable('review_entity');
        $collection->join(
            $reviewEntityTable,
            sprintf('main_table.entity_id = %s.entity_id', $reviewEntityTable),
            ['entity_code']
        );
        $collection->addFieldToFilter('entity_code', \Magento\Review\Model\Review::ENTITY_PRODUCT_CODE);
        $collection->addFieldToFilter(
            'main_table.entity_pk_value',
            ['in' => $this->reviewProductIdsResolver->resolve($product)]
        );

        $ratings = $this->getReviewRatings->execute($collection->getAllIds(), $storeId);
        $reviews = [];

        foreach ($collection as $review) {
            $reviews[] = [
                'title' => trim((string)$review->getTitle()),
                'text' => trim((string)$review->getDetail()),
                'rating' => $ratings[(int)$review->getId()] ?? null,
            ];
        }

        return $reviews;
    }
}

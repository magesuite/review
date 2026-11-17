<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\AiProductReviewSummary;

class Generator
{
    public const MIN_REVIEW_COUNT = 5;

    public function __construct(
        protected \MageSuite\Review\Service\AiProductReviewSummary\ReviewsProvider $reviewsProvider,
        protected \MageSuite\Review\Service\AiProductReviewSummary\PromptBuilder $promptBuilder,
        protected \MageSuite\Review\Api\AiProductReviewSummary\ClientInterface $client,
        protected \MageSuite\Review\Service\AiProductReviewSummary\ResponseParser $responseParser,
        protected \MageSuite\Review\Model\AiProductReviewSummaryFactory $summaryFactory,
        protected \MageSuite\Review\Model\ResourceModel\AiProductReviewSummary $summaryResource,
        protected \MageSuite\Review\Service\AiProductReviewSummary\ProductCacheCleaner $productCacheCleaner,
        protected \Magento\Framework\Stdlib\DateTime\DateTime $dateTime
    ) {
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function execute(int $productId, int $storeId): \MageSuite\Review\Model\AiProductReviewSummary
    {
        $reviews = $this->reviewsProvider->getReviews($productId, $storeId);

        if (count($reviews) < self::MIN_REVIEW_COUNT) {
            throw new \Magento\Framework\Exception\LocalizedException(__('At least %1 approved reviews are required, found %2.', self::MIN_REVIEW_COUNT, count($reviews)));
        }

        $prompt = $this->promptBuilder->build($storeId, $reviews);
        $response = $this->client->complete($prompt['system'], $prompt['user']);
        $summaryData = $this->responseParser->parse($response);

        $summary = $this->getSummary($productId, $storeId);
        $this->saveSummary($summary, count($reviews), $summaryData);
        $this->productCacheCleaner->clean($productId);

        return $summary;
    }

    protected function getSummary(int $productId, int $storeId): \MageSuite\Review\Model\AiProductReviewSummary
    {
        $summary = $this->summaryFactory->create();
        $this->summaryResource->loadByProductAndStore($summary, $productId, $storeId);
        $summary->addData([
            'product_id' => $productId,
            'store_id' => $storeId,
        ]);

        return $summary;
    }

    protected function saveSummary(\MageSuite\Review\Model\AiProductReviewSummary $summary, int $reviewCount, array $summaryData): void
    {
        $summary->addData([
            'review_count' => $reviewCount,
            'generated_at' => $this->dateTime->gmtDate(),
        ]);
        $summary->setSummary($summaryData);
        $this->summaryResource->save($summary);
    }
}

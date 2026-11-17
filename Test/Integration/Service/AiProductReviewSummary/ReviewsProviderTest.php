<?php

declare(strict_types=1);

namespace MageSuite\Review\Test\Integration\Service\AiProductReviewSummary;

class ReviewsProviderTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\TestFramework\ObjectManager $objectManager;

    protected ?\MageSuite\Review\Service\AiProductReviewSummary\ReviewsProvider $reviewsProvider;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\ObjectManager::getInstance();
        $this->reviewsProvider = $this->objectManager->create(
            \MageSuite\Review\Service\AiProductReviewSummary\ReviewsProvider::class
        );
    }

    #[\Magento\TestFramework\Fixture\AppArea('frontend')]
    #[\Magento\TestFramework\Fixture\AppIsolation(true)]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    #[\Magento\TestFramework\Fixture\DataFixture('MageSuite_Review::Test/Integration/_files/reviews_with_store_scoped_ratings.php')]
    public function testItAveragesOnlyRatingsAssignedToTargetStore(): void
    {
        $this->assertSame(5, $this->getFirstReviewRating('fixturestore'));
        $this->assertSame(3, $this->getFirstReviewRating('default'));
    }

    protected function getFirstReviewRating(string $storeCode): ?int
    {
        $productId = (int)$this->objectManager->create(\Magento\Catalog\Api\ProductRepositoryInterface::class)
            ->get('simple')
            ->getId();
        $storeId = (int)$this->objectManager->create(\Magento\Store\Model\Store::class)
            ->load($storeCode, 'code')
            ->getId();

        $reviews = $this->reviewsProvider->getReviews($productId, $storeId);
        $this->assertCount(1, $reviews);

        return $reviews[0]['rating'];
    }
}

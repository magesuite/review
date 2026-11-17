<?php

declare(strict_types=1);

\Magento\TestFramework\Workaround\Override\Fixture\Resolver::getInstance()->requireDataFixture('Magento/Catalog/_files/product_simple_multistore.php');

$objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
$ratingResourceModel = $objectManager->create(\Magento\Review\Model\ResourceModel\Rating::class);
$productRepository = $objectManager->create(\Magento\Catalog\Api\ProductRepositoryInterface::class);
$store = $objectManager->create(\Magento\Store\Model\Store::class);
$store->load('fixturestore', 'code');

$entityId = $ratingResourceModel->getEntityIdByCode(\Magento\Review\Model\Review::ENTITY_PRODUCT_CODE);
$productId = $productRepository->get('simple')->getId();

$ratingsData = [
    'shared_rating' => ['stores' => [0, 1, (int)$store->getId()], 'vote' => 5],
    'default_store_rating' => ['stores' => [0, 1], 'vote' => 1],
];

$review = $objectManager->create(\Magento\Review\Model\Review::class);
$review->setData(['nickname' => 'Nickname', 'title' => 'Review Summary', 'detail' => 'Review text']);
$review->setStatusId(\Magento\Review\Model\Review::STATUS_APPROVED);
$review->setEntityId($entityId);
$review->setEntityPkValue($productId);
$review->setStores([1, (int)$store->getId()]);
$review->save();

foreach ($ratingsData as $ratingCode => $ratingData) {
    $rating = $objectManager->create(\Magento\Review\Model\Rating::class);
    $rating->setRatingCode($ratingCode);
    $rating->setEntityId($entityId);
    $rating->setIsActive(1);
    $rating->setPosition(0);
    $rating->setStores($ratingData['stores']);
    $rating->save();

    $voteOptionId = null;

    for ($value = 1; $value <= 5; $value++) {
        $option = $objectManager->create(\Magento\Review\Model\Rating\Option::class);
        $option->setRatingId($rating->getId());
        $option->setCode((string)$value);
        $option->setValue($value);
        $option->setPosition($value);
        $option->save();

        $voteOptionId = $value === $ratingData['vote'] ? $option->getId() : $voteOptionId;
    }

    $rating->setReviewId($review->getId());
    $rating->addOptionVote($voteOptionId, $productId);
}

$review->aggregate();

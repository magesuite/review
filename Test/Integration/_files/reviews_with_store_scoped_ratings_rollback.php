<?php

declare(strict_types=1);

$objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
$registry = $objectManager->get(\Magento\Framework\Registry::class);

$registry->unregister('isSecureArea');
$registry->register('isSecureArea', true);

$reviewCollection = $objectManager->create(\Magento\Review\Model\ResourceModel\Review\Collection::class);

foreach ($reviewCollection->getItems() as $review) {
    $review->delete();
}

$ratingCollection = $objectManager->create(\Magento\Review\Model\ResourceModel\Rating\Collection::class);
$ratingCollection->addFieldToFilter('rating_code', ['in' => ['shared_rating', 'default_store_rating']]);

foreach ($ratingCollection->getItems() as $rating) {
    $rating->delete();
}

$registry->unregister('isSecureArea');
$registry->register('isSecureArea', false);

\Magento\TestFramework\Workaround\Override\Fixture\Resolver::getInstance()->requireDataFixture('Magento/Catalog/_files/product_simple_multistore_rollback.php');

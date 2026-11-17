<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\Reviews;

class ReviewProductIdsResolver
{
    public function __construct(
        protected \MageSuite\Review\Helper\Configuration $configuration
    ) {
    }

    public function resolve(\Magento\Catalog\Model\Product $product): array
    {
        $productIds = [(int)$product->getId()];
        $productType = $product->getTypeId();

        if ($productType === \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE && $this->configuration->isAttachingToSimpleProductsEnabled()) {
            /** @var \Magento\ConfigurableProduct\Model\Product\Type\Configurable $typeInstance */
            $typeInstance = $product->getTypeInstance();
            $childIds = $typeInstance->getChildrenIds($product->getId());
            $productIds = array_merge($productIds, $childIds[0] ?? []);
        }

        if ($productType === \Magento\GroupedProduct\Model\Product\Type\Grouped::TYPE_CODE && $this->configuration->isGroupedProductsShowReviewsFromAssignedProductsEnabled()) {
            /** @var \Magento\GroupedProduct\Model\Product\Type\Grouped $typeInstance */
            $typeInstance = $product->getTypeInstance();
            $productIds = array_merge($productIds, $typeInstance->getAssociatedProductIds($product));
        }

        return array_values(array_unique(array_map('intval', $productIds)));
    }
}

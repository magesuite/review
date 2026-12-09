<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\Reviews;

class ConfigurableChildReviewsCollectionProcessor extends ChildReviewsCollectionProcessor
{
    protected array $configurationDataByProductId = [];

    public function getCollectionForConfigurableProduct(\Magento\Catalog\Model\Product $product): \Magento\Review\Model\ResourceModel\Review\Collection
    {
        return $this->getCollection($product);
    }

    protected function getProductIds(\Magento\Catalog\Model\Product $product): array
    {
        /** @var \Magento\ConfigurableProduct\Model\Product\Type\Configurable $typeInstance */
        $typeInstance = $product->getTypeInstance();
        $childIds = $typeInstance->getChildrenIds($product->getId());

        return array_merge($childIds[0], [$product->getId()]);
    }

    public function addReviewConfigurationDataToItems(\Magento\Catalog\Api\Data\ProductInterface $product, array &$items): array
    {
        foreach ($items as $review) {
            /** @var \Magento\Review\Model\Review $review */
            $review->setData('review_configuration_data', $this->getConfigurationData($product, $review->getEntityPkValue()));
        }

        return $items;
    }

    public function getConfigurationData(\Magento\Catalog\Model\Product $configurableProduct, int|string $simpleProductId): array
    {
        $configurableProductId = (int)$configurableProduct->getId();
        $simpleProductId = (int)$simpleProductId;

        if (!isset($this->configurationDataByProductId[$configurableProductId][$simpleProductId])) {
            $this->configurationDataByProductId[$configurableProductId][$simpleProductId] = $this->resolveConfigurationData($configurableProduct, $simpleProductId);
        }

        return $this->configurationDataByProductId[$configurableProductId][$simpleProductId];
    }

    protected function resolveConfigurationData(\Magento\Catalog\Model\Product $configurableProduct, int $simpleProductId): array
    {
        $configurations = [];
        $usedProducts = $configurableProduct->getTypeInstance()->getUsedProducts($configurableProduct);
        $simpleProduct = array_filter($usedProducts, function ($usedProduct) use ($simpleProductId) { //phpcs:ignore
            return (int)$usedProduct->getId() === (int)$simpleProductId;
        });

        if (empty($simpleProduct)) {
            return $configurations;
        }

        $simpleProduct = reset($simpleProduct);
        $configurableOptions = $configurableProduct->getTypeInstance()->getConfigurableOptions($configurableProduct);

        foreach ($configurableOptions as $attributeData) {
            foreach ($attributeData as $childAttribute) {
                if ($childAttribute['sku'] === $simpleProduct->getSku()) {
                    $configurations[$childAttribute['attribute_code']] = [
                        'label' => $childAttribute['super_attribute_label'],
                        'value' => $childAttribute['option_title']
                    ];
                }
            }
        }

        return $configurations;
    }
}

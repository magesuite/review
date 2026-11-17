<?php

declare(strict_types=1);

namespace MageSuite\Review\Controller\Adminhtml\AiProductReviewSummary;

class Generate extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Catalog::products';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory,
        protected \MageSuite\Review\Service\AiProductReviewSummary\Generator $generator,
        protected \MageSuite\Review\Service\AiProductReviewSummary\StoreIdsResolver $storeIdsResolver,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \Psr\Log\LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $productId = (int)$this->getRequest()->getParam('product_id');
        $storeId = (int)$this->getRequest()->getParam('store_id');
        $messages = [];
        $hasErrors = false;

        foreach ($this->storeIdsResolver->resolve($productId, $storeId) as $targetStoreId) {
            $storeName = $this->storeManager->getStore($targetStoreId)->getName();

            try {
                $summary = $this->generator->execute($productId, $targetStoreId);
                $messages[] = __('%1: summary generated from %2 reviews.', $storeName, $summary->getReviewCount());
            } catch (\Magento\Framework\Exception\LocalizedException $e) {
                $hasErrors = true;
                $this->logger->warning(
                    sprintf('AI product review summary was not generated: %s', $e->getMessage()),
                    ['product_id' => $productId, 'store_id' => $targetStoreId]
                );
                $messages[] = __('%1: %2', $storeName, $e->getMessage());
            } catch (\Throwable $e) {
                $hasErrors = true;
                $this->logger->error(
                    sprintf('AI product review summary generation failed: %s', $e->getMessage()),
                    ['exception' => $e]
                );
                $messages[] = __('%1: the summary could not be generated, see the log for details.', $storeName);
            }
        }

        if (empty($messages)) {
            $hasErrors = true;
            $messages[] = __('AI Product Review Summary is not enabled for any store view of this product.');
        }

        return $this->resultJsonFactory->create()->setData([
            'success' => !$hasErrors,
            'messages' => array_map('strval', $messages),
        ]);
    }
}

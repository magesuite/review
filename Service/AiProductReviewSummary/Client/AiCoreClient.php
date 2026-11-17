<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\AiProductReviewSummary\Client;

class AiCoreClient implements \MageSuite\Review\Api\AiProductReviewSummary\ClientInterface
{
    protected const OUTPUT_SCHEMA_NAME = 'ai_product_review_summary';

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\ClientPool $clientPool,
        protected \MageSuite\AiCore\Api\Data\RequestInterfaceFactory $requestFactory,
        protected \MageSuite\AiCore\Model\Request\ContentPartBuilder $contentPartBuilder,
        protected \MageSuite\Review\Helper\Configuration $configuration
    ) {
    }

    public function complete(string $systemPrompt, string $userPrompt): string
    {
        $client = $this->clientPool->getClient($this->configuration->getAiProductReviewSummaryProvider());
        $response = $client->send($this->buildRequest($systemPrompt, $userPrompt));

        $this->validateResponse($response);

        return $response->getText();
    }

    protected function buildRequest(string $systemPrompt, string $userPrompt): \MageSuite\AiCore\Api\Data\RequestInterface
    {
        return $this->requestFactory->create(['data' => [
            \MageSuite\AiCore\Api\Data\RequestInterface::SYSTEM_PROMPT => $systemPrompt,
            \MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [$this->contentPartBuilder->buildText($userPrompt)],
            \MageSuite\AiCore\Api\Data\RequestInterface::OUTPUT_SCHEMA => $this->getOutputSchema(),
            \MageSuite\AiCore\Api\Data\RequestInterface::OUTPUT_SCHEMA_NAME => self::OUTPUT_SCHEMA_NAME,
            \MageSuite\AiCore\Api\Data\RequestInterface::MODEL => $this->configuration->getAiProductReviewSummaryModel(),
            \MageSuite\AiCore\Api\Data\RequestInterface::MAX_TOKENS => $this->configuration->getAiProductReviewSummaryMaxTokens(),
            \MageSuite\AiCore\Api\Data\RequestInterface::TIMEOUT => $this->configuration->getAiProductReviewSummaryTimeout(),
            \MageSuite\AiCore\Api\Data\RequestInterface::OPTIONS => [
                \MageSuite\AiCore\Model\Client\Anthropic::OPTION_EFFORT => $this->configuration->getAiProductReviewSummaryEffort(),
                \MageSuite\AiCore\Model\Client\Anthropic::OPTION_REFUSAL_FALLBACK => true,
            ],
        ]]);
    }

    protected function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'verdict' => ['type' => 'string'],
                'pros' => $this->getItemListSchema(),
                'cons' => $this->getItemListSchema(),
            ],
            'required' => ['verdict', 'pros', 'cons'],
            'additionalProperties' => false,
        ];
    }

    protected function getItemListSchema(): array
    {
        return [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'title' => ['type' => 'string'],
                    'description' => ['type' => 'string'],
                ],
                'required' => ['title', 'description'],
                'additionalProperties' => false,
            ],
        ];
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function validateResponse(\MageSuite\AiCore\Model\Data\Response $response): void
    {
        if ($response->isRefused()) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The AI model refused to summarize the reviews.'));
        }

        if ($response->isTruncated()) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The AI response was truncated.'));
        }
    }
}

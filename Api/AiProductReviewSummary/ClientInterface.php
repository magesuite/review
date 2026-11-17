<?php

declare(strict_types=1);

namespace MageSuite\Review\Api\AiProductReviewSummary;

interface ClientInterface
{
    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function complete(string $systemPrompt, string $userPrompt): string;
}

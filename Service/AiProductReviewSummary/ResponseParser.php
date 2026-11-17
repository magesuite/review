<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\AiProductReviewSummary;

class ResponseParser
{
    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function parse(string $response): array
    {
        $response = trim((string)preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($response)));
        $data = json_decode($response, true);

        if (!is_array($data)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The AI response is not valid JSON.'));
        }

        $verdict = trim((string)($data['verdict'] ?? ''));
        $pros = $this->normalizeList($data['pros'] ?? []);
        $cons = $this->normalizeList($data['cons'] ?? []);

        if ($verdict === '' || mb_strlen($verdict) > PromptBuilder::VERDICT_MAX_LENGTH) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The AI response verdict must have between 1 and %1 characters.', PromptBuilder::VERDICT_MAX_LENGTH));
        }

        if (count($pros) < PromptBuilder::PROS_MIN || count($pros) > PromptBuilder::PROS_MAX) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The AI response must contain between %1 and %2 pros.', PromptBuilder::PROS_MIN, PromptBuilder::PROS_MAX));
        }

        if (count($cons) < PromptBuilder::CONS_MIN || count($cons) > PromptBuilder::CONS_MAX) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The AI response must contain between %1 and %2 cons.', PromptBuilder::CONS_MIN, PromptBuilder::CONS_MAX));
        }

        return ['verdict' => $verdict, 'pros' => $pros, 'cons' => $cons];
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function normalizeList(mixed $items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $item) {
            $title = is_array($item) ? trim((string)($item['title'] ?? '')) : '';
            $description = is_array($item) ? trim((string)($item['description'] ?? '')) : '';

            if ($title === '' || $description === '') {
                throw new \Magento\Framework\Exception\LocalizedException(__('Each pro and con in the AI response must have a title and a description.'));
            }

            if (mb_strlen($title) > PromptBuilder::ITEM_TITLE_MAX_LENGTH || mb_strlen($description) > PromptBuilder::ITEM_DESCRIPTION_MAX_LENGTH) {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('Pro and con titles may have at most %1 and descriptions at most %2 characters.', PromptBuilder::ITEM_TITLE_MAX_LENGTH, PromptBuilder::ITEM_DESCRIPTION_MAX_LENGTH)
                );
            }

            $normalized[] = ['title' => $title, 'description' => $description];
        }

        return $normalized;
    }
}

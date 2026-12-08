<?php

namespace App\Services\Assessment;

final class BodyAreaQuestion
{
    /** @return array{area: string, question: string, options: array<int, array{value: string, label: string}>}|null */
    public function forConcern(string $concern): ?array
    {
        $chest = preg_match('/\b(chest|breastbone|ribs?)\b/i', $concern) === 1;
        $head = preg_match('/\b(head|headache|skull|scalp)\b/i', $concern) === 1;

        if ($chest === $head) {
            return null;
        }

        if ($chest) {
            if (preg_match('/\b(left|right|centre|center|middle|both sides|all over)\b/i', $concern)) {
                return null;
            }

            return [
                'area' => 'chest',
                'question' => 'Which part of your chest is affected?',
                'options' => [
                    ['value' => 'LEFT', 'label' => 'Left side'],
                    ['value' => 'CENTER', 'label' => 'Centre'],
                    ['value' => 'RIGHT', 'label' => 'Right side'],
                    ['value' => 'WIDESPREAD', 'label' => 'Across the chest'],
                    ['value' => 'UNSURE', 'label' => 'Not sure'],
                ],
            ];
        }

        if (preg_match('/\b(front|forehead|back|top|left|right|both sides|all over)\b/i', $concern)) {
            return null;
        }

        return [
            'area' => 'head',
            'question' => 'Which part of your head is affected?',
            'options' => [
                ['value' => 'FRONT', 'label' => 'Front or forehead'],
                ['value' => 'BACK', 'label' => 'Back'],
                ['value' => 'TOP', 'label' => 'Top'],
                ['value' => 'LEFT', 'label' => 'Left side'],
                ['value' => 'RIGHT', 'label' => 'Right side'],
                ['value' => 'WIDESPREAD', 'label' => 'All over'],
                ['value' => 'UNSURE', 'label' => 'Not sure'],
            ],
        ];
    }

    public function label(string $area, string $value): ?string
    {
        $question = $this->forConcern($area);

        foreach ($question['options'] ?? [] as $option) {
            if ($option['value'] === $value) {
                return $option['label'];
            }
        }

        return null;
    }
}

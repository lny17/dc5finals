<?php

namespace App\Support;

use App\Models\Question;

class QuestionAnswerEvaluator
{
    public static function isCorrect(Question $question, mixed $answer): bool
    {
        if ($answer === null) {
            return false;
        }

        return match ($question->question_type) {
            'identification' => self::normalizeText($answer) !== ''
                && self::normalizeText($answer) === self::normalizeText($question->correct_text_answer),
            default => strtoupper(trim((string) $answer)) === strtoupper((string) $question->correct_answer),
        };
    }

    public static function displayCorrectAnswer(Question $question): string
    {
        return match ($question->question_type) {
            'identification' => (string) $question->correct_text_answer,
            'true_false', 'multiple_choice' => (string) ($question->answer_label ?? $question->correct_answer),
            default => (string) $question->correct_answer,
        };
    }

    public static function displayUserAnswer(Question $question, mixed $answer): ?string
    {
        if ($answer === null || $answer === '') {
            return null;
        }

        return match ($question->question_type) {
            'identification' => trim((string) $answer),
            'true_false', 'multiple_choice' => self::optionLabel($question, (string) $answer),
            default => (string) $answer,
        };
    }

    private static function optionLabel(Question $question, string $answer): string
    {
        $optionKey = 'option_' . strtolower(trim($answer));
        $optionValue = $question->{$optionKey} ?? null;

        if (!empty($optionValue)) {
            return strtoupper(trim($answer)) . '. ' . $optionValue;
        }

        return strtoupper(trim($answer));
    }

    private static function normalizeText(mixed $value): string
    {
        return strtolower(trim((string) $value));
    }
}

<?php

namespace App\Libraries;

/** The AI models a user can choose from. */
class AiModels
{
    public const ALL = [
        'gemini-4-hydrogen' => ['label' => 'Gemini 4 Hydrogen', 'provider' => 'google'],
        'gemini-helium'     => ['label' => 'Gemini Helium', 'provider' => 'google'],
        'gemini-3.8-flash'  => ['label' => 'Gemini 3.8 Flash', 'provider' => 'google'],
        'claude-opus-5-6'   => ['label' => 'Claude Opus 5.6', 'provider' => 'anthropic'],
    ];

    public const PROVIDERS = [
        'google' => [
            'label'   => 'Google AI, free tier',
            'key'     => 'GEMINI_API_KEY',
            'writer'  => GeminiWriter::class,
            'privacy' => 'On the free tier, Google may use what is sent to improve its products.',
        ],
        'anthropic' => [
            'label'   => 'Anthropic, paid per resume',
            'key'     => 'ANTHROPIC_API_KEY',
            'writer'  => ClaudeWriter::class,
            'privacy' => 'Each run is billed to the Anthropic account of this portal.',
        ],
    ];

    /** @return array{label: string, key: string, writer: class-string, privacy: string} */
    public static function provider(string $model): array
    {
        return self::PROVIDERS[self::ALL[$model]['provider']];
    }

    /** True when the key for this model is in .env. */
    public static function ready(string $model): bool
    {
        return isset(self::ALL[$model]) && (string) env(self::provider($model)['key']) !== '';
    }

    /** The model to preselect: the last one used if it still works, else the first that does. */
    public static function preselect(?string $last): ?string
    {
        foreach ([(string) $last, ...array_keys(self::ALL)] as $model) {
            if (self::ready($model)) {
                return $model;
            }
        }

        return null;
    }

    public static function label(string $model): string
    {
        return self::ALL[$model]['label'] ?? $model;
    }
}

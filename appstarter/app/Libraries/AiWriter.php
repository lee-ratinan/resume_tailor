<?php

namespace App\Libraries;

/** One AI provider. Sends the prompt and returns JSON that follows the schema. */
interface AiWriter
{
    /**
     * @param list<string> $parts the prompt, ordered from what rarely changes to what always does
     *
     * @return array{text: string, model: string, usage: array{input: int, cached: int, output: int}}
     *
     * @throws TailorException
     */
    public function write(string $model, string $system, array $parts, array $schema): array;
}

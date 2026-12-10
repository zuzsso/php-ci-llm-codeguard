<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Service;

use CodeGuard\Model\LlmModel\Type\ChatOutput\CodeOrientedChatOutput;
use CodeGuard\Model\LlmModel\Type\MessageDTOCollection;
use CodeGuard\Model\LlmModel\UseCase\LLMProviderInterface;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

final readonly class OllamaLocalServerLlm implements LLMProviderInterface
{
    public function __construct(
        private string $baseUrl = 'http://ollama:11434',
        private string $chatModel = 'qwen2.5-coder:3b'
    ) {
    }

    public function chatCompletion(
        MessageDTOCollection $messages,
        ?int $outputTemplateType = null
    ): array {
        $outputTemplate = $this->validateOutputTemplate($outputTemplateType);


        $payload = [
            'model' => $this->chatModel,
            'messages' => $messages->toDeepArray(),
            'stream' => false,
            'options' => [
                // Borderline deterministic temperature. We don't like
                // free thinkers in this corporation, now do we.
                'temperature' => 0.1,

                'seed' => 42,
                'num_ctx' => 4096 // Keeps KV cache small
            ],
        ];

        if ($outputTemplate !== null) {
            $payload['format'] = $outputTemplate;
        }

        try {
            $postFields = json_encode($payload, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException($e->getMessage(), $e->getCode(), $e);
        }

        $url = rtrim($this->baseUrl, '/') . '/api/chat';
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $postFields
        ]);

        $raw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException("Local Ollama HTTP request failed: $curlError");
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new RuntimeException("Local Ollama API returned HTTP $httpCode: $raw");
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException($e->getMessage(), $e->getCode(), $e);
        }

        if (!isset($decoded['message']['content'])) {
            throw new RuntimeException('Invalid chat completion response from local Ollama server.');
        }

        $stringContent = $decoded['message']['content'];
        try {
            return json_decode($stringContent, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException("Could not parse llm response: " . $e->getMessage(), $e->getCode(), $e);
        }
    }

    private function validateOutputTemplate(?int $outputTemplate): ?array
    {
        if ($outputTemplate === null) {
            return null;
        }

        if ($outputTemplate === CodeOrientedChatOutput::getTemplateId()) {
            return CodeOrientedChatOutput::convertToJsonSchemaArrayForLlm();
        }

        throw new InvalidArgumentException("Unrecognized output template ID: $outputTemplate");
    }
}

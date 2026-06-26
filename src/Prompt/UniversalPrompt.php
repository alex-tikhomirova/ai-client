<?php
/**
 * Ai Client
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Prompt;

use AlexTikhomirova\Ai\Response\AiResponse;
use InvalidArgumentException;

/**
 * Universal prompt implementation for the OpenAI Responses API.
 *
 * This class fits most application-level use cases: text generation,
 * JSON responses, and a foundation for image-generation payloads.
 */
final class UniversalPrompt implements PromptInterface
{
    private const OUTPUT_TEXT = 'text';
    private const OUTPUT_JSON = 'json';
    private const OUTPUT_IMAGE = 'image';

    /**
     * OpenAI model name.
     */
    private string $model;

    /**
     * System instruction for the model.
     */
    private string $instruction;

    /**
     * Input data that will be serialized into the prompt text.
     */
    private array $input;

    /**
     * Expected result type: text, json, or image.
     */
    private string $outputType;

    /**
     * Generation variability parameter.
     */
    private ?float $temperature;

    /**
     * Whether to use the web search tool.
     */
    private bool $useWebSearch;

    /**
     * Extra payload fields used to extend the default request.
     */
    private array $extraPayload;

    /**
     * @param string     $model        OpenAI model name.
     * @param string     $instruction  System instruction for the model.
     * @param array      $input        Prompt input data.
     * @param string     $outputType   Expected result type: text|json|image.
     * @param float|null $temperature  Generation variability.
     * @param bool       $useWebSearch Whether to use the web search tool.
     * @param array      $extraPayload Extra payload fields.
     *
     * @throws InvalidArgumentException If an unsupported {@code outputType} is provided.
     *
     * Example:
     * <code>
     * $prompt = new UniversalPrompt(
     *     'gpt-4o-mini',
     *     'Return JSON with a product description.',
     *     ['title' => 'Kettle', 'weight' => '1.2 kg'],
     *     'json',
     *     0.2
     * );
     * </code>
     */
    public function __construct(
        string $model,
        string $instruction,
        array $input,
        string $outputType = self::OUTPUT_TEXT,
        ?float $temperature = null,
        bool $useWebSearch = false,
        array $extraPayload = []
    ) {
        $this->model = $model;
        $this->instruction = trim($instruction);
        $this->input = $input;
        $this->outputType = $this->normalizeOutputType($outputType);
        $this->temperature = $temperature;
        $this->useWebSearch = $useWebSearch;
        $this->extraPayload = $extraPayload;
    }

    /**
     * Returns the expected result format.
     *
     * @return string
     *
     * Example:
     * <code>
     * $type = $prompt->outputType();
     * </code>
     */
    public function outputType(): string
    {
        return $this->outputType;
    }

    /**
     * Returns the default response class for this universal prompt.
     *
     * @return string|null
     *
     * Example:
     * <code>
     * $responseClass = $prompt->responseClass();
     * </code>
     */
    public function responseClass(): ?string
    {
        return AiResponse::class;
    }

    /**
     * Builds a payload for the OpenAI Responses API.
     *
     * If the prompt expects JSON, the payload automatically includes
     * a requirement to return a JSON object.
     *
     * @return array
     *
     * Example:
     * <code>
     * $payload = $prompt->toPayload();
     * </code>
     */
    public function toPayload(): array
    {
        $payload = [
            'model' => $this->model,
            // The Responses API accepts input as a string; keep a predictable structure.
            'input' => $this->buildUserPrompt(),
        ];

        if ($this->instruction !== '') {
            $payload['instructions'] = $this->instruction;
        }

        if ($this->temperature !== null) {
            $payload['temperature'] = $this->temperature;
        }

        if ($this->outputType === self::OUTPUT_JSON) {
            // Enable JSON mode so the response is easier to parse programmatically.
            $payload['text'] = [
                'format' => [
                    'type' => 'json_object',
                ],
            ];
        }

        if ($this->useWebSearch) {
            $payload['tools'] = [
                ['type' => 'web_search_preview'],
            ];
        }

        if (!empty($this->extraPayload)) {
            // Allow callers to add experimental OpenAI API fields.
            $payload = array_replace_recursive($payload, $this->extraPayload);
        }

        return $payload;
    }

    /**
     * Normalizes and validates the result type.
     *
     * @param string $outputType Result type from the constructor.
     *
     * @return string
     *
     * @throws InvalidArgumentException If the result type is not supported.
     */
    private function normalizeOutputType(string $outputType): string
    {
        $outputType = strtolower(trim($outputType));
        $allowed = [self::OUTPUT_TEXT, self::OUTPUT_JSON, self::OUTPUT_IMAGE];

        if (!in_array($outputType, $allowed, true)) {
            throw new InvalidArgumentException(
                'Unsupported output type. Allowed: text, json, image.'
            );
        }

        return $outputType;
    }

    /**
     * Builds the user-facing prompt section from the input data array.
     *
     * @return string
     */
    private function buildUserPrompt(): string
    {
        // Treat an empty field set as an object so the output is {}.
        $inputForJson = empty($this->input) ? (object) [] : $this->input;

        return "INPUT_DATA_JSON:\n" . json_encode(
            $inputForJson,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }
}

<?php
/**
 * Ai Client
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Response;

use AlexTikhomirova\Ai\Exception\AiRequestException;

/**
 * Default response object for the OpenAI Responses API.
 *
 * Wraps the raw response array and provides convenience methods
 * for reading text, JSON, id, model, and usage data.
 */
final class AiResponse implements ResponseInterface
{
    /**
     * Raw OpenAI API response array.
     */
    private array $data;

    /**
     * @param array $data Raw OpenAI API response as an array.
     *
     * Example:
     * <code>
     * $response = new \AlexTikhomirova\Ai\Response\AiResponse($rawData);
     * </code>
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Returns the full raw response without transformations.
     *
     * @return array
     *
     * Example:
     * <code>
     * $raw = $response->toArray();
     * </code>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Returns the first text block of type {@code output_text}.
     *
     * @return string
     *
     * @throws AiRequestException If the response does not contain a text block.
     *
     * Example:
     * <code>
     * $text = $response->getText();
     * </code>
     */
    public function getText(): string
    {
        $text = $this->findOutputText();

        if ($text === null) {
            throw new AiRequestException(
                'No output_text found in OpenAI response. Check the response format or model output.'
            );
        }

        return $text;
    }

    /**
     * Returns the response text decoded as a JSON object.
     *
     * @return array
     *
     * @throws AiRequestException If the text is missing or contains invalid JSON.
     *
     * Example:
     * <code>
     * $data = $response->getJson();
     * </code>
     */
    public function getJson(): array
    {
        $text = $this->getText();

        $decoded = json_decode($text, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new AiRequestException(
                'OpenAI response text is not valid JSON: ' . json_last_error_msg()
            );
        }

        return $decoded;
    }

    /**
     * Returns the OpenAI response id.
     *
     * @return string
     *
     * Example:
     * <code>
     * $id = $response->getId();
     * </code>
     */
    public function getId(): string
    {
        return (string) ($this->data['id'] ?? '');
    }

    /**
     * Returns the name of the model that generated the response.
     *
     * @return string
     *
     * Example:
     * <code>
     * $model = $response->getModel();
     * </code>
     */
    public function getModel(): string
    {
        return (string) ($this->data['model'] ?? '');
    }

    /**
     * Returns token usage statistics.
     *
     * @return array
     *
     * Example:
     * <code>
     * $usage = $response->getUsage();
     * </code>
     */
    public function getUsage(): array
    {
        return $this->data['usage'] ?? [];
    }

    /**
     * Finds the first text block in the {@code output[].content[]} structure.
     *
     * @return string|null
     */
    private function findOutputText(): ?string
    {
        foreach ($this->data['output'] ?? [] as $outputBlock) {
            foreach ($outputBlock['content'] ?? [] as $contentBlock) {
                if (($contentBlock['type'] ?? '') === 'output_text') {
                    return (string) $contentBlock['text'];
                }
            }
        }

        return null;
    }
}

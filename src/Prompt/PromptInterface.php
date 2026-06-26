<?php
/**
 * Ai Client
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Prompt;

/**
 * Contract for prompt objects.
 *
 * A prompt is responsible for building the OpenAI Responses API payload,
 * describing the expected result format, and optionally providing a custom
 * response class.
 */
interface PromptInterface
{
    /**
     * Builds a payload for the OpenAI Responses API ({@code /v1/responses}).
     *
     * @return array
     *
     * Example:
     * <code>
     * $payload = $prompt->toPayload();
     * </code>
     */
    public function toPayload(): array;

    /**
     * Returns the expected result format.
     *
     * Supported values in the current architecture: {@code text}, {@code json}, {@code image}.
     *
     * @return string
     *
     * Example:
     * <code>
     * if ($prompt->outputType() === 'json') {
     *     // ...
     * }
     * </code>
     */
    public function outputType(): string;

    /**
     * Returns the fully qualified response class name for this prompt.
     *
     * Return {@code null} to make the client use the default response class.
     *
     * @return string|null
     *
     * Example:
     * <code>
     * $class = $prompt->responseClass();
     * </code>
     */
    public function responseClass(): ?string;
}

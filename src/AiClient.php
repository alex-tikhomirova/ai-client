<?php

namespace AlexTikhomirova\Ai;

/**
 * High-level client for the OpenAI Responses API.
 *
 * The client accepts either a prompt object or a ready-made payload,
 * validates the minimal request structure, and delegates the request to a transport.
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */
final class AiClient
{
    /**
     * Transport layer responsible for HTTP requests, retries, and error handling.
     */
    private \AlexTikhomirova\Ai\Transport\TransportInterface $transport;

    /**
     * @param \AlexTikhomirova\Ai\Transport\TransportInterface $transport Transport used to send OpenAI API requests.
     *
     * Example:
     * <code>
     * $transport = new \AlexTikhomirova\Ai\Transport\GuzzleTransport('sk-...');
     * $client = new \AlexTikhomirova\Ai\AiClient($transport);
     * </code>
     */
    public function __construct(\AlexTikhomirova\Ai\Transport\TransportInterface $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Sends a request built from a prompt object and returns a response object.
     *
     * The response class can be provided by the prompt through
     * {@see \AlexTikhomirova\Ai\Prompt\PromptInterface::responseClass()}.
     * If the prompt does not provide one, {@see \AlexTikhomirova\Ai\Response\AiResponse} is used.
     *
     * @param \AlexTikhomirova\Ai\Prompt\PromptInterface $prompt Prompt object that can build the payload.
     *
     * @return \AlexTikhomirova\Ai\Response\ResponseInterface
     *
     * @throws \AlexTikhomirova\Ai\Exception\AiRequestException If the payload is invalid or the response class cannot be instantiated.
     *
     * Example:
     * <code>
     * $prompt = new \AlexTikhomirova\Ai\Prompt\UniversalPrompt(
     *     'gpt-4o-mini',
     *     'Return a short answer.',
     *     ['text' => 'Hello'],
     *     'text'
     * );
     *
     * $response = $client->respondPrompt($prompt);
     * </code>
     */
    public function respondPrompt(\AlexTikhomirova\Ai\Prompt\PromptInterface $prompt): \AlexTikhomirova\Ai\Response\ResponseInterface
    {
        $payload = $prompt->toPayload();
        $this->validatePayload($payload);

        // Get the raw response from the transport layer.
        $rawResponse = $this->transport->request('POST', '/v1/responses', $payload);

        // Create the response object requested by the prompt, or use the default AiResponse.
        $responseClass = $prompt->responseClass() ?: \AlexTikhomirova\Ai\Response\AiResponse::class;

        return $this->instantiateResponse($responseClass, $rawResponse);
    }

    /**
     * Sends a request from a ready-made payload and returns the default response object.
     *
     * @param array $payload Ready-made payload for the {@code /v1/responses} endpoint.
     *
     * @return \AlexTikhomirova\Ai\Response\AiResponse
     *
     * @throws \AlexTikhomirova\Ai\Exception\AiRequestException If required fields are missing from the payload.
     *
     * Example:
     * <code>
     * $response = $client->respondPayload([
     *     'model' => 'gpt-4o-mini',
     *     'input' => 'Write a short product description.'
     * ]);
     * </code>
     */
    public function respondPayload(array $payload): \AlexTikhomirova\Ai\Response\AiResponse
    {
        $this->validatePayload($payload);

        $rawResponse = $this->transport->request('POST', '/v1/responses', $payload);

        return new \AlexTikhomirova\Ai\Response\AiResponse($rawResponse);
    }

    /**
     * Executes a prompt and returns the response text directly.
     *
     * @param \AlexTikhomirova\Ai\Prompt\PromptInterface $prompt Prompt object expected to produce text.
     *
     * @return string
     *
     * @throws \AlexTikhomirova\Ai\Exception\AiRequestException If the response object does not support {@code getText()}.
     *
     * Example:
     * <code>
     * $text = $client->textFromPrompt($prompt);
     * </code>
     */
    public function textFromPrompt(\AlexTikhomirova\Ai\Prompt\PromptInterface $prompt): string
    {
        $response = $this->respondPrompt($prompt);

        if (!method_exists($response, 'getText')) {
            throw new \AlexTikhomirova\Ai\Exception\AiRequestException(
                'Response object does not implement getText() method.'
            );
        }

        return $response->getText();
    }

    /**
     * Executes a prompt and returns the response JSON object directly.
     *
     * @param \AlexTikhomirova\Ai\Prompt\PromptInterface $prompt Prompt object configured for a JSON response.
     *
     * @return array
     *
     * @throws \AlexTikhomirova\Ai\Exception\AiRequestException If the response object does not support {@code getJson()}.
     *
     * Example:
     * <code>
     * $data = $client->jsonFromPrompt($prompt);
     * </code>
     */
    public function jsonFromPrompt(\AlexTikhomirova\Ai\Prompt\PromptInterface $prompt): array
    {
        $response = $this->respondPrompt($prompt);

        if (!method_exists($response, 'getJson')) {
            throw new \AlexTikhomirova\Ai\Exception\AiRequestException(
                'Response object does not implement getJson() method.'
            );
        }

        return $response->getJson();
    }

    /**
     * Sends a request from a ready-made payload and returns the response text directly.
     *
     * @param array $payload Ready-made payload for the OpenAI Responses API.
     *
     * @return string
     *
     * @throws \AlexTikhomirova\Ai\Exception\AiRequestException If the response does not contain a text block.
     *
     * Example:
     * <code>
     * $text = $client->textFromPayload([
     *     'model' => 'gpt-4o-mini',
     *     'input' => 'Write a short product title.'
     * ]);
     * </code>
     */
    public function textFromPayload(array $payload): string
    {
        $response = $this->respondPayload($payload);

        return $response->getText();
    }

    /**
     * Sends a request from a ready-made payload and returns the JSON object directly.
     *
     * @param array $payload Ready-made payload for the OpenAI Responses API.
     *
     * @return array
     *
     * @throws \AlexTikhomirova\Ai\Exception\AiRequestException If the response text is not valid JSON.
     *
     * Example:
     * <code>
     * $data = $client->jsonFromPayload([
     *     'model' => 'gpt-4o-mini',
     *     'input' => 'Return JSON with title and description fields.',
     *     'text' => ['format' => ['type' => 'json_object']]
     * ]);
     * </code>
     */
    public function jsonFromPayload(array $payload): array
    {
        $response = $this->respondPayload($payload);

        return $response->getJson();
    }

    /**
     * Validates the minimal required payload fields.
     *
     * @param array $payload Payload to validate.
     *
     * @throws \AlexTikhomirova\Ai\Exception\AiRequestException If {@code model} or {@code input} is missing.
     */
    private function validatePayload(array $payload): void
    {
        if (empty($payload['model'])) {
            throw new \AlexTikhomirova\Ai\Exception\AiRequestException('Payload must contain "model" field.');
        }

        if (empty($payload['input'])) {
            throw new \AlexTikhomirova\Ai\Exception\AiRequestException('Payload must contain "input" field.');
        }
    }

    /**
     * Creates a response object by class name.
     *
     * @param string $className Fully qualified response class name.
     * @param array  $data      Raw OpenAI API response array.
     *
     * @return \AlexTikhomirova\Ai\Response\ResponseInterface
     *
     * @throws \AlexTikhomirova\Ai\Exception\AiRequestException If the class is missing, cannot be instantiated, or does not implement the response interface.
     */
    private function instantiateResponse(string $className, array $data): \AlexTikhomirova\Ai\Response\ResponseInterface
    {
        if (!class_exists($className)) {
            throw new \AlexTikhomirova\Ai\Exception\AiRequestException(
                sprintf('Response class "%s" does not exist.', $className)
            );
        }

        try {
            $response = new $className($data);
        } catch (\TypeError $e) {
            throw new \AlexTikhomirova\Ai\Exception\AiRequestException(
                sprintf('Cannot instantiate response class "%s": %s', $className, $e->getMessage()),
                0,
                $e
            );
        }

        if (!$response instanceof \AlexTikhomirova\Ai\Response\ResponseInterface) {
            throw new \AlexTikhomirova\Ai\Exception\AiRequestException(
                sprintf('Response class "%s" must implement ResponseInterface.', $className)
            );
        }

        return $response;
    }
}

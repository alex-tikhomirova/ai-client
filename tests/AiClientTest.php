<?php
/**
 * Ai Client Tests
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Tests;

use AlexTikhomirova\Ai\AiClient;
use AlexTikhomirova\Ai\Exception\AiRequestException;
use AlexTikhomirova\Ai\Prompt\PromptInterface;
use AlexTikhomirova\Ai\Response\AiResponse;
use AlexTikhomirova\Ai\Response\ResponseInterface;
use AlexTikhomirova\Ai\Transport\TransportInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AiClient.
 */
class AiClientTest extends TestCase
{
    /**
     * Builds a raw OpenAI Responses API response for tests.
     */
    private function buildRawResponse(string $text): array
    {
        return [
            'id' => 'resp_test_123',
            'model' => 'gpt-4o-mini',
            'output' => [
                [
                    'type' => 'message',
                    'role' => 'assistant',
                    'content' => [
                        ['type' => 'output_text', 'text' => $text],
                    ],
                ],
            ],
            'usage' => [
                'input_tokens' => 10,
                'output_tokens' => 5,
                'total_tokens' => 15,
            ],
        ];
    }

    public function testRespondPayloadReturnsAiResponse(): void
    {
        $payload = [
            'model' => 'gpt-4o-mini',
            'input' => 'Привет',
        ];

        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/responses', $payload)
            ->willReturn($this->buildRawResponse('Ответ'));

        $client = new AiClient($transport);
        $response = $client->respondPayload($payload);

        $this->assertInstanceOf(AiResponse::class, $response);
        $this->assertSame('Ответ', $response->getText());
    }

    public function testRespondPayloadThrowsWhenModelIsMissing(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $client = new AiClient($transport);

        $this->expectException(AiRequestException::class);
        $this->expectExceptionMessage('Payload must contain "model" field.');

        $client->respondPayload([
            'input' => 'Привет',
        ]);
    }

    public function testRespondPayloadThrowsWhenInputIsMissing(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $client = new AiClient($transport);

        $this->expectException(AiRequestException::class);
        $this->expectExceptionMessage('Payload must contain "input" field.');

        $client->respondPayload([
            'model' => 'gpt-4o-mini',
        ]);
    }

    public function testTextFromPayloadReturnsText(): void
    {
        $payload = [
            'model' => 'gpt-4o-mini',
            'input' => 'Сделай короткий ответ',
        ];

        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())
            ->method('request')
            ->willReturn($this->buildRawResponse('Короткий ответ'));

        $client = new AiClient($transport);

        $this->assertSame('Короткий ответ', $client->textFromPayload($payload));
    }

    public function testJsonFromPayloadReturnsArray(): void
    {
        $payload = [
            'model' => 'gpt-4o-mini',
            'input' => 'Верни JSON',
        ];

        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())
            ->method('request')
            ->willReturn($this->buildRawResponse('{"title":"Чайник","power":2200}'));

        $client = new AiClient($transport);

        $this->assertSame(
            ['title' => 'Чайник', 'power' => 2200],
            $client->jsonFromPayload($payload)
        );
    }

    public function testRespondPromptReturnsDefaultAiResponseWhenPromptDoesNotSpecifyResponseClass(): void
    {
        $payload = [
            'model' => 'gpt-4o-mini',
            'input' => 'Сделай описание',
        ];

        $prompt = $this->createMock(PromptInterface::class);
        $prompt->expects($this->once())
            ->method('toPayload')
            ->willReturn($payload);
        $prompt->expects($this->once())
            ->method('responseClass')
            ->willReturn(null);

        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/responses', $payload)
            ->willReturn($this->buildRawResponse('Описание'));

        $client = new AiClient($transport);
        $response = $client->respondPrompt($prompt);

        $this->assertInstanceOf(AiResponse::class, $response);
        $this->assertSame('Описание', $response->getText());
    }

    public function testRespondPromptUsesCustomResponseClass(): void
    {
        $payload = [
            'model' => 'gpt-4o-mini',
            'input' => 'Сделай описание',
        ];

        $prompt = $this->createMock(PromptInterface::class);
        $prompt->expects($this->once())
            ->method('toPayload')
            ->willReturn($payload);
        $prompt->expects($this->once())
            ->method('responseClass')
            ->willReturn(CustomTestResponse::class);

        $rawResponse = $this->buildRawResponse('Описание');

        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/responses', $payload)
            ->willReturn($rawResponse);

        $client = new AiClient($transport);
        $response = $client->respondPrompt($prompt);

        $this->assertInstanceOf(CustomTestResponse::class, $response);
        $this->assertSame($rawResponse, $response->toArray());
        $this->assertSame('Описание', $response->firstText());
    }

    public function testRespondPromptThrowsWhenResponseClassDoesNotExist(): void
    {
        $payload = [
            'model' => 'gpt-4o-mini',
            'input' => 'Сделай описание',
        ];

        $prompt = $this->createMock(PromptInterface::class);
        $prompt->method('toPayload')->willReturn($payload);
        $prompt->method('responseClass')->willReturn(__NAMESPACE__ . '\\MissingResponseClass');

        $transport = $this->createMock(TransportInterface::class);
        $transport->method('request')->willReturn($this->buildRawResponse('Описание'));

        $client = new AiClient($transport);

        $this->expectException(AiRequestException::class);
        $this->expectExceptionMessage('does not exist');

        $client->respondPrompt($prompt);
    }

    public function testRespondPromptThrowsWhenResponseClassDoesNotImplementInterface(): void
    {
        $payload = [
            'model' => 'gpt-4o-mini',
            'input' => 'Сделай описание',
        ];

        $prompt = $this->createMock(PromptInterface::class);
        $prompt->method('toPayload')->willReturn($payload);
        $prompt->method('responseClass')->willReturn(InvalidTestResponse::class);

        $transport = $this->createMock(TransportInterface::class);
        $transport->method('request')->willReturn($this->buildRawResponse('Описание'));

        $client = new AiClient($transport);

        $this->expectException(AiRequestException::class);
        $this->expectExceptionMessage('must implement ResponseInterface');

        $client->respondPrompt($prompt);
    }
}

/**
 * Helper custom response for testing the AiClient response factory.
 */
class CustomTestResponse implements ResponseInterface
{
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function firstText(): string
    {
        return (string) $this->data['output'][0]['content'][0]['text'];
    }
}

/**
 * Helper class without ResponseInterface, used for a negative test.
 */
class InvalidTestResponse
{
    public function __construct(array $data)
    {
    }
}


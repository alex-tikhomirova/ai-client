<?php
/**
 * Ai Client Tests
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */
namespace AlexTikhomirova\Ai\Tests\Response;
use AlexTikhomirova\Ai\Exception\AiRequestException;
use AlexTikhomirova\Ai\Response\AiResponse;
use PHPUnit\Framework\TestCase;
/**
 * Tests for AiResponse.
 */
class AiResponseTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helper methods
    // -----------------------------------------------------------------------
    private function buildRawResponse(string $text): array
    {
        return [
            'id'     => 'resp_abc123',
            'model'  => 'gpt-4o-mini',
            'output' => [
                [
                    'type'    => 'message',
                    'role'    => 'assistant',
                    'content' => [
                        ['type' => 'output_text', 'text' => $text],
                    ],
                ],
            ],
            'usage' => [
                'input_tokens'  => 10,
                'output_tokens' => 5,
                'total_tokens'  => 15,
            ],
        ];
    }
    // -----------------------------------------------------------------------
    // toArray()
    // -----------------------------------------------------------------------
    public function testToArrayReturnsRawData(): void
    {
        $data = $this->buildRawResponse('hello');
        $this->assertSame($data, (new AiResponse($data))->toArray());
    }
    // -----------------------------------------------------------------------
    // getText()
    // -----------------------------------------------------------------------
    public function testGetTextReturnsFirstOutputTextBlock(): void
    {
        $response = new AiResponse($this->buildRawResponse('Привет, мир!'));
        $this->assertSame('Привет, мир!', $response->getText());
    }
    public function testGetTextReturnsFirstWhenMultipleOutputTextBlocks(): void
    {
        $response = new AiResponse([
            'output' => [
                [
                    'content' => [
                        ['type' => 'output_text', 'text' => 'first'],
                        ['type' => 'output_text', 'text' => 'second'],
                    ],
                ],
            ],
        ]);
        $this->assertSame('first', $response->getText());
    }
    public function testGetTextSkipsNonOutputTextBlocks(): void
    {
        $response = new AiResponse([
            'output' => [
                [
                    'content' => [
                        ['type' => 'refusal',     'text' => 'skipped'],
                        ['type' => 'output_text', 'text' => 'found'],
                    ],
                ],
            ],
        ]);
        $this->assertSame('found', $response->getText());
    }
    public function testGetTextThrowsWhenOutputIsEmpty(): void
    {
        $this->expectException(AiRequestException::class);
        (new AiResponse([]))->getText();
    }
    public function testGetTextThrowsWhenNoOutputTextTypeInContent(): void
    {
        $this->expectException(AiRequestException::class);
        (new AiResponse([
            'output' => [
                ['content' => [['type' => 'refusal', 'text' => 'no']]],
            ],
        ]))->getText();
    }
    // -----------------------------------------------------------------------
    // getJson()
    // -----------------------------------------------------------------------
    public function testGetJsonReturnsDecodedArray(): void
    {
        $response = new AiResponse($this->buildRawResponse('{"title":"Чайник","weight":1200}'));
        $this->assertSame(['title' => 'Чайник', 'weight' => 1200], $response->getJson());
    }
    public function testGetJsonThrowsWhenTextIsNotValidJson(): void
    {
        $this->expectException(AiRequestException::class);
        (new AiResponse($this->buildRawResponse('это не JSON')))->getJson();
    }
    public function testGetJsonThrowsWhenTextIsJsonScalar(): void
    {
        $this->expectException(AiRequestException::class);
        (new AiResponse($this->buildRawResponse('"просто строка"')))->getJson();
    }
    // -----------------------------------------------------------------------
    // getId() / getModel() / getUsage()
    // -----------------------------------------------------------------------
    public function testGetIdReturnsIdField(): void
    {
        $this->assertSame('resp_xyz', (new AiResponse(['id' => 'resp_xyz']))->getId());
    }
    public function testGetIdReturnsEmptyStringWhenMissing(): void
    {
        $this->assertSame('', (new AiResponse([]))->getId());
    }
    public function testGetModelReturnsModelField(): void
    {
        $this->assertSame('gpt-4o-mini', (new AiResponse(['model' => 'gpt-4o-mini']))->getModel());
    }
    public function testGetModelReturnsEmptyStringWhenMissing(): void
    {
        $this->assertSame('', (new AiResponse([]))->getModel());
    }
    public function testGetUsageReturnsUsageArray(): void
    {
        $usage = ['input_tokens' => 10, 'output_tokens' => 5, 'total_tokens' => 15];
        $this->assertSame($usage, (new AiResponse(['usage' => $usage]))->getUsage());
    }
    public function testGetUsageReturnsEmptyArrayWhenMissing(): void
    {
        $this->assertSame([], (new AiResponse([]))->getUsage());
    }
}

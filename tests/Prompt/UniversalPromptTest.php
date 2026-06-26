<?php
/**
 * Ai Client Tests
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */
namespace AlexTikhomirova\Ai\Tests\Prompt;
use AlexTikhomirova\Ai\Prompt\UniversalPrompt;
use AlexTikhomirova\Ai\Response\AiResponse;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
/**
 * Tests for UniversalPrompt.
 */
class UniversalPromptTest extends TestCase
{
    // -----------------------------------------------------------------------
    // outputType()
    // -----------------------------------------------------------------------
    public function testOutputTypeReturnsText(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', 'inst', [], 'text');
        $this->assertSame('text', $p->outputType());
    }
    public function testOutputTypeReturnsJson(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', 'inst', [], 'json');
        $this->assertSame('json', $p->outputType());
    }
    public function testOutputTypeReturnsImage(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', 'inst', [], 'image');
        $this->assertSame('image', $p->outputType());
    }
    public function testConstructorThrowsOnInvalidOutputType(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new UniversalPrompt('gpt-4o-mini', 'inst', [], 'video');
    }
    public function testOutputTypeNormalizesCase(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', 'inst', [], 'JSON');
        $this->assertSame('json', $p->outputType());
    }
    // -----------------------------------------------------------------------
    // responseClass()
    // -----------------------------------------------------------------------
    public function testResponseClassReturnsAiResponseClassName(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', 'inst', []);
        $this->assertSame(AiResponse::class, $p->responseClass());
    }
    // -----------------------------------------------------------------------
    // toPayload() - basic structure
    // -----------------------------------------------------------------------
    public function testToPayloadContainsModelAndInput(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', 'inst', ['key' => 'val']);
        $payload = $p->toPayload();
        $this->assertSame('gpt-4o-mini', $payload['model']);
        $this->assertStringContainsString('INPUT_DATA_JSON:', $payload['input']);
        $this->assertStringContainsString('"key"', $payload['input']);
    }
    public function testToPayloadContainsInstructionsWhenSet(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '  Моя инструкция  ', []);
        $payload = $p->toPayload();
        $this->assertArrayHasKey('instructions', $payload);
        $this->assertSame('Моя инструкция', $payload['instructions']);
    }
    public function testToPayloadDoesNotContainInstructionsWhenEmpty(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', []);
        $payload = $p->toPayload();
        $this->assertArrayNotHasKey('instructions', $payload);
    }
    // -----------------------------------------------------------------------
    // toPayload() — temperature
    // -----------------------------------------------------------------------
    public function testToPayloadContainsTemperatureWhenSet(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', [], 'text', 0.3);
        $payload = $p->toPayload();
        $this->assertArrayHasKey('temperature', $payload);
        $this->assertSame(0.3, $payload['temperature']);
    }
    public function testToPayloadDoesNotContainTemperatureWhenNull(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', [], 'text', null);
        $payload = $p->toPayload();
        $this->assertArrayNotHasKey('temperature', $payload);
    }
    // -----------------------------------------------------------------------
    // toPayload() — json format
    // -----------------------------------------------------------------------
    public function testToPayloadContainsJsonFormatWhenOutputTypeIsJson(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', [], 'json');
        $payload = $p->toPayload();
        $this->assertArrayHasKey('text', $payload);
        $this->assertSame('json_object', $payload['text']['format']['type']);
    }
    public function testToPayloadDoesNotContainJsonFormatWhenOutputTypeIsText(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', [], 'text');
        $payload = $p->toPayload();
        $this->assertArrayNotHasKey('text', $payload);
    }
    // -----------------------------------------------------------------------
    // toPayload() — web search
    // -----------------------------------------------------------------------
    public function testToPayloadContainsWebSearchToolWhenEnabled(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', [], 'text', null, true);
        $payload = $p->toPayload();
        $this->assertArrayHasKey('tools', $payload);
        $this->assertSame('web_search_preview', $payload['tools'][0]['type']);
    }
    public function testToPayloadDoesNotContainToolsWhenWebSearchDisabled(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', [], 'text', null, false);
        $payload = $p->toPayload();
        $this->assertArrayNotHasKey('tools', $payload);
    }
    // -----------------------------------------------------------------------
    // toPayload() — extraPayload
    // -----------------------------------------------------------------------
    public function testToPayloadMergesExtraPayload(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', [], 'text', null, false, ['store' => true]);
        $payload = $p->toPayload();
        $this->assertTrue($payload['store']);
    }
    public function testExtraPayloadCanOverrideModel(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', [], 'text', null, false, ['model' => 'gpt-4o']);
        $payload = $p->toPayload();
        $this->assertSame('gpt-4o', $payload['model']);
    }
    // -----------------------------------------------------------------------
    // buildUserPrompt() - indirectly through toPayload()
    // -----------------------------------------------------------------------
    public function testInputArrayIsJsonEncodedInPayload(): void
    {
        $input = ['title' => 'Чайник', 'weight' => 1200];
        $p = new UniversalPrompt('gpt-4o-mini', '', $input);
        $payload = $p->toPayload();
        $this->assertStringContainsString('"title":"Чайник"', $payload['input']);
        $this->assertStringContainsString('"weight":1200',    $payload['input']);
    }
    public function testEmptyInputProducesEmptyJsonInPayload(): void
    {
        $p = new UniversalPrompt('gpt-4o-mini', '', []);
        $payload = $p->toPayload();
        $this->assertStringContainsString('INPUT_DATA_JSON:', $payload['input']);
        $this->assertStringContainsString('{}', $payload['input']);
    }
}

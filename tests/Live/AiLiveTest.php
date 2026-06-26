<?php
/**
 * Ai Client Tests
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Tests\Live;

use AlexTikhomirova\Ai\AiClient;
use AlexTikhomirova\Ai\Response\AiResponse;
use AlexTikhomirova\Ai\Transport\GuzzleTransport;
use PHPUnit\Framework\TestCase;

/**
 * Live smoke test for a real request to an OpenAI-compatible API.
 *
 * The test intentionally does not run without explicit environment variables,
 * so it does not fail in local environments or CI without secrets.
 */
class AiLiveTest extends TestCase
{
    /**
     * Verifies that the client can send a real request
     * and receive a valid response structure.
     *
     * @group live
     * @group external
     */
    public function testRealResponsesRequestReturnsText(): void
    {
        $apiKey = getenv('AI_CLIENT_API_KEY') ?: getenv('OPENAI_API_KEY');
        $baseUri = getenv('AI_CLIENT_BASE_URI') ?: getenv('OPENAI_BASE_URI');
        $model = getenv('AI_CLIENT_MODEL') ?: getenv('OPENAI_MODEL') ?: 'gpt-4o-mini';

        if (!$apiKey) {
            $this->markTestSkipped('Set AI_CLIENT_API_KEY (or OPENAI_API_KEY) to run live API test.');
        }

        if (!$baseUri) {
            $this->markTestSkipped('Set AI_CLIENT_BASE_URI (or OPENAI_BASE_URI) to run live API test.');
        }

        $transport = new GuzzleTransport($apiKey, $baseUri, 30.0);
        $client = new AiClient($transport);

        $response = $client->respondPayload([
            'model' => $model,
            'input' => 'Answer briefly: ok',
        ]);

        $this->assertInstanceOf(AiResponse::class, $response);
        $this->assertNotSame('', $response->getId(), 'Response id must not be empty.');
        $this->assertNotSame('', trim($response->getText()), 'Response text must not be empty.');
    }
}



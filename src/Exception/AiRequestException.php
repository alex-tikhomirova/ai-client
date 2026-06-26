<?php
/**
 * Ai Client
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Exception;

/**
 * Base package exception for AI API request errors.
 *
 * Used for all non-retryable errors: invalid payloads, unexpected response
 * formats, response mapping errors, and other fatal situations.
 */
class AiRequestException extends \RuntimeException
{

}

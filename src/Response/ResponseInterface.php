<?php
/**
 * Ai Client
 *
 * @copyright 2026 Alexandra Tikhomirova
 * @license MIT
 */

namespace AlexTikhomirova\Ai\Response;

/**
 * Base contract for package response objects.
 */
interface ResponseInterface
{
    /**
     * Returns the full raw API response as an array.
     *
     * @return array
     *
     * Example:
     * <code>
     * $raw = $response->toArray();
     * </code>
     */
    public function toArray(): array;
}

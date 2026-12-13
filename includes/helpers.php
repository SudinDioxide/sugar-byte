<?php
/**
 * Shared Output Escaping, Formatting, and Validation Helpers — Sugar Byte
 */

declare(strict_types=1);

/**
 * Escape HTML entities to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency in Malaysian Ringgit (RM).
 */
function format_price(float|int|string $amount): string
{
    return 'RM ' . number_format((float) $amount, 2);
}

/**
 * Safe HTTP redirect and exit.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Split comma-separated flavor/spice options into a clean array.
 *
 * @return string[]
 */
function parse_options(string $optionsCsv): array
{
    $parts = array_map('trim', explode(',', $optionsCsv));
    $parts = array_values(array_filter($parts, static fn(string $v): bool => $v !== ''));
    return $parts ?: ['Standard'];
}

/**
 * Extract optional price delta from an option label like "12-pc Box (+RM 6.00)".
 */
function option_price_delta(string $option): float
{
    if (preg_match('/\(\+\s*RM\s*([0-9]+(?:\.[0-9]{1,2})?)\)/i', $option, $matches)) {
        return (float) $matches[1];
    }
    return 0.0;
}

/**
 * Map order or feedback status to a CSS badge modifier class.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Pending', 'Open'           => 'badge-warning',
        'Preparing', 'In Progress'  => 'badge-info',
        'Ready', 'Completed', 'Resolved' => 'badge-success',
        'Cancelled'                 => 'badge-danger',
        default                     => 'badge-neutral',
    };
}

/**
 * Generate a unique readable order code (e.g., SB-2026-4821).
 */
function generate_order_code(): string
{
    return 'SB-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(2))) . random_int(10, 99);
}

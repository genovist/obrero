<?php

namespace App\Services;

/**
 * Spots messages that ask a worker for money. No real employer charges a
 * worker to get a job (illegal recruitment), so these get a warning.
 */
class ScamCheck
{
    private const PATTERNS = [
        '/\bfees?\b/i', '/\bdeposit/i', '/bayad\s*(muna|anay)/i', '/processing/i',
        '/reservation/i', '/placement/i', '/\bpadala\b.*(gcash|maya|pera)/i',
        '/(gcash|maya).*(send|padal|bayad)/i', '/(send|padal|bayad).*(gcash|maya)/i',
    ];

    public static function looksLikeFee(string $text): bool
    {
        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }
}

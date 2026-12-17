<?php
declare(strict_types=1);

/**
 * Tier helpers. A tier is [price, note] or [price, note, available].
 * Only an explicit `false` in the third slot marks a tier as sold out;
 * existing two-value tier entries stay available.
 */

function tier_available(array $tier): bool
{
    return ($tier[2] ?? true) !== false;
}

function event_tiers_sold_out(array $event): bool
{
    $tiers = $event['tiers'] ?? [];

    if ($tiers === []) {
        return false;
    }

    foreach ($tiers as $tier) {
        if (tier_available($tier)) {
            return false;
        }
    }

    return true;
}

/**
 * Cheapest available tier price, or the event's base price when no tier
 * is available (or the event has no tiers).
 */
function event_start_price(array $event): string
{
    $bestPrice = null;
    $bestValue = PHP_INT_MAX;

    foreach (($event['tiers'] ?? []) as $tier) {
        if (!tier_available($tier)) {
            continue;
        }

        $value = (int) preg_replace('/\D+/', '', (string) $tier[0]);

        if ($value < $bestValue) {
            $bestValue = $value;
            $bestPrice = (string) $tier[0];
        }
    }

    return $bestPrice ?? (string) ($event['price'] ?? '');
}

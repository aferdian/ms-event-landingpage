<?php
declare(strict_types=1);

require_once __DIR__ . '/tiers.php';

/**
 * Simple JSON-backed registration counters.
 *
 * File: data/registrations.json (ignored by Git)
 * Format: { "runwalk": 104, "yoga-naykilla": 3 }
 *
 * Counts are in participants (qty), not rows. A missing event key is seeded
 * from the event's `initial_registered` value (default 0).
 * Deleting the JSON resets counts to those seeds.
 */

function counter_store_path(): string
{
    return dirname(__DIR__) . '/data/registrations.json';
}

function event_capacity(array $event): ?int
{
    if (!array_key_exists('max_registrations', $event) || $event['max_registrations'] === null) {
        return null;
    }

    return max(0, (int) $event['max_registrations']);
}

function event_initial_registered(array $event): int
{
    return max(0, (int) ($event['initial_registered'] ?? 0));
}

function counter_decode(string $raw): array
{
    $decoded = json_decode($raw, true);

    if (!is_array($decoded)) {
        return [];
    }

    $counters = [];

    foreach ($decoded as $key => $count) {
        if (is_string($key) && is_numeric($count)) {
            $counters[$key] = max(0, (int) $count);
        }
    }

    return $counters;
}

function counter_encode(array $counters): string
{
    return json_encode($counters, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
}

/**
 * Read the stored count for display. Falls back to the event seed when the
 * key has not been written yet.
 */
function event_registered_count(array $event): int
{
    $path = counter_store_path();
    $key = (string) ($event['key'] ?? '');

    if ($key === '' || !is_file($path)) {
        return event_initial_registered($event);
    }

    $handle = @fopen($path, 'rb');

    if ($handle === false) {
        return event_initial_registered($event);
    }

    $raw = '';

    if (flock($handle, LOCK_SH)) {
        $raw = stream_get_contents($handle) ?: '';
        flock($handle, LOCK_UN);
    }

    fclose($handle);

    $counters = counter_decode($raw);

    return array_key_exists($key, $counters)
        ? $counters[$key]
        : event_initial_registered($event);
}

/**
 * Derived state for rendering and the client.
 *
 * @return array{status:string, capacity:?int, registered:int, remaining:?int, full:bool, sold_out:bool, open:bool}
 */
function event_state(array $event): array
{
    static $cache = [];

    $key = (string) ($event['key'] ?? '');

    if ($key !== '' && isset($cache[$key])) {
        return $cache[$key];
    }

    $status = (string) ($event['status'] ?? 'open');
    $capacity = event_capacity($event);
    $registered = event_registered_count($event);
    $remaining = $capacity !== null ? max(0, $capacity - $registered) : null;
    $full = $capacity !== null && $remaining <= 0;
    $soldOut = event_tiers_sold_out($event);

    $state = [
        'status'     => $status,
        'capacity'   => $capacity,
        'registered' => $registered,
        'remaining'  => $remaining,
        'full'       => $full,
        'sold_out'   => $soldOut,
        'open'       => $status === 'open' && !$full && !$soldOut,
    ];

    if ($key !== '') {
        $cache[$key] = $state;
    }

    return $state;
}

/**
 * Reserve slots before calling Apps Script. Increments the counter so
 * concurrent requests cannot oversell the quota.
 *
 * @throws RuntimeException when the store cannot be opened/locked
 * @return array{ok:bool, registered:int, capacity:?int, remaining:?int}
 */
function reserve_event_slots(array $event, int $qty): array
{
    $qty = max(1, $qty);
    $key = (string) ($event['key'] ?? '');

    if ($key === '') {
        throw new RuntimeException('Kunci acara tidak valid.');
    }

    $path = counter_store_path();
    $directory = dirname($path);

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder data tidak dapat dibuat.');
    }

    $handle = @fopen($path, 'c+');

    if ($handle === false) {
        throw new RuntimeException('Penyimpanan counter tidak dapat dibuka.');
    }

    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        throw new RuntimeException('Counter sedang dipakai. Coba lagi.');
    }

    $raw = stream_get_contents($handle) ?: '';
    $counters = counter_decode($raw);
    $registered = array_key_exists($key, $counters)
        ? $counters[$key]
        : event_initial_registered($event);
    $capacity = event_capacity($event);

    if ($capacity !== null && $registered + $qty > $capacity) {
        flock($handle, LOCK_UN);
        fclose($handle);

        return [
            'ok'         => false,
            'registered' => $registered,
            'capacity'   => $capacity,
            'remaining'  => max(0, $capacity - $registered),
        ];
    }

    $registered += $qty;
    $counters[$key] = $registered;

    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, counter_encode($counters));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    return [
        'ok'         => true,
        'registered' => $registered,
        'capacity'   => $capacity,
        'remaining'  => $capacity !== null ? max(0, $capacity - $registered) : null,
    ];
}

/**
 * Undo a reservation when the Apps Script call or upload fails.
 */
function release_event_slots(array $event, int $qty): void
{
    $qty = max(0, $qty);
    $key = (string) ($event['key'] ?? '');

    if ($qty === 0 || $key === '') {
        return;
    }

    $path = counter_store_path();

    if (!is_file($path)) {
        return;
    }

    $handle = @fopen($path, 'c+');

    if ($handle === false || !flock($handle, LOCK_EX)) {
        if ($handle !== false) {
            fclose($handle);
        }
        return;
    }

    $raw = stream_get_contents($handle) ?: '';
    $counters = counter_decode($raw);
    $registered = array_key_exists($key, $counters)
        ? $counters[$key]
        : event_initial_registered($event);

    $counters[$key] = max(0, $registered - $qty);

    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, counter_encode($counters));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
}

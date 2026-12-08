<?php
declare(strict_types=1);

/**
 * GET api/counters.php
 *
 * Public, read-only registration counters for the landing page.
 * Returns only counts/quotas — no names, phone numbers or payment data.
 *
 * Never cached: the page may be cached by the host/CDN, so the browser
 * refreshes these numbers via fetch() after load.
 */

require __DIR__ . '/../config.php';
require __DIR__ . '/../lib/counters.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('X-LiteSpeed-Cache-Control: no-cache');
header('X-Robots-Tag: noindex, nofollow');

$method = $_SERVER['REQUEST_METHOD'] ?? '';

if (!in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

// Make sure a just-written counter file is not served from PHP's stat cache.
clearstatcache(true, counter_store_path());

$events = [];

foreach ($EVENTS as $event) {
    $state = event_state($event);

    $events[$event['key']] = [
        'status'      => $state['status'],
        'capacity'    => $state['capacity'],
        'registered'  => $state['registered'],
        'remaining'   => $state['remaining'],
        'full'        => $state['full'],
    ];
}

$json = json_encode([
    'ok'           => true,
    'generated_at' => (new DateTimeImmutable('now', new DateTimeZone((string) $CONFIG['timezone'])))->format(DATE_ATOM),
    'events'       => $events,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

if ($method !== 'HEAD') {
    echo $json;
}

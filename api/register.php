<?php
declare(strict_types=1);

/* ==========================================================================
   POST api/register.php
   --------------------------------------------------------------------------
   Receives the registration dialog payload, validates it, then forwards it to
   the Google Apps Script Web App which writes it to the matching sheet.
   The shared token never reaches the browser.

   Request  : application/json, or multipart/form-data with `payment_proof`
   Response : { ok: true, registration_id, sheet, wa_url }
              { ok: false, error, message, wa_url? }
   ========================================================================== */

require __DIR__ . '/../config.php';
require __DIR__ . '/../lib/counters.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

/**
 * Send a JSON response and stop.
 */
function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * WhatsApp fallback URL, used when the sheet is unreachable.
 */
function wa_fallback(array $config, ?array $event, array $form = [], ?string $code = null): string
{
    $digits = preg_replace('/\D+/', '', (string) $config['whatsapp']) ?? '';
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }

    $bankName = trim((string) ($config['payment_bank'] ?? ''));
    $bankAccount = trim((string) ($config['payment_account'] ?? ''));
    $bankHolder = trim((string) ($config['payment_holder'] ?? ''));

    $lines = ['Halo Admin Malang Strudel Carnival 12 👋', ''];

    if ($code !== null) {
        $lines[] = 'Saya sudah mengirim pendaftaran dengan kode ' . $code . '.';
    } elseif ($event !== null) {
        $lines[] = 'Saya ingin mendaftar acara:';
        $lines[] = '• ' . $event['title'];
        $lines[] = '• Tanggal: ' . $event['date'];

        if ($bankAccount !== '') {
            $transferLine = trim($bankName . ' ' . $bankAccount);

            if ($bankHolder !== '') {
                $transferLine .= ' a/n ' . $bankHolder;
            }

            $lines[] = '• Transfer: ' . $transferLine;
        }
    } else {
        $lines[] = 'Saya ingin mendaftar Malang Strudel Carnival 12.';
    }

    $lines[] = '';

    if (($form['name'] ?? '') !== '') {
        $lines[] = 'Nama: ' . $form['name'];
    }
    if (($form['phone'] ?? '') !== '') {
        $lines[] = 'WhatsApp: ' . $form['phone'];
    }
    if (($form['email'] ?? '') !== '') {
        $lines[] = 'Email: ' . $form['email'];
    }
    if (($form['qty'] ?? '') !== '') {
        $lines[] = 'Jumlah peserta: ' . $form['qty'];
    }
    if (($form['ticket'] ?? '') !== '') {
        $lines[] = 'Paket: ' . $form['ticket'];
    }
    if (($form['notes'] ?? '') !== '') {
        $lines[] = 'Keterangan: ' . $form['notes'];
    }
    if (($form['referral'] ?? '') !== '') {
        $referralLabel = $form['referral'];

        if (($form['referral_name'] ?? '') !== '') {
            $referralLabel = $form['referral_name'] . ' (' . $form['referral'] . ')';
        }

        $lines[] = 'Referral: ' . $referralLabel;
    }
    if (($form['payment_proof'] ?? '') !== '') {
        $lines[] = 'Bukti transfer: ' . $form['payment_proof'];
    }

    return 'https://wa.me/' . $digits . '?text=' . rawurlencode(implode("\n", $lines));
}

/**
 * POST a JSON body. Uses cURL when available, stream wrappers otherwise.
 *
 * @return array{status:int, body:string, error:?string}
 */
function post_json(string $url, array $payload): array
{
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $headers = ['Content-Type: application/json', 'Accept: application/json'];

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $json,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'MSCarnival12/1.0',
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch) ?: null;
        curl_close($ch);

        if ($body === false) {
            return ['status' => 0, 'body' => '', 'error' => $error ?? 'curl failed'];
        }

        return ['status' => $status, 'body' => (string) $body, 'error' => null];
    }

    $context = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => implode("\r\n", $headers),
            'content'       => $json,
            'timeout'       => 20,
            'ignore_errors' => true,
            'user_agent'    => 'MSCarnival12/1.0',
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);

    $body = @file_get_contents($url, false, $context);
    $status = 0;

    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $matches)) {
                $status = (int) $matches[1];
            }
        }
    }

    return [
        'status' => $status,
        'body'   => $body === false ? '' : (string) $body,
        'error'  => $body === false ? 'request failed' : null,
    ];
}

/**
 * Public origin of the site, used to build upload links for Google Sheets.
 * Override with `public_base_url` in config.php when behind a proxy/CDN.
 */
function public_base_url(array $config): string
{
    $configured = trim((string) ($config['public_base_url'] ?? ''));

    if ($configured !== '') {
        return rtrim($configured, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/api/register.php'));
    $basePath = rtrim(dirname(dirname($script)), '/');

    return ($https ? 'https' : 'http') . '://' . $host . $basePath;
}

/**
 * Validate and store an uploaded payment proof.
 * Returns the public URL that is written to Google Sheets.
 *
 * @throws RuntimeException with a user-safe Indonesian message
 */
function store_payment_proof(array $file, string $registrationId, array $config): string
{
    if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Bukti transfer gagal diunggah. Coba pilih ulang file.');
    }

    if ((int) ($file['size'] ?? 0) > 6 * 1024 * 1024) {
        throw new RuntimeException('Ukuran bukti transfer maksimal 6 MB.');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');

    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('File bukti transfer tidak valid.');
    }

    $info = @getimagesize($tmp);
    $types = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    if ($info === false || !isset($types[$info[2]])) {
        throw new RuntimeException('Bukti transfer harus berupa gambar JPG, PNG, atau WebP.');
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmp) : '';

        if ($finfo) {
            finfo_close($finfo);
        }

        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new RuntimeException('Bukti transfer harus berupa gambar JPG, PNG, atau WebP.');
        }
    }

    $directory = dirname(__DIR__) . '/uploads';

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder uploads belum siap. Hubungi admin.');
    }

    $base = strtolower(preg_replace('/[^a-z0-9-]/i', '', $registrationId) ?? 'bukti');
    $filename = $base . '-' . bin2hex(random_bytes(4)) . '.' . $types[$info[2]];
    $destination = $directory . '/' . $filename;

    if (!move_uploaded_file($tmp, $destination)) {
        throw new RuntimeException('Bukti transfer gagal disimpan. Silakan coba lagi.');
    }

    @chmod($destination, 0644);

    return public_base_url($config) . '/uploads/' . $filename;
}

/* --------------------------------------------------------------------------
   Guard: method, size, payload format (JSON or multipart with a file)
   -------------------------------------------------------------------------- */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'error' => 'method_not_allowed', 'message' => 'Gunakan metode POST.']);
}

$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

if (str_contains($contentType, 'multipart/form-data')) {
    $data = $_POST;
} else {
    $raw = file_get_contents('php://input');

    if ($raw === false || strlen($raw) > 20000) {
        respond(413, ['ok' => false, 'error' => 'payload_too_large', 'message' => 'Data terlalu besar.']);
    }

    $data = json_decode($raw, true);

    if (!is_array($data)) {
        respond(400, ['ok' => false, 'error' => 'invalid_json', 'message' => 'Format data tidak valid.']);
    }
}

/* --------------------------------------------------------------------------
   Validate
   -------------------------------------------------------------------------- */

$eventKey = trim((string) ($data['event'] ?? ''));
$event = null;

foreach ($EVENTS as $candidate) {
    if ($candidate['key'] === $eventKey) {
        $event = $candidate;
        break;
    }
}

if ($event === null) {
    respond(422, ['ok' => false, 'error' => 'invalid_event', 'message' => 'Acara tidak ditemukan.']);
}

$eventStatus = $event['status'] ?? 'open';

if ($eventStatus !== 'open') {
    respond(403, [
        'ok'      => false,
        'error'   => 'registration_closed',
        'message' => $eventStatus === 'soon'
            ? 'Pendaftaran untuk acara ini belum dibuka.'
            : 'Pendaftaran untuk acara ini sudah ditutup.',
    ]);
}

if (event_tiers_sold_out($event)) {
    respond(403, [
        'ok'      => false,
        'error'   => 'tickets_sold_out',
        'message' => 'Tiket untuk acara ini sudah habis.',
    ]);
}

$name = trim(strip_tags((string) ($data['name'] ?? '')));
$name = preg_replace('/\s+/u', ' ', $name) ?? '';
$name = mb_substr($name, 0, 100);

if (mb_strlen($name) < 2) {
    respond(422, ['ok' => false, 'error' => 'invalid_name', 'message' => 'Nama minimal 2 karakter.']);
}

$phoneRaw = trim((string) ($data['phone'] ?? ''));
$phoneDigits = preg_replace('/\D+/', '', $phoneRaw) ?? '';

if (str_starts_with($phoneDigits, '62')) {
    $phoneDigits = '0' . substr($phoneDigits, 2);
} elseif (str_starts_with($phoneDigits, '8')) {
    $phoneDigits = '0' . $phoneDigits;
}

if (strlen($phoneDigits) < 9 || strlen($phoneDigits) > 15) {
    respond(422, ['ok' => false, 'error' => 'invalid_phone', 'message' => 'Nomor WhatsApp tidak valid.']);
}

$phone = $phoneDigits;

$email = trim((string) ($data['email'] ?? ''));
if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120)) {
    respond(422, ['ok' => false, 'error' => 'invalid_email', 'message' => 'Format email tidak valid.']);
}

$maxQty = max(1, (int) ($event['max_peserta'] ?? $CONFIG['max_peserta'] ?? 10));
$qty = (int) ($data['qty'] ?? 1);

if ($qty < 1 || $qty > $maxQty) {
    respond(422, [
        'ok'      => false,
        'error'   => 'invalid_qty',
        'message' => $maxQty === 1
            ? 'Jumlah peserta tidak valid.'
            : 'Jumlah peserta harus antara 1 dan ' . $maxQty . '.',
    ]);
}

$ticket = '';
$ticketPriceValue = '';

if ($event['tiers'] !== []) {
    $requested = trim((string) ($data['ticket'] ?? ''));
    $matchedTier = null;

    foreach ($event['tiers'] as $tier) {
        if ($tier[0] === $requested) {
            $matchedTier = $tier;
            break;
        }
    }

    if ($matchedTier === null) {
        respond(422, ['ok' => false, 'error' => 'invalid_ticket', 'message' => 'Pilihan paket tidak valid.']);
    }

    if (!tier_available($matchedTier)) {
        respond(422, [
            'ok'      => false,
            'error'   => 'ticket_sold_out',
            'message' => 'Pilihan paket ini sedang habis.',
        ]);
    }

    $ticketPriceValue = $matchedTier[0];
    $ticket = $matchedTier[0] . ' — ' . $matchedTier[1];
}

$notes = trim(strip_tags((string) ($data['notes'] ?? '')));
$notes = mb_substr($notes, 0, 500);

$arrivalDates = $event['arrival_dates'] ?? [];

if ($arrivalDates !== []) {
    $requestedArrival = trim((string) ($data['arrival_date'] ?? ''));

    if (!isset($arrivalDates[$requestedArrival])) {
        respond(422, [
            'ok'      => false,
            'error'   => 'invalid_arrival_date',
            'message' => 'Pilih tanggal kedatangan.',
        ]);
    }

    $arrivalLabel = $arrivalDates[$requestedArrival];
    $notes = 'Tanggal kedatangan: ' . $arrivalLabel . ($notes !== '' ? "\n" . $notes : '');
    $notes = mb_substr($notes, 0, 500);
}

if (isset($event['max_companions'])) {
    $maxCompanions = max(1, (int) $event['max_companions']);
    $companions = (int) ($data['companions'] ?? 1);

    if ($companions < 1 || $companions > $maxCompanions) {
        respond(422, [
            'ok'      => false,
            'error'   => 'invalid_companions',
            'message' => 'Jumlah pendamping harus antara 1 dan ' . $maxCompanions . '.',
        ]);
    }

    $freeCompanionsPerParticipant = max(0, (int) ($event['free_companions'] ?? 1));
    $freeCompanions = $qty * $freeCompanionsPerParticipant;
    $companionFee = max(0, (int) ($event['companion_fee'] ?? 0));
    $extraCompanions = max(0, $companions - $freeCompanions);
    $packagePriceText = $ticketPriceValue !== '' ? $ticketPriceValue : (string) ($event['price'] ?? '');
    $packagePrice = (int) preg_replace('/\D/', '', $packagePriceText);
    $totalPayment = ($packagePrice * $qty) + ($extraCompanions * $companionFee);

    $companionSummary = 'Pendamping: ' . $companions . ' (' . $extraCompanions . ' berbayar) · Total: Rp'
        . number_format($totalPayment, 0, ',', '.');

    $notes = $companionSummary . ($notes !== '' ? "\n" . $notes : '');
    $notes = mb_substr($notes, 0, 500);
}

if (($data['consent'] ?? false) !== true && (string) ($data['consent'] ?? '') !== '1') {
    respond(422, ['ok' => false, 'error' => 'consent_required', 'message' => 'Mohon setujui penggunaan data untuk pendaftaran.']);
}

$honeypot = trim((string) ($data['website'] ?? ''));
if ($honeypot !== '') {
    respond(422, ['ok' => false, 'error' => 'invalid_submission', 'message' => 'Pendaftaran tidak dapat diproses.']);
}

$referralCode = '';
$referralName = '';

if (!empty($event['referral_enabled'])) {
    $referrals = [];

    foreach (($event['referrals'] ?? []) as $code => $referralDisplayName) {
        $normalizedCode = strtoupper(trim((string) $code));

        if ($normalizedCode !== '') {
            $referrals[$normalizedCode] = (string) $referralDisplayName;
        }
    }

    $requestedReferral = strtoupper(trim((string) ($data['referral'] ?? '')));

    if ($requestedReferral !== '') {
        if (!isset($referrals[$requestedReferral])) {
            respond(422, [
                'ok'      => false,
                'error'   => 'invalid_referral',
                'message' => 'Kode referral tidak valid.',
            ]);
        }

        $referralCode = $requestedReferral;
        $referralName = $referrals[$requestedReferral];
    }
}

$proofFile = $_FILES['payment_proof'] ?? null;
$hasProof = is_array($proofFile)
    && (int) ($proofFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($hasProof) {
    $uploadError = (int) ($proofFile['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadError !== UPLOAD_ERR_OK) {
        $uploadMessages = [
            UPLOAD_ERR_INI_SIZE   => 'Ukuran bukti transfer melebihi batas server.',
            UPLOAD_ERR_FORM_SIZE  => 'Ukuran bukti transfer terlalu besar.',
            UPLOAD_ERR_PARTIAL    => 'Bukti transfer hanya terunggah sebagian. Coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server gagal menyimpan bukti transfer.',
            UPLOAD_ERR_EXTENSION  => 'Unggahan bukti transfer dihentikan oleh server.',
        ];

        respond(422, [
            'ok'      => false,
            'error'   => 'proof_upload_failed',
            'message' => $uploadMessages[$uploadError] ?? 'Bukti transfer gagal diunggah. Coba lagi.',
        ]);
    }
}

/* --------------------------------------------------------------------------
   Send to Google Sheets
   -------------------------------------------------------------------------- */

$form = [
    'name'   => $name,
    'phone'  => $phone,
    'email'  => $email,
    'qty'    => $qty,
    'ticket' => $ticket,
    'notes'  => $notes,
    'referral' => $referralCode,
    'referral_name' => $referralName,
];

$webhook = trim((string) $CONFIG['sheets_webhook_url']);
$token = trim((string) $CONFIG['sheets_token']);

if ($webhook === '' || $token === '') {
    respond(503, [
        'ok'      => false,
        'error'   => 'not_configured',
        'message' => 'Form Google Sheets belum terhubung. Silakan lanjutkan pendaftaran lewat WhatsApp.',
        'wa_url'  => wa_fallback($CONFIG, $event, $form),
    ]);
}

$timezone = new DateTimeZone((string) $CONFIG['timezone']);
$now = new DateTimeImmutable('now', $timezone);

$registrationId = 'MSC12-'
    . strtoupper(substr(preg_replace('/[^a-z]/i', '', $event['key']) ?? 'EV', 0, 5))
    . '-' . $now->format('Ymd')
    . '-' . strtoupper(bin2hex(random_bytes(3)));

try {
    $reservation = reserve_event_slots($event, $qty);
} catch (RuntimeException $exception) {
    error_log('Carnival 12 counter error: ' . $exception->getMessage());

    respond(503, [
        'ok'      => false,
        'error'   => 'counter_unavailable',
        'message' => 'Counter pendaftaran sedang tidak tersedia. Silakan coba lagi atau hubungi admin.',
    ]);
}

if (!$reservation['ok']) {
    $remaining = (int) $reservation['remaining'];

    respond(409, [
        'ok'         => false,
        'error'      => 'quota_full',
        'message'    => $remaining > 0
            ? 'Sisa kuota hanya ' . $remaining . ' peserta.'
            : 'Kuota pendaftaran untuk acara ini sudah penuh.',
        'remaining'  => $remaining,
        'registered' => (int) $reservation['registered'],
        'capacity'   => $reservation['capacity'],
    ]);
}

$proofUrl = '';

if ($hasProof) {
    try {
        $proofUrl = store_payment_proof($proofFile, $registrationId, $CONFIG);
    } catch (RuntimeException $exception) {
        release_event_slots($event, $qty);

        respond(422, [
            'ok'      => false,
            'error'   => 'invalid_proof',
            'message' => $exception->getMessage(),
        ]);
    }
}

$form['payment_proof'] = $proofUrl;

$payload = [
    'token'           => $token,
    'registration_id' => $registrationId,
    'event'           => $event['key'],
    'event_title'     => $event['title'],
    'name'            => $name,
    'phone'           => $phone,
    'email'           => $email,
    'qty'             => $qty,
    'ticket'          => $ticket,
    'notes'           => $notes,
    'referral'        => $referralCode,
    'payment_proof'   => $proofUrl,
    'max_qty'         => $maxQty,
    'consent'         => true,
    'submitted_at'    => $now->format('Y-m-d H:i:s'),
    'source'          => mb_substr(trim(strip_tags((string) ($data['source'] ?? ''))), 0, 255),
    'user_agent'      => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
];

$result = post_json($webhook, $payload);
$decoded = json_decode($result['body'], true);

if ($result['error'] !== null || !is_array($decoded) || ($decoded['ok'] ?? false) !== true) {
    $upstreamError = is_array($decoded) ? ($decoded['error'] ?? null) : null;

    release_event_slots($event, $qty);

    error_log(
        'Carnival 12 registration failed: upstream_status=' . $result['status']
        . ' upstream_error=' . ($upstreamError ?? $result['error'] ?? 'invalid_response')
    );

    respond(502, [
        'ok'              => false,
        'error'           => 'sheet_unavailable',
        'message'         => 'Pendaftaran belum bisa disimpan. Silakan coba lagi atau lanjutkan lewat WhatsApp.',
        'detail'          => $upstreamError,
        'upstream_status' => $result['status'],
        'wa_url'          => wa_fallback($CONFIG, $event, $form, $registrationId),
    ]);
}

respond(200, [
    'ok'              => true,
    'registration_id' => (string) ($decoded['registration_id'] ?? $registrationId),
    'sheet'           => (string) ($decoded['sheet'] ?? $event['title']),
    'registered'      => (int) $reservation['registered'],
    'remaining'       => $reservation['remaining'] !== null ? (int) $reservation['remaining'] : null,
    'capacity'        => $reservation['capacity'],
    'wa_url'          => wa_fallback($CONFIG, $event, $form, (string) ($decoded['registration_id'] ?? $registrationId)),
]);

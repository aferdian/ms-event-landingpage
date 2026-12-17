<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/lib/counters.php';

$defaultMax = max(1, (int) ($CONFIG['max_peserta'] ?? 10));
$cssVersion = @filemtime(__DIR__ . '/assets/style.css') ?: time();
$jsVersion = @filemtime(__DIR__ . '/assets/app.js') ?: time();

$MEDIA_PARTNERS = [
    'Amazing Malang',
    'MAS FM',
    'Kalimaya Bhaskara FM',
    'Kosmonita',
    'Malang Posco Media',
    'Sekitar Malang Raya.id',
    'Disway Malang',
    'Tidar Sakti',
    'RRI Malang',
    'Cari Kost Malang',
];

$FAQS = [
    [
        'q' => 'Bagaimana cara mengikuti Malang Strudel Carnival 12',
        'a' => 'Pilih acara yang ingin kamu ikuti, lalu tekan tombol Daftar Sekarang. Isi nama, nomor WhatsApp, jumlah peserta, dan pilihan paket bila ada. Transfer sesuai HTM ke '
            . $CONFIG['payment_bank'] . ' ' . $CONFIG['payment_account']
            . ' a/n ' . $CONFIG['payment_holder']
            . ', unggah bukti transfer bila sudah membayar, lalu kirim formulir. Admin akan mengonfirmasi kuota lewat WhatsApp.',
    ],
    [
        'q' => 'Berapa harga tiket setiap acara?',
        'a' => 'Yoga Naykilla Rp100.000, Parfumery Workshop Rp50.000, Runwalk Carnival Rp35.000, Little Farmer Week 2 mulai Rp35.000 (paket kaos Rp85.000), Lomba Mewarnai Rp45.000, dan Little Science Rp35.000. Art Exhibition dan Mini Play Fest masih berstatus "Menyusul" — ikuti Instagram @malangstrudelcarnival untuk update terbaru.',
    ],
    [
        'q' => 'Apa saja benefit yang saya dapatkan?',
        'a' => 'Runwalk Carnival mendapat free T-shirt dan voucher senilai jutaan rupiah. Little Farmer Week 2 mendapat free voucher ratusan ribu rupiah, ditambah kaos Little Farmer untuk paket Rp85.000. Lomba Mewarnai mendapat 1 Saltbread, 1 Susu Jabmilk, dan free entrance Little Farmer Week 2. Little Science mencakup aktivitas Science Explore dan Science Lab. Benefit acara lain mengikuti keterangan masing-masing acara.',
    ],
    [
        'q' => 'Di mana lokasi acaranya?',
        'a' => 'Acara berlangsung di beberapa lokasi Malang Strudel: Semeru, The Green Dome, Playland KM 84B, dan Malang Strudel & Farm Mojorejo. Lokasi tiap acara tercantum pada kartu acara dan bisa langsung dibuka di Google Maps.',
    ],
    [
        'q' => 'Apakah acara ini ramah untuk anak-anak?',
        'a' => 'Ya. Parfumery Workshop, Mini Play Fest, Little Farmer Week 2, Lomba Mewarnai, dan Little Science dirancang untuk anak-anak. Anak tetap harus didampingi orang tua atau wali selama acara berlangsung.',
    ],
    [
        'q' => 'Apakah tiket bisa dibatalkan atau dipindahkan?',
        'a' => 'Ketentuan pembatalan, refund, dan pemindahan tiket dikonfirmasi langsung oleh admin saat pendaftaran. Untuk Runwalk Carnival, kuota terbatas sehingga disarankan mendaftar lebih awal.',
    ],
];

/* --------------------------------------------------------------------------
   Helpers
   -------------------------------------------------------------------------- */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function wa_digits(): string
{
    global $CONFIG;
    $digits = preg_replace('/\D+/', '', $CONFIG['whatsapp']) ?? '';

    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }

    return $digits;
}

/**
 * Single source of truth for every registration link on the page.
 *
 * In 'form' mode this returns the WhatsApp link on purpose: it is the
 * graceful fallback when JavaScript is unavailable. The click is upgraded
 * to an in-page dialog by assets/app.js (see register_link_attrs()).
 */
function register_url(array $event = []): string
{
    global $CONFIG;

    if ($CONFIG['registration_mode'] === 'external') {
        $base = (string) $CONFIG['external_url'];

        if ($base === '' || $base === '#') {
            return '#daftar';
        }

        if ($event === []) {
            return $base;
        }

        return $base . (str_contains($base, '?') ? '&' : '?') . 'event=' . rawurlencode($event['key']);
    }

    $lines = [
        'Halo Admin Malang Strudel Carnival 12 👋',
        '',
    ];

    if ($event !== []) {
        $lines[] = 'Saya ingin mendaftar acara:';
        $lines[] = '• ' . $event['title'];
        $lines[] = '• Tanggal: ' . $event['date'];
        $lines[] = '• Lokasi: ' . $event['place'];

        $eventPrice = event_start_price($event);

        if ($eventPrice !== 'Menyusul') {
            $price = ($event['tiers'] ?? []) !== [] ? 'mulai ' . $eventPrice : $eventPrice;
            $lines[] = '• HTM: ' . $price;
        }

        $lines[] = '';
        $lines[] = 'Nama:';
        $lines[] = 'Jumlah peserta:';
    } else {
        $lines[] = 'Saya ingin mendaftar Malang Strudel Carnival 12.';
        $lines[] = '';
        $lines[] = 'Nama:';
        $lines[] = 'Acara yang diminati:';
        $lines[] = 'Jumlah peserta:';
    }

    return 'https://wa.me/' . wa_digits() . '?text=' . rawurlencode(implode("\n", $lines));
}

function is_form_mode(): bool
{
    global $CONFIG;

    return $CONFIG['registration_mode'] === 'form';
}

/**
 * True when the Google Sheets webhook is configured. When false the dialog
 * still opens, but submissions are handed off to WhatsApp instead.
 */
function forms_ready(): bool
{
    global $CONFIG;

    return is_form_mode()
        && trim((string) $CONFIG['sheets_webhook_url']) !== ''
        && trim((string) $CONFIG['sheets_token']) !== '';
}

/**
 * Attributes for any "Register" CTA. In form mode the href stays as the
 * WhatsApp fallback while data-register upgrades it to the dialog.
 */
function register_link_attrs(array $event = []): string
{
    $attrs = 'href="' . e(register_url($event)) . '"';

    if (is_form_mode()) {
        return $attrs . ' data-register="' . e($event['key'] ?? '') . '" aria-haspopup="dialog"';
    }

    return $attrs . ' target="_blank" rel="noopener"';
}

/**
 * Tiny inline icon set (stroke-based, inherits currentColor).
 */
function icon(string $name): string
{
    $open = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';

    $paths = [
        'tent'       => '<path d="M12 3 3 9h18L12 3Z"/><path d="M5 9v11M19 9v11M3 20h18"/><path d="M12 9v11"/><path d="M9 9c0 3-.8 5.2-2 6.5M15 9c0 3 .8 5.2 2 6.5"/>',
        'calendar'   => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'pin'        => '<path d="M12 21s7-5.2 7-11a7 7 0 1 0-14 0c0 5.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/>',
        'whatsapp'   => '<path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.9c0 1.76.46 3.46 1.32 4.96L2 22l5.25-1.38c1.45.79 3.08 1.2 4.79 1.2 5.46 0 9.91-4.45 9.91-9.9C21.96 6.45 17.5 2 12.04 2Z"/><path d="M8.3 7.3c.2-.45.4-.46.63-.47h.45c.15 0 .36-.06.55.42.2.48.66 1.65.72 1.77.06.12.1.26.02.42-.08.16-.12.26-.24.4-.12.14-.25.31-.36.42-.12.12-.24.25-.1.49.14.24.62 1.02 1.33 1.66.91.81 1.68 1.06 1.92 1.18.24.12.38.1.52-.06.14-.16.6-.7.76-.94.16-.24.32-.2.54-.12.22.08 1.39.65 1.63.77.24.12.4.18.46.28.06.1.06.6-.18 1.28-.24.68-1.42 1.31-1.96 1.36-.54.05-1.05.24-3.53-.73-2.48-.97-4.03-3.5-4.15-3.66-.12-.16-.99-1.32-.99-2.52s.63-1.79.85-2.03Z"/>',
        'instagram'  => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1" fill="currentColor" stroke="none"/>',
        'arrow-up'   => '<path d="M7 17 17 7M9 7h8v8"/>',
        'arrow-down' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'ticket'     => '<path d="M3 9V6a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v3a3 3 0 0 0 0 6v3a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-3a3 3 0 0 0 0-6Z"/><path d="M13 5v2M13 11v2M13 17v2"/>',
        'bank'       => '<path d="M3 10h18M4 10v9M20 10v9M8 10v9M12 10v9M16 10v9M3 20h18"/><path d="m12 3 9 7H3l9-7Z"/>',
        'lock'       => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'sparkle'    => '<path d="m12 3 1.7 4.8L18.5 9.5l-4.8 1.7L12 16l-1.7-4.8L5.5 9.5l4.8-1.7L12 3Z"/><path d="M18.5 15.5l.7 2 2 .7-2 .7-.7 2-.7-2-2-.7 2-.7.7-2Z"/>',
    ];

    return $open . ($paths[$name] ?? '') . '</svg>';
}

$pageTitle = 'Malang Strudel Carnival 12 | 12 Years of Sharing Happiness';
$pageDesc  = 'Perayaan 12 tahun Malang Strudel. Art Exhibition, Yoga Naykilla, Parfumery Workshop, Mini Play Fest, Runwalk Carnival, Little Farmer Week 2, Lomba Mewarnai, dan Little Science. Daftar Sekarang!';
?>
<!DOCTYPE html>
<html lang="id" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#07532e">
<meta name="description" content="<?= e($pageDesc) ?>">
<meta name="color-scheme" content="light">
<title><?= e($pageTitle) ?></title>
<link rel="icon" type="image/png" href="assets/images/logo-malang-strudel.png">
<link rel="apple-touch-icon" href="assets/images/logo-malang-strudel.png">

<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:image" content="assets/images/ms_campaign_carnival_12.jpg">
<meta property="og:locale" content="id_ID">

<script>document.documentElement.classList.remove('no-js');document.documentElement.classList.add('js');</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= (int) $cssVersion ?>">
<noscript><style>.js .reveal{opacity:1;transform:none}</style></noscript>
</head>
<body>

<a class="skip-link" href="#konten">Langsung ke konten</a>

<header class="site-header">
  <div class="container nav-inner">
    <a class="brand" href="#beranda" aria-label="Malang Strudel Carnival 12 — kembali ke atas">
      <img src="assets/images/logo-malang-strudel.png" alt="Malang Strudel" width="900" height="576">
    </a>

    <nav class="nav-links" aria-label="Navigasi utama">
      <a href="#acara">Acara</a>
      <a href="#galeri">Galeri</a>
      <a href="#partner">Media Partner</a>
      <a href="#faq">FAQ</a>
    </nav>

    <a class="btn btn-primary btn-sm header-cta" <?= register_link_attrs() ?>>
      <?= icon('ticket') ?> Daftar Sekarang
    </a>

    <button class="menu-toggle" type="button" aria-controls="mobile-nav" aria-expanded="false" aria-label="Buka navigasi">
      <span></span><span></span><span></span>
    </button>
  </div>

  <nav class="mobile-nav" id="mobile-nav" aria-label="Navigasi mobile" hidden>
    <a href="#acara">Acara</a>
    <a href="#galeri">Galeri</a>
    <a href="#partner">Media Partner</a>
    <a href="#faq">FAQ</a>
    <a class="btn btn-primary" <?= register_link_attrs() ?>>
      <?= icon('ticket') ?> Daftar Sekarang
    </a>
  </nav>
</header>

<main id="konten">

  <!-- ============ Hero ============ -->
  <section class="hero" id="beranda" aria-labelledby="hero-title">
    <svg class="bunting" viewBox="0 0 1200 44" preserveAspectRatio="none" aria-hidden="true" focusable="false">
      <defs>
        <pattern id="bunting-flags" width="72" height="44" patternUnits="userSpaceOnUse">
          <path d="M0 0h72v2H0z" fill="#b8862a" opacity=".35"/>
          <path d="M0 2 36 34 72 2Z" fill="#e6b13a" opacity=".33"/>
          <path d="M0 2 36 34 36 2Z" fill="#07532e" opacity=".12"/>
        </pattern>
      </defs>
      <rect width="1200" height="44" fill="url(#bunting-flags)"/>
    </svg>

    <div class="container">
      <div class="hero-inner">
        <div class="hero-copy">
          <p class="eyebrow">12th Anniversary · Sejak 2014</p>
          <h1 id="hero-title">12 Years of<br><em>Sharing Happiness</em></h1>
          <p class="hero-lead">
            One Big Celebration, Many Experiences. Delapan rangkaian acara untuk merayakan
            12 tahun kebahagiaan bersama Malang Strudel — dari pameran seni sampai bermain di farm.
          </p>

          <div class="hero-meta">
            <span><?= icon('calendar') ?> Selama Desember 2026</span>
            <span><?= icon('pin') ?> Malang Strudel</span>
          </div>

          <div class="hero-actions">
            <a class="btn btn-outline" href="#acara">Explore Events <?= icon('arrow-down') ?></a>
            <a class="btn btn-primary" <?= register_link_attrs() ?>>
              <?= icon('ticket') ?> Daftar Sekarang
            </a>
          </div>

          <p class="hero-note">Kuota terbatas · Konfirmasi via WhatsApp</p>
        </div>

        <div class="hero-art">
          <figure class="poster-frame">
            <img src="assets/images/ms_campaign_carnival_12.jpg"
                 alt="Poster Malang Strudel Carnival 12 — 12 Years of Sharing Happiness, 1–30 Desember 2026"
                 width="1024" height="1280" fetchpriority="high" decoding="async">
            <figcaption class="poster-badge">
              <strong>12</strong>
              <span>Tahun Berbagi</span>
            </figcaption>
          </figure>
        </div>
      </div>

      <div class="stats" role="list" aria-label="Carnival 12 dalam angka">
        <div class="stat" role="listitem"><strong>12</strong><span>Tahun Berbagi</span></div>
        <div class="stat" role="listitem"><strong>8</strong><span>Rangkaian Acara</span></div>
        <div class="stat" role="listitem"><strong>3</strong><span>Hari Perayaan</span></div>
        <div class="stat" role="listitem"><strong>10</strong><span>Media Partner</span></div>
      </div>
    </div>
  </section>

  <!-- ============ About ============ -->
  <section class="section section--paper" id="tentang" aria-labelledby="about-title">
    <div class="container about-grid">
      <div class="reveal">
        <p class="eyebrow">Tentang Acara</p>
        <h2 class="about-title" id="about-title">Satu perayaan,<br><em>banyak kebahagiaan.</em></h2>
        <blockquote class="about-quote">“12 Years of Sharing Happiness”</blockquote>
      </div>

      <div class="about-copy reveal">
        <p>
          Malang Strudel Carnival 12 merupakan acara perayaan anniversary ke-12 Malang Strudel.
          Mengusung tema “12 Years of Sharing Happiness”, perayaan ini menghadirkan berbagai
          rangkaian acara seru sebagai bentuk apresiasi dan berbagi kebahagiaan bersama masyarakat.
        </p>
        <p>
          Selama 12 tahun, Malang Strudel tumbuh bersama cerita banyak orang. Carnival 12 menjadi
          kesempatan untuk merayakan itu lewat seni, olahraga, kreativitas, dan waktu bersama keluarga.
        </p>
        <div class="about-locations" aria-label="Lokasi acara">
          <span>Semeru</span>
          <span>The Green Dome</span>
          <span>Playland KM 84B</span>
          <span>Farm Mojorejo</span>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ Events ============ -->
  <section class="section" id="acara" aria-labelledby="events-title">
    <div class="container">
      <div class="section-head section-head--center reveal">
        <p class="eyebrow eyebrow--center">Rangkaian Acara</p>
        <h2 id="events-title">Delapan acara,<br><em>satu karnival.</em></h2>
        <p>Pilih pengalaman yang paling cocok untukmu — atau ikuti semuanya.</p>
      </div>

      <div class="events-grid">
        <?php foreach ($EVENTS as $event): ?>
          <?php
          $state = event_state($event);
          $eventStatus = $state['status'];
          $eventIsOpen = $state['open'];
          $eventIsFull = $state['full'];
          $eventCapacity = $state['capacity'];
          $eventRegistered = $state['registered'];
          $eventRemaining = $state['remaining'];
          $eventPercent = ($eventCapacity !== null && $eventCapacity > 0)
              ? min(100, (int) round($eventRegistered / $eventCapacity * 100))
              : 0;
          $eventPrice = event_start_price($event);

          if ($eventStatus === 'soon') {
              $eventStatusClass = 'soon';
              $eventStatusText = 'Pendaftaran belum dibuka';
              $eventStatusCta = 'Belum Dibuka';
          } elseif ($eventStatus === 'closed') {
              $eventStatusClass = 'closed';
              $eventStatusText = 'Pendaftaran ditutup';
              $eventStatusCta = 'Ditutup';
          } elseif ($eventIsFull) {
              $eventStatusClass = 'full';
              $eventStatusText = 'Kuota pendaftaran penuh';
              $eventStatusCta = 'Kuota Penuh';
          } elseif ($state['sold_out']) {
              $eventStatusClass = 'full';
              $eventStatusText = 'Tiket habis';
              $eventStatusCta = 'Tiket Habis';
          } else {
              $eventStatusClass = 'open';
              $eventStatusText = '';
              $eventStatusCta = '';
          }
          ?>
          <article class="event-card event-card--<?= e($event['key']) ?><?= $event['image'] !== null ? ' has-media' : '' ?><?= $eventIsOpen ? '' : ' is-' . e($eventStatusClass) ?> reveal">
            <div class="event-media">
              <?php if ($event['image'] !== null): ?>
                <img src="<?= e($event['image']) ?>" alt="<?= e($event['alt']) ?>"
                     width="1024" height="1280" loading="lazy" decoding="async">
              <?php else: ?>
                <span class="event-ghost" aria-hidden="true"><?= e($event['no']) ?></span>
              <?php endif; ?>

              <span class="event-no" aria-hidden="true"><?= e($event['no']) ?></span>
              <?php if ($event['badge'] !== ''): ?>
                <span class="event-badge"><?= e($event['badge']) ?></span>
              <?php endif; ?>
            </div>

            <div class="event-body">
              <?php if (!$eventIsOpen): ?>
                <p class="event-status event-status--<?= e($eventStatusClass) ?>"><?= e($eventStatusText) ?></p>
              <?php endif; ?>
              <p class="event-kicker"><?= e($event['kicker']) ?></p>
              <h3><?= e($event['title']) ?></h3>

              <ul class="event-facts">
                <li><?= icon('calendar') ?><span><?= e($event['date']) ?></span></li>
                <li>
                  <?= icon('pin') ?>
                  <a href="<?= e($event['map']) ?>" target="_blank" rel="noopener"><?= e($event['place']) ?></a>
                </li>
              </ul>

              <?php if ($eventCapacity !== null): ?>
                <div class="event-quota<?= $eventIsFull ? ' event-quota--full' : '' ?>"
                     data-quota-event="<?= e($event['key']) ?>">
                  <div class="event-quota-top">
                    <span data-quota-registered><?= (int) $eventRegistered ?> / <?= (int) $eventCapacity ?> peserta</span>
                    <span data-quota-remaining><?= $eventIsFull ? 'Penuh' : 'Sisa ' . (int) $eventRemaining ?></span>
                  </div>
                  <span class="event-quota-track" aria-hidden="true">
                    <span data-quota-bar style="width: <?= (int) $eventPercent ?>%"></span>
                  </span>
                </div>
              <?php endif; ?>

              <p class="event-desc"><?= e($event['desc']) ?></p>

              <?php if ($event['benefits'] !== []): ?>
                <ul class="event-benefits" aria-label="Benefit dan aktivitas">
                  <?php foreach ($event['benefits'] as $benefit): ?>
                    <li><?= e($benefit) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <?php if ($event['tiers'] !== []): ?>
                <ul class="tiers" aria-label="Pilihan HTM">
                  <?php foreach ($event['tiers'] as $tier): ?>
                    <?php $tierAvailable = tier_available($tier); ?>
                    <li<?= $tierAvailable ? '' : ' class="is-sold-out"' ?>>
                      <strong><?= e($tier[0]) ?></strong>
                      <span><?= e($tier[1]) ?><?php if (!$tierAvailable): ?> <em class="tier-soldout">Habis</em><?php endif; ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <div class="event-foot">
                <div class="event-price">
                  <span><?= $event['tiers'] !== [] ? 'HTM mulai' : 'HTM' ?></span>
                  <strong class="<?= $eventPrice === 'Menyusul' ? 'is-pending' : '' ?>">
                    <?= e($eventPrice) ?>
                  </strong>
                </div>
                <?php if ($eventIsOpen): ?>
                  <a class="btn <?= $event['action'] === 'ask' ? 'btn-outline' : 'btn-primary' ?> btn-sm"
                     <?= register_link_attrs($event) ?>>
                    <?= icon($event['action'] === 'ask' ? 'whatsapp' : 'ticket') ?>
                    <?= e($event['cta']) ?>
                  </a>
                <?php else: ?>
                  <button class="btn btn-outline btn-sm" type="button" disabled>
                    <?= icon('lock') ?> <?= e($eventStatusCta) ?>
                  </button>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ============ Gallery ============ -->
  <section class="section section--paper" id="galeri" aria-labelledby="gallery-title">
    <div class="container">
      <div class="section-head section-head--center reveal">
        <p class="eyebrow eyebrow--center">Galeri</p>
        <h2 id="gallery-title">12 Years<br><em>of Memories.</em></h2>
        <!--<p>Dokumentasi dan materi kampanye Malang Strudel Carnival — dari poster utama sampai acara favorit tahun ini.</p>-->
      </div>

      <div class="gallery-grid">
        <!--<figure class="gallery-item reveal">
          <img src="assets/images/ms_campaign_carnival_12.jpg"
               alt="Key visual Carnival 12 dengan enam kartu rangkaian acara dan logo media partner"
               width="1024" height="1280" loading="lazy" decoding="async">
          <figcaption><span>Key Visual</span>12 Years of Sharing Happiness</figcaption>
        </figure>-->
        <figure class="gallery-item reveal">
          <img src="assets/images/ms_campaign_art_exhibition.jpg"
               alt="Poster Art Exhibition Carnival 12 di The Green Dome dan Semeru"
               width="1280" height="960" loading="lazy" decoding="async">
          <figcaption><span>1–30 Desember</span>Art Exhibition</figcaption>
        </figure>
        <figure class="gallery-item reveal">
          <img src="assets/images/ms_campaign_yoga_naykilla.jpg"
               alt="Poster Yoga Session bersama Coach Indah di The Green Dome"
               width="1024" height="1280" loading="lazy" decoding="async">
          <figcaption><span>5 Desember</span>Yoga Naykilla</figcaption>
        </figure>
        <figure class="gallery-item reveal">
          <img src="assets/images/ms_campaign_little_perfumer.jpg"
               alt="Poster Workshop Parfum seru untuk anak-anak di The Green Dome"
               width="1024" height="1280" loading="lazy" decoding="async">
          <figcaption><span>12 Desember</span>Little Perfurmer</figcaption>
        </figure>
        <figure class="gallery-item reveal">
          <img src="assets/images/ms_campaign_runwalk_carnival.jpg"
               alt="Poster Runwalk Carnival dengan kaos putih, hadiah doorprize, dan informasi 35K"
               width="1024" height="1280" loading="lazy" decoding="async">
          <figcaption><span>Fun Run · 3K</span>Runwalk Carnival</figcaption>
        </figure>
        <figure class="gallery-item reveal">
          <img src="assets/images/ms_campaign_little_farmer_2.jpg"
               alt="Poster Little Farmer Week 2 dengan maskot buah dan daftar aktivitas anak"
               width="1024" height="1280" loading="lazy" decoding="async">
          <figcaption><span>18–20 Desember</span>Little Farmer Week 2</figcaption>
        </figure>
        <figure class="gallery-item reveal">
          <img src="assets/images/ms_campaign_lomba_mewarnai.jpg"
               alt="Poster Lomba Mewarnai Carnival 12 untuk anak PAUD/TK di Malang Strudel & Farm Mojorejo"
               width="1024" height="1280" loading="lazy" decoding="async">
          <figcaption><span>18 Desember</span>Lomba Mewarnai</figcaption>
        </figure>
        <figure class="gallery-item reveal">
          <img src="assets/images/ms_campaign_little_science.jpg"
               alt="Poster Little Science Carnival 12 untuk anak usia 6–10 tahun di Malang Strudel & Farm Mojorejo"
               width="1024" height="1280" loading="lazy" decoding="async">
          <figcaption><span>18 Desember</span>Little Science</figcaption>
        </figure>
      </div>
    </div>
  </section>

  <!-- ============ Media partner ============ -->
  <section class="section section--band section--partners" id="partner" aria-labelledby="partner-title">
    <div class="container">
      <div class="partners-head reveal">
        <div>
          <p class="eyebrow">Media Partner</p>
          <h2 id="partner-title">Cerita ini sampai<br><em>ke kamu bersama mereka.</em></h2>
        </div>
        <p>Terima kasih kepada 10 media partner yang ikut menyebarkan kebahagiaan Carnival 12.</p>
      </div>
    </div>

    <div class="marquee" aria-label="Daftar media partner">
      <div class="marquee-track">
        <?php for ($group = 0; $group < 2; $group++): ?>
          <div class="marquee-group"<?= $group === 1 ? ' aria-hidden="true"' : '' ?>>
            <?php foreach ($MEDIA_PARTNERS as $partner): ?>
              <span class="partner-chip"><?= e($partner) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endfor; ?>
      </div>
    </div>
  </section>

  <!-- ============ FAQ ============ -->
  <section class="section section--paper" id="faq" aria-labelledby="faq-title">
    <div class="container faq-grid">
      <div class="faq-aside reveal">
        <p class="eyebrow">FAQ</p>
        <h2 id="faq-title">Pertanyaan yang<br><em>sering diajukan.</em></h2>
        <p>Informasi seputar pendaftaran, harga tiket, benefit, lokasi, dan ketentuan mengikuti acara.</p>
        <a class="btn btn-primary btn-sm" href="<?= e(register_url()) ?>" target="_blank" rel="noopener">
          <?= icon('whatsapp') ?> Tanya Admin
        </a>
      </div>

      <div class="faq-list reveal">
        <?php foreach ($FAQS as $faq): ?>
          <details class="faq-item">
            <summary>
              <?= e($faq['q']) ?>
              <span class="faq-icon" aria-hidden="true"></span>
            </summary>
            <div class="faq-answer"><p><?= e($faq['a']) ?></p></div>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ============ Closing CTA ============ -->
  <section class="cta" id="daftar" aria-labelledby="cta-title">
    <div class="container cta-inner">
      <div class="reveal">
        <p class="eyebrow eyebrow--light">Let’s Celebrate Together!</p>
        <h2 id="cta-title">Jadilah bagian dari<br><em>12 tahun kebahagiaan.</em></h2>
        <p>Ciptakan momen kebahagiaan bersama kami di Malang Strudel Carnival 12. Kuota tiap acara terbatas — daftar sekarang.</p>
      </div>
      <div class="cta-actions reveal">
        <a class="btn btn-gold" <?= register_link_attrs() ?>>
          <?= icon('ticket') ?> Daftar Sekarang
        </a>
        <a class="btn btn-outline-light" href="#acara">Explore Events <?= icon('arrow-up') ?></a>
      </div>
    </div>
  </section>

</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a class="brand" href="#beranda" aria-label="Malang Strudel Carnival 12">
          <img src="assets/images/logo-malang-strudel.png" alt="Malang Strudel" width="900" height="576">
        </a>
        <p>One Big Celebration, Many Experiences. On December 2026.</p>
      </div>

      <div class="footer-slogan">
        <p>“12 Years of<br>Sharing Happiness”</p>
        <span>Sejak 2014 · Malang</span>
      </div>

      <div class="footer-contact">
        <h3>Contact Person</h3>
        <a href="<?= e(register_url()) ?>" target="_blank" rel="noopener">
          <?= icon('whatsapp') ?> 0813 3397 7622
        </a>
        <a href="https://www.instagram.com/<?= e($CONFIG['instagram']) ?>" target="_blank" rel="noopener">
          <?= icon('instagram') ?> @<?= e($CONFIG['instagram']) ?>
        </a>
      </div>
    </div>

    <div class="footer-bottom">
      <span>Copyright © <?= e($CONFIG['year']) ?> Malang Strudel. All rights reserved.</span>
      <a href="#beranda">Kembali ke atas ↑</a>
    </div>
  </div>
</footer>

<div class="mobile-bar" aria-label="Aksi cepat">
  <a class="btn btn-primary" <?= register_link_attrs() ?>>
    <?= icon('ticket') ?> Daftar Sekarang
  </a>
  <a class="btn btn-outline" href="#acara"><?= icon('calendar') ?> Lihat Acara</a>
</div>

<!-- ============ Registration dialog ============ -->
<dialog class="reg-dialog" id="register-dialog" aria-label="Daftar Carnival 12"
        data-endpoint="<?= e($CONFIG['form_endpoint']) ?>"
        data-ready="<?= forms_ready() ? '1' : '0' ?>"
        data-wa="<?= e(wa_digits()) ?>"
        data-default-max="<?= e((string) $defaultMax) ?>"
        data-counters="api/counters.php"
        data-bank="<?= e($CONFIG['payment_bank']) ?>"
        data-account="<?= e($CONFIG['payment_account']) ?>"
        data-holder="<?= e($CONFIG['payment_holder']) ?>">
  <div class="reg-shell">
    <button class="reg-close" type="button" data-reg-close aria-label="Tutup formulir pendaftaran">
      <span aria-hidden="true">×</span>
    </button>

    <?php if (!forms_ready()): ?>
      <p class="reg-callout">
        <?= icon('whatsapp') ?>
        <span><strong>Mode WhatsApp.</strong> Koneksi Google Sheets belum diatur — data pendaftaran akan diteruskan ke admin melalui WhatsApp.</span>
      </p>
    <?php endif; ?>

    <form class="reg-form" id="register-form" action="<?= e($CONFIG['form_endpoint']) ?>" method="post">
      <div class="reg-field reg-event-field">
        <label for="reg-event">Event</label>
        <div class="reg-select-wrap">
          <select id="reg-event" name="event" required>
            <option value="">Pilih event…</option>
            <?php foreach ($EVENTS as $event): ?>
              <?php
              $optionState = event_state($event);
              if ($optionState['status'] === 'soon') {
                  $optionSuffix = ' · Belum dibuka';
              } elseif ($optionState['status'] === 'closed') {
                  $optionSuffix = ' · Ditutup';
              } elseif ($optionState['full']) {
                  $optionSuffix = ' · Kuota penuh';
              } elseif ($optionState['sold_out']) {
                  $optionSuffix = ' · Tiket habis';
              } else {
                  $optionSuffix = '';
              }
              ?>
              <option value="<?= e($event['key']) ?>"><?= e($event['title'] . $optionSuffix) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="reg-summary" aria-live="polite">
        <span class="reg-summary-price" id="reg-summary-price">Rp35.000</span>
        <strong id="reg-summary-title">Runwalk Carnival</strong>
        <span class="reg-summary-meta" id="reg-summary-meta">Minggu, 13 Desember 2026 · Malang Strudel &amp; Farm</span>
      </div>

      <p class="reg-status" id="reg-status" role="status" aria-live="polite" hidden></p>
      <p class="reg-quota" id="reg-quota" hidden></p>

      <div class="reg-tnc" id="reg-tnc" hidden>
        <p class="reg-tnc-title">Syarat dan Ketentuan</p>
        <ul id="reg-tnc-list"></ul>
      </div>

      <div class="reg-grid">
        <div class="reg-field reg-field--full">
          <label for="reg-name">Nama lengkap <span class="req" aria-hidden="true">*</span></label>
          <input id="reg-name" name="name" type="text" autocomplete="name" maxlength="100"
                 placeholder="Nama sesuai identitas" required>
        </div>

        <div class="reg-field reg-field--full" id="reg-phone-field">
          <label for="reg-phone">Nomor WhatsApp <span class="req" aria-hidden="true">*</span></label>
          <input id="reg-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                 minlength="9" maxlength="20" placeholder="08xx xxxx xxxx" required>
        </div>

        <div class="reg-field" id="reg-qty-field" hidden>
          <label for="reg-qty">Jumlah peserta <span class="req" aria-hidden="true">*</span></label>
          <input id="reg-qty" name="qty" type="number" inputmode="numeric"
                 min="1" max="<?= $defaultMax ?>" value="1">
        </div>

        <div class="reg-field" id="reg-companion-field" hidden>
          <label for="reg-companions">Jumlah Pendamping <span class="req" aria-hidden="true">*</span></label>
          <input id="reg-companions" name="companions" type="number" inputmode="numeric"
                 min="1" max="10" value="1" disabled>
          <p class="reg-hint" id="reg-companion-hint">1 pendamping gratis per peserta. Pendamping tambahan dikenakan biaya.</p>
        </div>

        <div class="reg-field" id="reg-arrival-field" hidden>
          <label for="reg-arrival">Tanggal Kedatangan <span class="req" aria-hidden="true">*</span></label>
          <div class="reg-select-wrap">
            <select id="reg-arrival" name="arrival_date"></select>
          </div>
          <p class="reg-hint">1 tiket berlaku untuk 1x kedatangan.</p>
        </div>

        <div class="reg-field reg-field--full">
          <label for="reg-email">Email <span class="opt">(opsional)</span></label>
          <input id="reg-email" name="email" type="email" autocomplete="email" maxlength="120"
                 placeholder="nama@email.com">
        </div>

        <div class="reg-field reg-field--full" id="reg-ticket-field" hidden>
          <label for="reg-ticket">Pilihan paket <span class="req" aria-hidden="true">*</span></label>
          <div class="reg-select-wrap">
            <select id="reg-ticket" name="ticket"></select>
          </div>
        </div>

        <div class="reg-field reg-field--full">
          <label for="reg-notes">Keterangan <span class="opt">(opsional)</span></label>
          <textarea id="reg-notes" name="notes" rows="3" maxlength="500"
                    placeholder="Nama komunitas, kebutuhan khusus, atau pertanyaan"></textarea>
        </div>

        <div class="reg-field reg-field--full" id="reg-referral-field" hidden>
          <label for="reg-referral">Referral <span class="opt">(opsional)</span></label>
          <div class="reg-select-wrap">
            <select id="reg-referral" name="referral"></select>
          </div>
          <p class="reg-hint" id="reg-referral-hint">Opsional. Pilih partner/komunitas yang mengajakmu.</p>
        </div>
      </div>

      <div class="reg-total" id="reg-total" hidden>
        <div>
          <p class="reg-total-label">Total Pembayaran</p>
          <p class="reg-total-breakdown" id="reg-total-breakdown"></p>
        </div>
        <strong class="reg-total-amount" id="reg-total-amount">Rp35.000</strong>
      </div>

      <div class="reg-payment">
        <div class="reg-payment-head">
          <span class="reg-payment-icon"><?= icon('bank') ?></span>
          <div>
            <p class="reg-payment-title">Petunjuk Pembayaran</p>
            <p class="reg-payment-text">Transfer sesuai total pembayaran ke rekening berikut, lalu unggah bukti transfer di bawah.</p>
          </div>
        </div>
        <dl class="reg-bank">
          <div><dt>Bank</dt><dd><?= e($CONFIG['payment_bank']) ?></dd></div>
          <div>
            <dt>Nomor rekening</dt>
            <dd>
              <span class="reg-account"><?= e($CONFIG['payment_account']) ?></span>
              <button class="reg-copy" type="button" data-copy="<?= e($CONFIG['payment_account']) ?>">Salin</button>
            </dd>
          </div>
          <div><dt>Atas nama</dt><dd><?= e($CONFIG['payment_holder']) ?></dd></div>
        </dl>
      </div>

      <div class="reg-field reg-upload">
        <label for="reg-proof">Bukti transfer <span class="opt">(opsional)</span></label>
        <input id="reg-proof" name="payment_proof" type="file"
               accept="image/jpeg,image/png,image/webp">
        <p class="reg-hint" id="reg-proof-hint">Opsional — JPG, PNG, atau WebP. Foto dikompres otomatis sebelum diunggah.</p>
        <div class="reg-proof-preview" id="reg-proof-preview" hidden>
          <img id="reg-proof-thumb" alt="Pratinjau bukti transfer" width="64" height="64">
          <div>
            <strong id="reg-proof-name"></strong>
            <span id="reg-proof-size"></span>
          </div>
        </div>
      </div>

      <label class="reg-consent">
        <input type="checkbox" name="consent" value="1" required>
        <span>Saya setuju data ini digunakan untuk keperluan pendaftaran dan dihubungi oleh admin Carnival 12.</span>
      </label>

      <div class="reg-hp" aria-hidden="true">
        <label for="reg-website">Jangan diisi</label>
        <input id="reg-website" name="website" type="text" tabindex="-1" autocomplete="off">
      </div>

      <div class="reg-alert" id="reg-alert" role="alert" hidden></div>

      <button class="btn btn-primary reg-submit" id="reg-submit" type="submit">
        <?= icon(forms_ready() ? 'ticket' : 'whatsapp') ?>
        <span><?= forms_ready() ? 'Kirim Pendaftaran' : 'Lanjut via WhatsApp' ?></span>
      </button>

      <p class="reg-alt">
        Lebih suka via WhatsApp?
        <a id="reg-wa-link" href="https://wa.me/<?= e(wa_digits()) ?>" target="_blank" rel="noopener">Chat admin</a>
      </p>
    </form>

    <div class="reg-success" id="register-success" hidden tabindex="-1">
      <span class="reg-success-icon" aria-hidden="true">✓</span>
      <h3>Pendaftaran terkirim!</h3>
      <p>Terima kasih, <strong id="reg-success-name">Sahabat Strudel</strong>. Data kamu sudah kami terima. Admin akan memverifikasi pembayaran dan menghubungi lewat WhatsApp untuk konfirmasi kuota.</p>
      <p class="reg-code">Kode pendaftaran <strong id="reg-success-code">—</strong></p>
      <div class="reg-success-actions">
        <a class="btn btn-primary" id="reg-success-wa" href="https://wa.me/<?= e(wa_digits()) ?>" target="_blank" rel="noopener">
          <?= icon('whatsapp') ?> Konfirmasi via WhatsApp
        </a>
        <button class="btn btn-outline" type="button" data-reg-close>Tutup</button>
      </div>
    </div>
  </div>
</dialog>

<script type="application/json" id="events-data">
<?= json_encode(array_map(
    static function (array $event) use ($defaultMax): array {
        $state = event_state($event);
        $referrals = [];

        foreach (($event['referrals'] ?? []) as $code => $name) {
            $normalizedCode = strtoupper(trim((string) $code));

            if ($normalizedCode !== '') {
                $referrals[$normalizedCode] = (string) $name;
            }
        }

        return [
            'key'   => $event['key'],
            'status' => $state['status'],
            'referral_enabled' => !empty($event['referral_enabled']),
            'referrals' => (object) $referrals,
            'title' => $event['title'],
            'date'  => $event['date'],
            'place' => $event['place'],
            'price' => event_start_price($event),
            'tiers' => array_map(
                static fn (array $tier): array => [
                    'price'     => $tier[0],
                    'note'      => $tier[1],
                    'available' => tier_available($tier),
                ],
                $event['tiers']
            ),
            'tnc' => array_values($event['tnc'] ?? []),
            'arrival_dates' => (object) ($event['arrival_dates'] ?? []),
            'max_peserta' => max(1, (int) ($event['max_peserta'] ?? $defaultMax)),
            'companion_fee' => isset($event['companion_fee']) ? (int) $event['companion_fee'] : null,
            'free_companions' => isset($event['free_companions']) ? (int) $event['free_companions'] : null,
            'max_companions' => isset($event['max_companions']) ? (int) $event['max_companions'] : null,
            'registered' => $state['registered'],
            'max_registrations' => $state['capacity'],
            'remaining' => $state['remaining'],
            'full' => $state['full'],
            'sold_out' => $state['sold_out'],
        ];
    },
    $EVENTS
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>
</script>

<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(
        static fn (array $faq): array => [
            '@type' => 'Question',
            'name' => $faq['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
        ],
        $FAQS
    ),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
</script>
<script src="assets/app.js?v=<?= (int) $jsVersion ?>" defer></script>
</body>
</html>

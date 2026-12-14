/**
 * ============================================================================
 * Malang Strudel Carnival 12 — Registration receiver
 * ============================================================================
 * Receives JSON from api/register.php and appends one row to the sheet that
 * matches the event. Each event lives on its own sheet inside ONE spreadsheet.
 *
 * QUICK START
 *   1. Create a Google Spreadsheet, copy its ID from the URL:
 *        https://docs.google.com/spreadsheets/d/<SPREADSHEET_ID>/edit
 *   2. Paste this file into Extensions → Apps Script.
 *   3. Fill SPREADSHEET_ID and TOKEN below.
 *   4. Run setup() once and accept the permissions prompt.
 *   5. Deploy → New deployment → Web app
 *        Execute as: Me
 *        Who has access: Anyone
 *      Copy the /exec URL into config.php as `sheets_webhook_url`
 *      and put the same token in `sheets_token`.
 *   6. Optional: run testSubmission() from the editor to verify.
 *
 * SECURITY
 *   - The web app URL is public, so every request must carry TOKEN.
 *   - Keep TOKEN secret; it is only read by your PHP server, never the browser.
 *   - Values starting with = + - @ are escaped to prevent formula injection.
 * ============================================================================
 */

const SPREADSHEET_ID = 'PASTE_SPREADSHEET_ID_HERE';
const TOKEN = 'PASTE_A_LONG_RANDOM_TOKEN_HERE';
const TIMEZONE = 'Asia/Jakarta';

// Event key (config.php) → sheet name (max 100 chars, no []:*?/\ characters)
const SHEETS = {
  'art-exhibition':     'Art Exhibition',
  'yoga-naykilla':      'Yoga Naykilla',
  'parfumery-workshop': 'Parfumery Workshop',
  'mini-play-fest':     'Mini Play Fest',
  'runwalk':            'Runwalk Carnival',
  'little-farmer':      'Little Farmer Week 2',
  'lomba-mewarnai':     'Lomba Mewarnai',
  'little-science':     'Little Science'
};

const HEADERS = [
  'Timestamp',
  'Registration ID',
  'Kode Acara',
  'Acara',
  'Nama',
  'WhatsApp',
  'Email',
  'Jumlah Peserta',
  'Paket',
  'Keterangan',
  'Persetujuan Data',
  'Sumber',
  'User Agent',
  'Bukti Transfer',
  'Referral'
];

const COLUMN_WIDTHS = [150, 190, 140, 190, 190, 140, 210, 110, 260, 300, 130, 230, 220, 300, 180];

/**
 * POST handler — called by api/register.php.
 */
function doPost(e) {
  var lock = LockService.getScriptLock();

  try {
    if (!e || !e.postData || !e.postData.contents) {
      throw new Error('NO_BODY');
    }

    if (!TOKEN || TOKEN.indexOf('PASTE_') === 0) {
      throw new Error('TOKEN_NOT_SET');
    }

    var data = JSON.parse(e.postData.contents);

    if (!data.token || !safeEqual_(String(data.token), TOKEN)) {
      throw new Error('UNAUTHORIZED');
    }

    var eventKey = String(data.event || '');
    var sheetName = SHEETS[eventKey];

    if (!sheetName) {
      throw new Error('UNKNOWN_EVENT');
    }

    var name = sanitize_(data.name);
    if (name.length < 2) {
      throw new Error('INVALID_NAME');
    }

    var phone = sanitize_(data.phone).replace(/[^\d+]/g, '');
    if (phone.replace(/\D/g, '').length < 9) {
      throw new Error('INVALID_PHONE');
    }

    var qty = Number(data.qty) || 1;
    var maxQty = Math.max(1, Number(data.max_qty) || 10);

    if (qty < 1 || qty > maxQty) {
      throw new Error('INVALID_QTY');
    }

    var consent = data.consent === true || data.consent === '1' || data.consent === 1;

    if (!consent) {
      throw new Error('CONSENT_REQUIRED');
    }

    var registrationId = sanitize_(data.registration_id);

    var paymentProof = sanitize_(data.payment_proof);

    if (paymentProof && !/^https?:\/\/[^\s]+$/i.test(paymentProof)) {
      throw new Error('INVALID_PROOF_URL');
    }

    if (!lock.tryLock(15000)) {
      throw new Error('BUSY');
    }

    var spreadsheet = SpreadsheetApp.openById(SPREADSHEET_ID);
    var sheet = ensureSheet_(spreadsheet, sheetName);

    var timestamp = sanitize_(data.submitted_at) || formatDate_(new Date());
    var row = [
      timestamp,
      registrationId,
      eventKey,
      sheetName,
      name,
      phone,
      sanitize_(data.email),
      qty,
      sanitize_(data.ticket),
      sanitize_(data.notes),
      'Ya',
      sanitize_(data.source),
      sanitize_(data.user_agent),
      paymentProof,
      sanitize_(data.referral)
    ];

    sheet.appendRow(row);
    var lastRow = sheet.getLastRow();
    var proofColumn = HEADERS.indexOf('Bukti Transfer') + 1;

    if (paymentProof) {
      sheet.getRange(lastRow, proofColumn)
        .setRichTextValue(
          SpreadsheetApp.newRichTextValue()
            .setText(paymentProof)
            .setLinkUrl(paymentProof)
            .build()
        );
    }

    SpreadsheetApp.flush();

    return json_({
      ok: true,
      registration_id: registrationId,
      sheet: sheetName,
      row: lastRow
    });
  } catch (error) {
    console.error(error);
    return json_({ ok: false, error: String(error && error.message ? error.message : error) });
  } finally {
    try {
      lock.releaseLock();
    } catch (ignored) {
      // lock might never have been acquired
    }
  }
}

/**
 * Health check — open the /exec URL in a browser to confirm deployment.
 * Does not expose any registration data.
 */
function doGet() {
  return json_({
    ok: true,
    service: 'Malang Strudel Carnival 12 — registrations',
    time: formatDate_(new Date())
  });
}

/**
 * Run once from the Apps Script editor to create all six sheets.
 */
function setup() {
  if (!SPREADSHEET_ID || SPREADSHEET_ID.indexOf('PASTE_') === 0) {
    throw new Error('Set SPREADSHEET_ID first.');
  }

  var spreadsheet = SpreadsheetApp.openById(SPREADSHEET_ID);

  Object.keys(SHEETS).forEach(function (key) {
    ensureSheet_(spreadsheet, SHEETS[key]);
  });

  // Tidy up the default empty sheet created with a new spreadsheet.
  var sheets = spreadsheet.getSheets();
  if (sheets.length > 1) {
    sheets.forEach(function (sheet) {
      if (sheet.getName() === 'Sheet1' && sheet.getLastRow() === 0) {
        spreadsheet.deleteSheet(sheet);
      }
    });
  }

  return 'Setup selesai: ' + Object.keys(SHEETS).length + ' sheet siap menerima pendaftaran.';
}

/**
 * Send a sample registration to the Runwalk sheet.
 * Run it from the editor after setup() to verify permissions and output.
 */
function testSubmission() {
  var sample = {
    postData: {
      contents: JSON.stringify({
        token: TOKEN,
        event: 'runwalk',
        registration_id: 'MSC12-TEST-' + new Date().getTime(),
        name: 'Tes Pendaftaran',
        phone: '081333977622',
        email: 'tes@example.com',
        qty: 1,
        ticket: '',
        notes: 'Baris uji coba — aman untuk dihapus.',
        payment_proof: '',
        consent: true,
        submitted_at: formatDate_(new Date()),
        source: 'apps-script-test',
        user_agent: 'Apps Script testSubmission()'
      })
    }
  };

  var result = doPost(sample);
  console.log(result.getContent());
  return result.getContent();
}

/* --------------------------------------------------------------------------
   Helpers
   -------------------------------------------------------------------------- */

function ensureSheet_(spreadsheet, name) {
  var sheet = spreadsheet.getSheetByName(name);

  if (!sheet) {
    sheet = spreadsheet.insertSheet(name);
  }

  if (sheet.getLastRow() === 0) {
    sheet.appendRow(HEADERS);
  } else {
    // Fill missing header cells without overwriting custom labels.
    for (var headerIndex = 0; headerIndex < HEADERS.length; headerIndex++) {
      var headerCell = sheet.getRange(1, headerIndex + 1);

      if (headerCell.getValue() === '') {
        headerCell.setValue(HEADERS[headerIndex]);
      }
    }

    // Older sheets used "Catatan"; align with the current "Keterangan" label.
    if (sheet.getRange(1, 10).getValue() === 'Catatan') {
      sheet.getRange(1, 10).setValue('Keterangan');
    }
  }

  var header = sheet.getRange(1, 1, 1, HEADERS.length);
  header.setFontWeight('bold');
  header.setBackground('#07532e');
  header.setFontColor('#ffffff');
  header.setVerticalAlignment('middle');
  sheet.setFrozenRows(1);
  sheet.setRowHeight(1, 34);

  // Text formats prevent Sheets from eating leading zeros and timestamps.
  ['A:A', 'B:B', 'C:C', 'D:D', 'E:E', 'F:F', 'G:G', 'I:I', 'J:J', 'K:K', 'L:L', 'M:M', 'N:N', 'O:O']
    .forEach(function (range) {
      sheet.getRange(range).setNumberFormat('@');
    });
  sheet.getRange('H:H').setNumberFormat('0');

  COLUMN_WIDTHS.forEach(function (width, index) {
    sheet.setColumnWidth(index + 1, width);
  });

  return sheet;
}

/**
 * Strip control characters, trim, cap length and neutralise spreadsheet
 * formulas (values starting with = + - @).
 */
function sanitize_(value) {
  var text = String(value === null || value === undefined ? '' : value)
    .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '')
    .trim();

  if (/^[=+\-@]/.test(text)) {
    text = ' ' + text;
  }

  return text.substring(0, 500);
}

function json_(object) {
  return ContentService
    .createTextOutput(JSON.stringify(object))
    .setMimeType(ContentService.MimeType.JSON);
}

function formatDate_(date) {
  return Utilities.formatDate(date, TIMEZONE, 'yyyy-MM-dd HH:mm:ss');
}

/**
 * Constant-time-ish comparison so the token is not leaked by timing.
 */
function safeEqual_(a, b) {
  if (a.length !== b.length) {
    return false;
  }

  var mismatch = 0;

  for (var i = 0; i < a.length; i++) {
    mismatch |= a.charCodeAt(i) ^ b.charCodeAt(i);
  }

  return mismatch === 0;
}

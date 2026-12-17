/* Malang Strudel Carnival 12 — interactions
   Progressive enhancement only: without JS the CTAs still open WhatsApp. */

(function () {
  'use strict';

  initNav();
  initReveal();
  initRegistration();

  /* ---- Mobile navigation ------------------------------------------------ */

  function initNav() {
    var toggle = document.querySelector('.menu-toggle');
    var mobileNav = document.getElementById('mobile-nav');
    var body = document.body;

    if (!toggle || !mobileNav) return;

    function closeMenu() {
      toggle.setAttribute('aria-expanded', 'false');
      toggle.setAttribute('aria-label', 'Buka navigasi');
      mobileNav.hidden = true;
      body.classList.remove('menu-open');
    }

    toggle.addEventListener('click', function () {
      if (toggle.getAttribute('aria-expanded') === 'true') {
        closeMenu();
        return;
      }

      toggle.setAttribute('aria-expanded', 'true');
      toggle.setAttribute('aria-label', 'Tutup navigasi');
      mobileNav.hidden = false;
      body.classList.add('menu-open');

      var firstLink = mobileNav.querySelector('a');
      if (firstLink) firstLink.focus({ preventScroll: true });
    });

    mobileNav.addEventListener('click', function (event) {
      if (event.target.closest('a')) closeMenu();
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') closeMenu();
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 900) closeMenu();
    });
  }

  /* ---- Scroll reveal ---------------------------------------------------- */

  function initReveal() {
    var revealItems = document.querySelectorAll('.reveal');

    document.querySelectorAll('.events-grid, .gallery-grid, .faq-list').forEach(function (group) {
      Array.prototype.slice.call(group.children).forEach(function (item, index) {
        item.style.transitionDelay = Math.min(index, 5) * 65 + 'ms';
      });
    });

    if (!('IntersectionObserver' in window)) {
      revealItems.forEach(function (item) { item.classList.add('is-visible'); });
      return;
    }

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    revealItems.forEach(function (item) { observer.observe(item); });
  }

  /* ---- Registration dialog ---------------------------------------------- */

  function initRegistration() {
    var dialog = document.getElementById('register-dialog');
    var form = document.getElementById('register-form');

    if (!dialog || !form || typeof dialog.showModal !== 'function') return;

    var events = {};
    var dataEl = document.getElementById('events-data');

    try {
      JSON.parse(dataEl.textContent).forEach(function (event) {
        events[event.key] = event;
      });
    } catch (error) {
      return;
    }

    var endpoint = dialog.dataset.endpoint;
    var waNumber = dialog.dataset.wa;
    var countersEndpoint = dialog.dataset.counters || 'api/counters.php';
    var defaultMax = parseInt(dialog.dataset.defaultMax, 10) || 10;
    var bankName = dialog.dataset.bank || '';
    var bankAccount = dialog.dataset.account || '';
    var bankHolder = dialog.dataset.holder || '';
    var ready = dialog.dataset.ready === '1';

    var eventSelect = document.getElementById('reg-event');
    var ticketField = document.getElementById('reg-ticket-field');
    var ticketSelect = document.getElementById('reg-ticket');
    var nameInput = document.getElementById('reg-name');
    var phoneInput = document.getElementById('reg-phone');
    var emailInput = document.getElementById('reg-email');
    var qtyInput = document.getElementById('reg-qty');
    var qtyField = document.getElementById('reg-qty-field');
    var phoneField = document.getElementById('reg-phone-field');
    var companionField = document.getElementById('reg-companion-field');
    var companionsInput = document.getElementById('reg-companions');
    var companionHint = document.getElementById('reg-companion-hint');
    var totalBox = document.getElementById('reg-total');
    var totalBreakdown = document.getElementById('reg-total-breakdown');
    var totalAmount = document.getElementById('reg-total-amount');
    var referralSelect = document.getElementById('reg-referral');
    var referralField = document.getElementById('reg-referral-field');
    var referralHint = document.getElementById('reg-referral-hint');
    var urlReferral = (new URLSearchParams(window.location.search).get('ref') || '').trim().toUpperCase();
    var referralLocked = false;
    var notesInput = document.getElementById('reg-notes');
    var consentInput = form.querySelector('input[name="consent"]');
    var honeyInput = document.getElementById('reg-website');

    var summary = document.querySelector('.reg-summary');
    var summaryTitle = document.getElementById('reg-summary-title');
    var summaryMeta = document.getElementById('reg-summary-meta');
    var summaryPrice = document.getElementById('reg-summary-price');

    var alertBox = document.getElementById('reg-alert');
    var statusNotice = document.getElementById('reg-status');
    var quotaNotice = document.getElementById('reg-quota');
    var submitBtn = document.getElementById('reg-submit');
    var submitLabel = submitBtn.querySelector('span');
    var idleLabel = submitLabel.textContent;
    var altWaLink = document.getElementById('reg-wa-link');
    var formControls = form.querySelectorAll('input, select, textarea, button');

    var successBox = document.getElementById('register-success');
    var successName = document.getElementById('reg-success-name');
    var successCode = document.getElementById('reg-success-code');
    var successWa = document.getElementById('reg-success-wa');

    var lastPayload = null;
    var sent = false;

    var proofInput = document.getElementById('reg-proof');
    var proofHint = document.getElementById('reg-proof-hint');
    var proofPreview = document.getElementById('reg-proof-preview');
    var proofThumb = document.getElementById('reg-proof-thumb');
    var proofName = document.getElementById('reg-proof-name');
    var proofSize = document.getElementById('reg-proof-size');

    var tncBox = document.getElementById('reg-tnc');
    var tncList = document.getElementById('reg-tnc-list');
    var arrivalField = document.getElementById('reg-arrival-field');
    var arrivalSelect = document.getElementById('reg-arrival');

    var compressedProof = null;
    var proofFileName = 'bukti-transfer.jpg';
    var proofJob = null;
    var proofError = false;
    var proofPreviewUrl = null;

    function formatBytes(bytes) {
      if (!bytes) return '0 KB';
      if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
      return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
    }

    function updateQuota(event) {
      var capacity = event && event.max_registrations !== null && event.max_registrations !== undefined
        ? Number(event.max_registrations)
        : null;

      if (capacity === null || isNaN(capacity)) {
        quotaNotice.hidden = true;
        quotaNotice.textContent = '';
        return;
      }

      var registered = Number(event.registered) || 0;
      var remaining = Number(event.remaining);

      if (isNaN(remaining)) {
        remaining = Math.max(0, capacity - registered);
      }

      quotaNotice.hidden = false;
      quotaNotice.classList.toggle('is-full', remaining <= 0);
      quotaNotice.textContent = remaining <= 0
        ? 'Kuota pendaftaran penuh (' + registered + ' / ' + capacity + ' peserta).'
        : 'Terdaftar ' + registered + ' / ' + capacity + ' peserta · sisa ' + remaining + '.';
    }

    function updateQuotaDom() {
      document.querySelectorAll('[data-quota-event]').forEach(function (element) {
        var event = events[element.getAttribute('data-quota-event')];

        if (!event || event.max_registrations === null || event.max_registrations === undefined) {
          return;
        }

        var capacity = Number(event.max_registrations);
        var registered = Number(event.registered) || 0;
        var remaining = event.remaining === null || event.remaining === undefined
          ? Math.max(0, capacity - registered)
          : Number(event.remaining);
        var full = event.full === true || remaining <= 0;
        var percent = capacity > 0 ? Math.min(100, Math.round((registered / capacity) * 100)) : 0;
        var registeredElement = element.querySelector('[data-quota-registered]');
        var remainingElement = element.querySelector('[data-quota-remaining]');
        var barElement = element.querySelector('[data-quota-bar]');

        if (registeredElement) {
          registeredElement.textContent = registered + ' / ' + capacity + ' peserta';
        }
        if (remainingElement) {
          remainingElement.textContent = full ? 'Penuh' : 'Sisa ' + remaining;
        }
        if (barElement) {
          barElement.style.width = percent + '%';
        }

        element.classList.toggle('event-quota--full', full);
      });
    }

    function refreshCounters() {
      var separator = countersEndpoint.indexOf('?') === -1 ? '?' : '&';

      fetch(countersEndpoint + separator + 't=' + Date.now(), {
        cache: 'no-store',
        headers: { 'Accept': 'application/json' }
      })
        .then(function (response) {
          return response.json();
        })
        .then(function (data) {
          if (!data || data.ok !== true || !data.events) return;

          Object.keys(data.events).forEach(function (key) {
            var event = events[key];
            var state = data.events[key];

            if (!event || !state) return;

            event.status = state.status || event.status;
            event.registered = Number(state.registered) || 0;
            event.max_registrations = state.capacity === null || state.capacity === undefined
              ? null
              : Number(state.capacity);
            event.remaining = state.remaining === null || state.remaining === undefined
              ? null
              : Number(state.remaining);
            event.full = state.full === true;
          });

          updateQuotaDom();

          var selected = events[eventSelect.value];

          if (selected && dialog.open && successBox.hidden) {
            updateQty(selected);
            updateQuota(selected);
            updateStatus(selected);
          }
        })
        .catch(function () {
          // Silent: the server-rendered values remain as fallback.
        });
    }

    function updateReferrals(event) {
      referralSelect.innerHTML = '';
      referralLocked = false;

      var referrals = event && event.referral_enabled && event.referrals ? event.referrals : {};
      var codes = Object.keys(referrals);

      if (!codes.length) {
        referralField.hidden = true;
        referralSelect.disabled = true;
        referralSelect.required = false;

        if (referralHint) {
          referralHint.textContent = 'Opsional. Pilih partner/komunitas yang mengajakmu.';
        }

        return;
      }

      referralField.hidden = false;
      referralSelect.disabled = false;
      referralSelect.required = false;
      referralSelect.add(new Option('Tanpa referral', ''));

      codes.forEach(function (code) {
        referralSelect.add(new Option(referrals[code] + ' (' + code + ')', code));
      });

      if (urlReferral && referrals[urlReferral]) {
        referralSelect.value = urlReferral;
        referralSelect.disabled = true;
        referralLocked = true;

        if (referralHint) {
          referralHint.textContent = 'Referral dari link: ' + referrals[urlReferral] + ' (' + urlReferral + ').';
        }
      } else {
        referralSelect.value = '';

        if (referralHint) {
          referralHint.textContent = 'Opsional. Pilih partner/komunitas yang mengajakmu.';
        }
      }
    }

    function updateStatus(event) {
      var status = event ? (event.status || 'open') : 'open';
      var isFull = !!event && (
        event.full === true ||
        (event.max_registrations !== null && event.max_registrations !== undefined && Number(event.remaining) <= 0)
      );
      var isSoldOut = !!event && event.sold_out === true;
      var isOpen = status === 'open' && !isFull && !isSoldOut;
      var stateClass = status === 'open' && (isFull || isSoldOut) ? 'full' : status;

      statusNotice.hidden = isOpen;

      if (status === 'soon') {
        statusNotice.textContent = 'Pendaftaran untuk acara ini belum dibuka.';
      } else if (status === 'closed') {
        statusNotice.textContent = 'Pendaftaran untuk acara ini sudah ditutup.';
      } else if (isFull) {
        statusNotice.textContent = 'Kuota pendaftaran untuk acara ini sudah penuh.';
      } else if (isSoldOut) {
        statusNotice.textContent = 'Tiket untuk acara ini sudah habis.';
      } else {
        statusNotice.textContent = '';
      }

      statusNotice.className = 'reg-status reg-status--' + stateClass;

      form.classList.toggle('is-event-closed', !isOpen);

      Array.prototype.forEach.call(formControls, function (control) {
        if (control === eventSelect || control === submitBtn) return;
        if (control === referralSelect && (referralLocked || referralField.hidden)) return;
        if (control.hasAttribute('data-copy')) return;
        control.disabled = !isOpen;
      });

      submitBtn.disabled = !isOpen;

      if (isOpen) {
        if (submitBtn.getAttribute('aria-busy') !== 'true') {
          submitLabel.textContent = idleLabel;
        }
      } else if (status === 'soon') {
        submitLabel.textContent = 'Belum Dibuka';
      } else if (status === 'closed') {
        submitLabel.textContent = 'Pendaftaran Ditutup';
      } else if (isSoldOut && !isFull) {
        submitLabel.textContent = 'Tiket Habis';
      } else {
        submitLabel.textContent = 'Kuota Penuh';
      }
    }

    function updateQty(event) {
      var max = event
        ? Math.max(1, parseInt(event.max_peserta, 10) || defaultMax)
        : defaultMax;

      var remaining = event && event.remaining !== null && event.remaining !== undefined
        ? parseInt(event.remaining, 10)
        : null;

      if (remaining !== null && !isNaN(remaining)) {
        max = Math.min(max, Math.max(0, remaining));
      }

      qtyInput.max = String(Math.max(1, max));

      if (max <= 1) {
        qtyField.hidden = true;
        qtyInput.required = false;
        qtyInput.value = '1';
        phoneField.classList.add('reg-field--full');
        return;
      }

      qtyField.hidden = false;
      qtyInput.required = true;
      phoneField.classList.remove('reg-field--full');

      var current = parseInt(qtyInput.value, 10) || 1;
      qtyInput.value = String(Math.min(Math.max(current, 1), max));
    }

    function parseRupiah(value) {
      return parseInt(String(value || '').replace(/\D/g, ''), 10) || 0;
    }

    function formatRupiah(value) {
      return 'Rp' + Math.round(value).toLocaleString('id-ID');
    }

    function computeTotal(event, ticketValue, qtyValue, companions) {
      var price = parseRupiah(ticketValue || (event && event.price) || '');
      var maxQty = event && event.max_peserta !== null && event.max_peserta !== undefined
        ? Math.max(1, parseInt(event.max_peserta, 10) || defaultMax)
        : defaultMax;
      var qty = Math.min(Math.max(parseInt(qtyValue, 10) || 1, 1), maxQty);
      var freePerParticipant = event && event.free_companions !== null && event.free_companions !== undefined
        ? Math.max(0, parseInt(event.free_companions, 10) || 0)
        : 1;
      var fee = event && event.companion_fee !== null && event.companion_fee !== undefined
        ? Math.max(0, parseInt(event.companion_fee, 10) || 0)
        : 0;
      var max = event && event.max_companions !== null && event.max_companions !== undefined
        ? Math.max(1, parseInt(event.max_companions, 10) || 10)
        : 1;
      var count = Math.min(Math.max(parseInt(companions, 10) || 1, 1), max);
      var free = qty * freePerParticipant;
      var extra = Math.max(0, count - free);

      return {
        price: price,
        qty: qty,
        freePerParticipant: freePerParticipant,
        free: free,
        fee: fee,
        count: count,
        extra: extra,
        total: (price * qty) + (extra * fee)
      };
    }

    function updateTotal(event) {
      if (!event || event.max_companions === null || event.max_companions === undefined || Number(event.max_companions) <= 0 || ticketField.hidden) {
        totalBox.hidden = true;
        return;
      }

      var calc = computeTotal(event, ticketSelect.value, qtyInput.value, companionsInput.value);
      var packageText = calc.qty > 1
        ? 'Paket ' + formatRupiah(calc.price) + ' × ' + calc.qty + ' peserta'
        : 'Paket ' + formatRupiah(calc.price);

      totalBreakdown.textContent = calc.extra > 0
        ? packageText + ' + ' + calc.extra + ' pendamping tambahan × ' + formatRupiah(calc.fee)
        : packageText + ' · ' + calc.free + ' pendamping gratis';
      totalAmount.textContent = formatRupiah(calc.total);
      totalBox.hidden = false;
    }

    function updateCompanions(event) {
      var max = event && event.max_companions !== null && event.max_companions !== undefined
        ? Math.max(1, parseInt(event.max_companions, 10) || 10)
        : 0;

      if (!max) {
        companionField.hidden = true;
        companionsInput.disabled = true;
        companionsInput.required = false;
        companionsInput.value = '1';
        totalBox.hidden = true;
        return;
      }

      companionField.hidden = false;
      companionsInput.disabled = false;
      companionsInput.required = true;
      companionsInput.max = String(max);

      var current = parseInt(companionsInput.value, 10) || 1;
      companionsInput.value = String(Math.min(Math.max(current, 1), max));

      var free = event.free_companions !== null && event.free_companions !== undefined
        ? Math.max(0, parseInt(event.free_companions, 10) || 0)
        : 1;
      var fee = event.companion_fee !== null && event.companion_fee !== undefined
        ? Math.max(0, parseInt(event.companion_fee, 10) || 0)
        : 0;

      companionHint.textContent = free + ' pendamping gratis per peserta. Pendamping tambahan ' + formatRupiah(fee) + '/orang.';

      updateTotal(event);
    }

    function clampCompanions() {
      var event = events[eventSelect.value];

      if (!event || event.max_companions === null || event.max_companions === undefined) {
        return;
      }

      var max = Math.max(1, parseInt(event.max_companions, 10) || 10);
      var value = parseInt(companionsInput.value, 10) || 1;
      companionsInput.value = String(Math.min(Math.max(value, 1), max));
      updateTotal(event);
    }

    function updateTnc(event) {
      tncList.innerHTML = '';

      var items = event && Array.isArray(event.tnc) ? event.tnc : [];

      if (!items.length) {
        tncBox.hidden = true;
        return;
      }

      items.forEach(function (item) {
        var li = document.createElement('li');
        li.textContent = item;
        tncList.appendChild(li);
      });

      tncBox.hidden = false;
    }

    function updateArrival(event) {
      arrivalSelect.innerHTML = '';

      var dates = event && event.arrival_dates ? event.arrival_dates : {};
      var keys = Object.keys(dates);

      if (!keys.length) {
        arrivalField.hidden = true;
        arrivalSelect.required = false;
        return;
      }

      arrivalSelect.add(new Option('Pilih tanggal kedatangan…', ''));

      keys.forEach(function (value) {
        arrivalSelect.add(new Option(dates[value], value));
      });

      arrivalField.hidden = false;
      arrivalSelect.required = true;
    }

    function setProofRequirement() {
      var event = events[eventSelect.value];
      var pending = event && event.price === 'Menyusul';

      if (!proofInput.files.length) {
        proofHint.className = 'reg-hint';
        proofHint.textContent = pending
          ? 'Opsional — HTM menyusul, bukti transfer bisa diunggah setelah harga dikonfirmasi admin.'
          : 'Opsional — JPG, PNG, atau WebP. Foto dikompres otomatis sebelum diunggah.';
      }
    }

    function resetProofState(clearInput) {
      if (proofPreviewUrl) {
        URL.revokeObjectURL(proofPreviewUrl);
        proofPreviewUrl = null;
      }

      compressedProof = null;
      proofFileName = 'bukti-transfer.jpg';
      proofJob = null;
      proofError = false;

      proofPreview.hidden = true;
      proofThumb.removeAttribute('src');
      proofName.textContent = '';
      proofSize.textContent = '';
      proofHint.className = 'reg-hint';

      if (clearInput) {
        proofInput.value = '';
        setProofRequirement();
      }
    }

    /**
     * Resize + re-encode the image in the browser before it is uploaded.
     * Max 1600px on the long edge, JPEG quality 0.78.
     */
    function compressImage(file) {
      return new Promise(function (resolve, reject) {
        var objectUrl = URL.createObjectURL(file);
        var image = new Image();

        image.onload = function () {
          URL.revokeObjectURL(objectUrl);

          try {
            var maxSide = 1600;
            var longest = Math.max(image.naturalWidth, image.naturalHeight);

            // Already small enough — skip re-encoding.
            if (file.size <= 500 * 1024 && longest <= maxSide) {
              resolve({ blob: file, name: file.name });
              return;
            }

            var scale = Math.min(1, maxSide / longest);
            var width = Math.max(1, Math.round(image.naturalWidth * scale));
            var height = Math.max(1, Math.round(image.naturalHeight * scale));

            var canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;

            var context = canvas.getContext('2d');
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, width, height);
            context.drawImage(image, 0, 0, width, height);

            canvas.toBlob(function (blob) {
              if (!blob) {
                reject(new Error('encode_failed'));
                return;
              }

              if (blob.size < file.size) {
                resolve({ blob: blob, name: 'bukti-transfer.jpg' });
              } else {
                resolve({ blob: file, name: file.name });
              }
            }, 'image/jpeg', 0.78);
          } catch (error) {
            reject(error);
          }
        };

        image.onerror = function () {
          URL.revokeObjectURL(objectUrl);
          reject(new Error('decode_failed'));
        };

        image.src = objectUrl;
      });
    }

    function priceLabel(event) {
      if (event.price === 'Menyusul') return 'HTM menyusul';
      return event.tiers.length ? 'mulai ' + event.price : event.price;
    }

    function updateSummary() {
      var event = events[eventSelect.value];

      if (!event) {
        summary.hidden = true;
        ticketSelect.innerHTML = '';
        ticketField.hidden = true;
        ticketSelect.required = false;
        updateQty(null);
        updateCompanions(null);
        updateReferrals(null);
        updateTnc(null);
        updateArrival(null);
        updateQuota(null);
        updateStatus(null);
        setProofRequirement();
        altWaLink.href = buildWaLink({});
        hideAlert();
        return;
      }

      summary.hidden = false;
      summaryTitle.textContent = event.title;
      summaryMeta.textContent = event.date + ' · ' + event.place;
      summaryPrice.textContent = priceLabel(event);

      ticketSelect.innerHTML = '';

      if (event.tiers.length) {
        var firstAvailable = null;

        event.tiers.forEach(function (tier) {
          var available = tier.available !== false;
          var option = new Option(
            tier.price + ' — ' + tier.note + (available ? '' : ' (Habis)'),
            tier.price
          );
          option.disabled = !available;
          ticketSelect.add(option);

          if (available && firstAvailable === null) {
            firstAvailable = option;
          }
        });
        ticketField.hidden = false;
        ticketSelect.required = true;
        ticketSelect.value = firstAvailable ? firstAvailable.value : '';
      } else {
        ticketField.hidden = true;
        ticketSelect.required = false;
      }

      altWaLink.href = buildWaLink({ event: event.key });
      updateQty(event);
      updateCompanions(event);
      updateReferrals(event);
      updateTnc(event);
      updateArrival(event);
      updateQuota(event);
      updateStatus(event);
      setProofRequirement();
      hideAlert();
    }

    function collect() {
      return {
        event: eventSelect.value,
        name: nameInput.value.trim(),
        phone: phoneInput.value.trim(),
        email: emailInput.value.trim(),
        qty: parseInt(qtyInput.value, 10) || 1,
        ticket: ticketField.hidden ? '' : ticketSelect.value,
        arrival_date: arrivalField.hidden ? '' : arrivalSelect.value,
        companions: companionField.hidden ? '' : companionsInput.value,
        referral: referralField.hidden ? '' : referralSelect.value,
        notes: notesInput.value.trim(),
        consent: consentInput.checked ? 1 : 0,
        website: honeyInput.value,
        source: window.location.href.slice(0, 255)
      };
    }

    function buildWaLink(payload) {
      var event = events[payload.event];
      var lines = ['Halo Admin Malang Strudel Carnival 12 👋', ''];

      if (event) {
        lines.push('Saya ingin mendaftar acara:');
        lines.push('• ' + event.title);
        lines.push('• Tanggal: ' + event.date);

        if (event.price !== 'Menyusul') {
          var price = payload.ticket ? payload.ticket : priceLabel(event);
          lines.push('• HTM: ' + price);
        }

        if (bankAccount) {
          var bankLine = [bankName, bankAccount].filter(Boolean).join(' ');

          if (bankHolder) {
            bankLine += ' a/n ' + bankHolder;
          }

          lines.push('• Transfer: ' + bankLine);
        }
      }

      lines.push('');

      if (payload.name) lines.push('Nama: ' + payload.name);
      if (payload.phone) lines.push('WhatsApp: ' + payload.phone);
      if (payload.email) lines.push('Email: ' + payload.email);
      if (payload.qty) lines.push('Jumlah peserta: ' + payload.qty);
      if (payload.ticket) lines.push('Paket: ' + payload.ticket);

      if (event && event.max_companions && payload.companions) {
        var companionCalc = computeTotal(event, payload.ticket || event.price, payload.qty || 1, payload.companions);
        lines.push('Pendamping: ' + companionCalc.count + ' (' + companionCalc.extra + ' berbayar)');
        lines.push('Total: ' + formatRupiah(companionCalc.total));
      }

      if (payload.arrival_date && event && event.arrival_dates && event.arrival_dates[payload.arrival_date]) {
        lines.push('Tanggal kedatangan: ' + event.arrival_dates[payload.arrival_date]);
      }

      if (payload.referral) {
        var referralOption = referralSelect ? referralSelect.options[referralSelect.selectedIndex] : null;
        lines.push('Referral: ' + (referralOption ? referralOption.textContent.trim() : payload.referral));
      }

      if (payload.notes) lines.push('Keterangan: ' + payload.notes);

      return 'https://wa.me/' + waNumber + '?text=' + encodeURIComponent(lines.join('\n'));
    }

    function hideAlert() {
      alertBox.hidden = true;
      alertBox.textContent = '';
    }

    function showAlert(message, waUrl) {
      alertBox.textContent = '';

      var text = document.createElement('span');
      text.textContent = message;
      alertBox.appendChild(text);

      if (waUrl) {
        alertBox.appendChild(document.createElement('br'));

        var link = document.createElement('a');
        link.href = waUrl;
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = 'Lanjutkan pendaftaran via WhatsApp →';
        alertBox.appendChild(link);
      }

      alertBox.hidden = false;

      if (typeof alertBox.scrollIntoView === 'function') {
        alertBox.scrollIntoView({ block: 'center' });
      }
    }

    function setBusy(busy) {
      submitBtn.setAttribute('aria-busy', busy ? 'true' : 'false');
      submitLabel.textContent = busy ? 'Mengirim…' : idleLabel;
    }

    function resetView() {
      form.hidden = false;
      successBox.hidden = true;
      setBusy(false);
      hideAlert();
    }

    function openDialog(key, trigger) {
      if (sent) {
        form.reset();
        resetProofState(true);
        sent = false;
      }

      resetView();

      if (key && events[key]) {
        eventSelect.value = key;
      } else if (!key) {
        eventSelect.value = '';
      }

      updateSummary();
      refreshCounters();
      document.body.classList.add('modal-open');
      dialog.showModal();
    }

    function closeDialog() {
      if (dialog.open) dialog.close();
    }

    document.addEventListener('click', function (event) {
      var trigger = event.target.closest('[data-register]');
      if (!trigger) return;

      // Let modified clicks (new tab/window) use the WhatsApp fallback href.
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;

      event.preventDefault();
      openDialog(trigger.getAttribute('data-register'), trigger);
    });

    dialog.querySelectorAll('[data-reg-close]').forEach(function (button) {
      button.addEventListener('click', closeDialog);
    });

    dialog.addEventListener('click', function (event) {
      if (event.target !== dialog) return;

      var rect = dialog.getBoundingClientRect();
      var inside = event.clientX >= rect.left && event.clientX <= rect.right
        && event.clientY >= rect.top && event.clientY <= rect.bottom;

      if (!inside) closeDialog();
    });

    dialog.addEventListener('close', function () {
      document.body.classList.remove('modal-open');
    });

    eventSelect.addEventListener('change', updateSummary);

    ticketSelect.addEventListener('change', function () {
      updateTotal(events[eventSelect.value]);
    });

    companionsInput.addEventListener('input', function () {
      updateTotal(events[eventSelect.value]);
    });

    companionsInput.addEventListener('change', clampCompanions);

    qtyInput.addEventListener('input', function () {
      updateTotal(events[eventSelect.value]);
    });

    qtyInput.addEventListener('change', function () {
      var event = events[eventSelect.value];

      if (!event) return;

      var max = Math.max(1, parseInt(event.max_peserta, 10) || defaultMax);
      var value = parseInt(qtyInput.value, 10) || 1;
      qtyInput.value = String(Math.min(Math.max(value, 1), max));
      updateTotal(event);
    });

    proofInput.addEventListener('change', function () {
      var file = proofInput.files[0];

      resetProofState(false);

      if (!file) {
        setProofRequirement();
        return;
      }

      if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
        proofInput.value = '';
        proofHint.textContent = 'Format tidak didukung. Gunakan JPG, PNG, atau WebP.';
        proofHint.className = 'reg-hint is-error';
        return;
      }

      if (file.size > 15 * 1024 * 1024) {
        proofInput.value = '';
        proofHint.textContent = 'Ukuran foto maksimal 15 MB sebelum dikompres.';
        proofHint.className = 'reg-hint is-error';
        return;
      }

      proofPreviewUrl = URL.createObjectURL(file);
      proofThumb.src = proofPreviewUrl;
      proofPreview.hidden = false;
      proofName.textContent = file.name;
      proofSize.textContent = formatBytes(file.size);
      proofHint.textContent = 'Mengompres foto…';
      proofHint.className = 'reg-hint';

      proofJob = compressImage(file)
        .then(function (result) {
          var usedOriginal = result.blob === file;

          compressedProof = result.blob;
          proofFileName = result.name;
          proofName.textContent = result.name;
          proofSize.textContent = usedOriginal
            ? formatBytes(result.blob.size) + ' · sudah optimal'
            : formatBytes(file.size) + ' → ' + formatBytes(result.blob.size);
          proofHint.textContent = 'Siap diunggah · ' + formatBytes(result.blob.size)
            + (usedOriginal ? '' : ' setelah dikompres');
          proofHint.className = 'reg-hint is-ok';
          return result;
        })
        .catch(function () {
          compressedProof = null;
          proofError = true;
          proofHint.textContent = 'Foto tidak dapat diproses. Coba file JPG, PNG, atau WebP lain.';
          proofHint.className = 'reg-hint is-error';
          return null;
        });
    });

    dialog.querySelectorAll('[data-copy]').forEach(function (button) {
      button.addEventListener('click', function () {
        copyText(button.getAttribute('data-copy') || '', button);
      });
    });

    function copyText(value, button) {
      function done() {
        var original = button.textContent;
        button.textContent = 'Tersalin';
        window.setTimeout(function () { button.textContent = original; }, 1600);
      }

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(done).catch(function () {
          legacyCopy(value, done);
        });
      } else {
        legacyCopy(value, done);
      }
    }

    function legacyCopy(value, done) {
      var field = document.createElement('textarea');
      field.value = value;
      field.setAttribute('readonly', '');
      field.style.position = 'absolute';
      field.style.left = '-9999px';
      document.body.appendChild(field);
      field.select();

      try {
        if (document.execCommand('copy')) done();
      } catch (error) {
        // ignore: clipboard is a convenience, not a requirement
      }

      document.body.removeChild(field);
    }

    form.addEventListener('submit', function (event) {
      event.preventDefault();

      if (submitBtn.getAttribute('aria-busy') === 'true') return;

      var activeEvent = events[eventSelect.value];
      var activeStatus = activeEvent ? (activeEvent.status || 'open') : 'open';

      if (activeStatus !== 'open') {
        showAlert(
          activeStatus === 'soon'
            ? 'Pendaftaran untuk acara ini belum dibuka.'
            : 'Pendaftaran untuk acara ini sudah ditutup.',
          buildWaLink(collect())
        );
        return;
      }

      if (!form.reportValidity()) return;

      var payload = collect();
      lastPayload = payload;

      if (payload.website !== '') {
        showAlert('Pendaftaran tidak dapat diproses. Silakan hubungi admin via WhatsApp.', buildWaLink(payload));
        return;
      }

      if (!ready) {
        showAlert(
          'Form Google Sheets belum terhubung. Lanjutkan lewat WhatsApp dan lampirkan bukti transfermu.',
          buildWaLink(payload)
        );
        return;
      }

      if (proofError) {
        showAlert(
          'Bukti transfer tidak dapat diproses. Coba unggah file JPG, PNG, atau WebP lain.',
          buildWaLink(payload)
        );
        return;
      }

      setBusy(true);
      hideAlert();

      Promise.resolve(proofJob)
        .then(function () {
          if (proofError) {
            throw {
              message: 'Bukti transfer tidak dapat diproses. Coba unggah file JPG, PNG, atau WebP lain.',
              waUrl: buildWaLink(payload)
            };
          }

          var body = new FormData();

          Object.keys(payload).forEach(function (key) {
            if (payload[key] !== null && payload[key] !== undefined) {
              body.append(key, payload[key]);
            }
          });

          if (compressedProof) {
            body.append('payment_proof', compressedProof, proofFileName);
          } else if (proofInput.files[0]) {
            body.append('payment_proof', proofInput.files[0]);
          }

          return fetch(endpoint, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: body
          });
        })
        .then(function (response) {
          return response.json()
            .catch(function () { return {}; })
            .then(function (data) { return { ok: response.ok, data: data }; });
        })
        .then(function (result) {
          if (!result.ok || !result.data.ok) {
            throw {
              message: result.data.message || 'Pendaftaran gagal dikirim. Silakan coba lagi.',
              waUrl: result.data.wa_url || buildWaLink(payload)
            };
          }

          showSuccess(result.data, payload);
        })
        .catch(function (error) {
          var message = error && error.message
            ? error.message
            : 'Koneksi bermasalah. Silakan coba lagi atau lanjutkan lewat WhatsApp.';

          showAlert(message, (error && error.waUrl) || buildWaLink(payload));
          setBusy(false);
        });
    });

    function showSuccess(data, payload) {
      sent = true;
      setBusy(false);

      var registeredEvent = events[payload.event];

      if (registeredEvent) {
        if (data.registered !== undefined && data.registered !== null) {
          registeredEvent.registered = data.registered;
        }
        if (data.remaining !== undefined) {
          registeredEvent.remaining = data.remaining;
        }
        if (data.capacity !== undefined) {
          registeredEvent.max_registrations = data.capacity;
        }
        registeredEvent.full = registeredEvent.max_registrations !== null
          && registeredEvent.max_registrations !== undefined
          && Number(registeredEvent.remaining) <= 0;

        updateQuotaDom();
      }

      form.hidden = true;
      successBox.hidden = false;
      successName.textContent = payload.name;

      if (data.registration_id) {
        successCode.textContent = data.registration_id;
        successCode.parentElement.hidden = false;
      } else {
        successCode.parentElement.hidden = true;
      }

      successWa.href = data.wa_url || buildWaLink(payload);

      var shell = dialog.querySelector('.reg-shell');
      if (shell) shell.scrollTop = 0;
      successBox.focus({ preventScroll: true });
    }

    refreshCounters();
  }
})();

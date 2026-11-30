<?php
// ============================================================
//  reservation.php  (replaces reservation.html)
//  The full reservation page. Pure PHP at top (none needed here
//  since all form handling is via AJAX to process_reservation.php).
//  Place this file in your project root.
// ============================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teki Monkey | Reserve</title>
    <link rel="stylesheet" href="css/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Antonio:wght@100..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Notable&display=swap" rel="stylesheet">

    <style>
        /* ── Spinner overlay while submitting ── */
        #spinnerOverlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.65);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        #spinnerOverlay.active { display: flex; }
        .spinner {
            width: 52px; height: 52px;
            border: 5px solid #333;
            border-top-color: #FAC601;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── Toast notification ── */
        #toast {
            position: fixed; bottom: 28px; left: 50%;
            transform: translateX(-50%) translateY(80px);
            background: #1f1f1f; color: white;
            padding: 13px 24px; border-radius: 10px;
            font-family: 'Inter', sans-serif; font-size: 14px;
            border-left: 4px solid #FAC601;
            box-shadow: 0 6px 24px rgba(0,0,0,0.5);
            transition: transform 0.35s ease, opacity 0.35s ease;
            opacity: 0; z-index: 10000; max-width: 90vw;
        }
        #toast.show { transform: translateX(-50%) translateY(0); opacity: 1; }
        #toast.error { border-left-color: #F62917; }

        /* Availability badge states */
        .avail-badge.unavailable {
            background: rgba(246,41,23,0.15);
            border-color: #F62917;
            color: #F62917;
        }
        .avail-badge.unavailable .avail-dot { background: #F62917; }

        /* Upload proof area */
        #proofUploadSection { margin-top: 10px; }
        #proofUploadStatus {
            margin-top: 8px; font-size: 13px;
            font-family: 'Inter', sans-serif; color: #888;
        }
        #proofUploadStatus.ok  { color: #9CAF88; }
        #proofUploadStatus.err { color: #F62917; }
    </style>
</head>

<body>

<!-- ══════════════ SPINNER ══════════════ -->
<div id="spinnerOverlay"><div class="spinner"></div></div>

<!-- ══════════════ TOAST ══════════════ -->
<div id="toast"></div>

<!-- ══════════════ HEADER ══════════════ -->
<header>
  <a href="index.php">
    <img src="images/tekiwordmark.png" id="headerlogo" alt="Teki Monkey" />
  </a>
  <nav>
    <a href="../index.html">Home</a>
    <a href="./about.html">About</a>
    <a href="./reservation.php" class="active">Reserve</a>
    <a href="./contact.html">Contact</a>
  </nav>
</header>

<!-- ══════════════ HERO ══════════════ -->
<div class="herobanner">
  <h1 class="maintitle"><span class="redtext">MAKE A</span> RESERVATION</h1>
  <br>
  <p class="hero-sub">Book your rehearsal slot in minutes. Fill in your details and lock in your session with Teki Monkey Band Rehearsal Studio.</p>
  <button class="btn-hero" onclick="openModal()">BOOK YOUR SESSION</button>
</div>

<!-- ══════════════ POLICIES ══════════════ -->
<div class="section-divider"><h2>STUDIO POLICIES &amp; INFO</h2></div>

<section class="policy-section">
  <div class="policy-card">
    <h3>Studio Rental Policies</h3>
    <ul class="policy-list">
      <li>Reservations must be made at least 24 hours in advance.</li>
      <li>A 50% deposit is required to confirm your booking.</li>
      <li>Cancellations are non-refundable. Later cancellations forfeit the deposit.</li>
      <li>A maximum of 8 people are allowed per session per room.</li>
      <li>No food or drinks allowed near instruments and equipment.</li>
      <li>Clients are responsible for any damages during their session.</li>
      <li>Please arrive 10 minutes early for setup. Session time begins at the booked hour.</li>
      <li>Smoking and alcohol are strictly prohibited inside the studio.</li>
    </ul>
  </div>

  <div class="cta-card">
    <h3>READY TO JAM?</h3>
    <p>Secure your rehearsal slot today. Available morning, afternoon, and evening sessions every day of the week.</p>
    <button class="btn-open-modal" onclick="openModal()">RESERVE YOUR SLOT</button>
  </div>
</section>

<!-- ══════════════ MODAL ══════════════ -->
<div class="modal-overlay" id="modalOverlay" onclick="handleOverlayClick(event)">
  <div class="modal" id="modalCard">

    <!-- Modal Header -->
    <div class="modal-header">
      <div class="modal-title-block">
        <h2>&#127925; BOOK YOUR SESSION</h2>
        <p id="modalStepLabel">Step 1 of 3 — Choose your date &amp; time</p>
      </div>
      <button class="modal-close" onclick="closeModal()" aria-label="Close">&#10005;</button>
    </div>

    <!-- Step Tracker -->
    <div class="step-tracker">
      <div class="step-dot active" id="dot1">1</div>
      <div class="step-line" id="line1"></div>
      <div class="step-dot" id="dot2">2</div>
      <div class="step-line" id="line2"></div>
      <div class="step-dot" id="dot3">3</div>
    </div>
    <div class="step-labels">
      <span class="step-label active" id="lbl1">Schedule</span>
      <span class="step-label" id="lbl2">Your Info</span>
      <span class="step-label" id="lbl3">Confirm</span>
    </div>

    <!-- Modal Body -->
    <div class="modal-body">

      <!-- ── STEP 1: Schedule ── -->
      <div class="step-panel visible" id="step1">

        <div class="form-row">
          <div class="form-group">
            <label for="sesDate">Date</label>
            <input type="date" id="sesDate" onchange="checkAvailability()" />
            <span class="error-msg" id="err-sesDate"></span>
          </div>
          <div class="form-group">
            <label for="sesTime">Start Time</label>
            <select id="sesTime" onchange="checkAvailability()">
              <option value="">Select time</option>
              <option>8:00 AM</option>
              <option>9:00 AM</option>
              <option>10:00 AM</option>
              <option>11:00 AM</option>
              <option>12:00 PM</option>
              <option>1:00 PM</option>
              <option>2:00 PM</option>
              <option>3:00 PM</option>
              <option>4:00 PM</option>
              <option>5:00 PM</option>
              <option>6:00 PM</option>
              <option>7:00 PM</option>
              <option>8:00 PM</option>
              <option>9:00 PM</option>
            </select>
            <span class="error-msg" id="err-sesTime"></span>
          </div>
        </div>

        <!-- Availability badge — updated by checkAvailability() via AJAX -->
        <div class="form-group" id="availBadgeWrap" style="display:none">
          <div class="avail-badge" id="availBadge">
            <div class="avail-dot" id="availDot"></div>
            <span id="availMsg">Checking availability…</span>
          </div>
        </div>

        <div class="form-group">
          <label>Duration</label>
          <div class="chip-group" id="durationChips">
            <div class="chip" onclick="selectDuration(this,'1 Hour')">1 Hour</div>
            <div class="chip" onclick="selectDuration(this,'2 Hours')">2 Hours</div>
            <div class="chip" onclick="selectDuration(this,'3 Hours')">3 Hours</div>
            <div class="chip" onclick="selectDuration(this,'4 Hours')">4 Hours</div>
            <div class="chip" onclick="selectDuration(this,'Half Day')">Half Day</div>
          </div>
          <span class="error-msg" id="err-duration"></span>
        </div>

        <div class="modal-nav">
          <button class="btn-next" onclick="goNext(1)">NEXT &rarr;</button>
        </div>
      </div>

      <!-- ── STEP 2: Your Info ── -->
      <div class="step-panel" id="step2">

        <div class="form-row">
          <div class="form-group">
            <label for="firstName">First Name</label>
            <input type="text" id="firstName" placeholder="Juan" />
            <span class="error-msg" id="err-firstName"></span>
          </div>
          <div class="form-group">
            <label for="lastName">Last Name</label>
            <input type="text" id="lastName" placeholder="dela Cruz" />
            <span class="error-msg" id="err-lastName"></span>
          </div>
        </div>

        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" placeholder="you@email.com" />
          <span class="error-msg" id="err-email"></span>
        </div>

        <div class="form-group">
          <label for="phone">Phone Number</label>
          <input type="tel" id="phone" placeholder="+63 9XX XXX XXXX" />
          <span class="error-msg" id="err-phone"></span>
        </div>

        <div class="form-group">
          <label for="bandName">Band / Artist Name</label>
          <input type="text" id="bandName" placeholder="e.g. The Riff Lords" />
          <span class="error-msg" id="err-bandName"></span>
        </div>

        <div class="form-group">
          <label for="notes">Additional Notes</label>
          <textarea id="notes" placeholder="Any special requests, equipment needs, etc."></textarea>
        </div>

        <div class="modal-nav">
          <button class="btn-back" onclick="goBack(2)">&larr; BACK</button>
          <button class="btn-next" onclick="goNext(2)">NEXT &rarr;</button>
        </div>
      </div>

      <!-- ── STEP 3: Confirm ── -->
      <div class="step-panel" id="step3">

        <div class="confirm-summary">
          <h4>&#128196;&nbsp;Booking Summary</h4>
          <div class="summary-row"><span>Date</span><span id="sum-date">—</span></div>
          <div class="summary-row"><span>Start Time</span><span id="sum-time">—</span></div>
          <div class="summary-row"><span>Duration</span><span id="sum-duration">—</span></div>
          <div class="summary-row"><span>Name</span><span id="sum-name">—</span></div>
          <div class="summary-row"><span>Email</span><span id="sum-email">—</span></div>
          <div class="summary-row"><span>Phone</span><span id="sum-phone">—</span></div>
          <div class="summary-row"><span>Band / Artist</span><span id="sum-band">—</span></div>
        </div>

        <div class="terms-row">
          <input type="checkbox" id="termsCheck" />
          <p>I have read and agree to the <a href="#">Studio Rental Policies</a>. I understand that a 50% deposit is required and that cancellations are non-refundable.</p>
        </div>
        <span class="error-msg" id="err-terms"></span>

        <div class="modal-nav" style="flex-direction:column; gap:10px;">
          <button class="btn-submit" id="btnConfirm" onclick="submitReservation()">&#10003;&nbsp;CONFIRM RESERVATION</button>
          <button class="btn-back" style="flex:none;width:100%;" onclick="goBack(3)">&larr; EDIT DETAILS</button>
        </div>
      </div>

      <!-- ── SUCCESS SCREEN ── -->
      <div class="step-panel" id="stepSuccess">
        <div class="success-screen">
          <h3>COMPLETE YOUR PAYMENT</h3>
          <p>Please scan the GCash QR code below to pay the 50% reservation deposit.</p>

          <div class="gcash-box">
            <img src="images/qrcode.jpg" alt="GCash QR Code" class="gcash-qr">
            <div class="payment-info">
              <p><strong>GCash Name:</strong> Teki Monkey Studio</p>
              <p><strong>GCash Number:</strong> 09XX XXX XXXX</p>
              <p><strong>Reference:</strong> <span id="bookingRef">TM-0000</span></p>
            </div>
          </div>

          <!-- Booking reference badge -->
          <div class="booking-ref">
            <span id="bookingRefBadge">TM-0000</span>
            <p>BOOKING REFERENCE</p>
          </div>

          <!-- Payment proof upload -->
          <div id="proofUploadSection" class="form-group" style="text-align:left; margin-top:20px;">
            <label for="proofUpload">Upload Proof of Payment</label>
            <input type="file" id="proofUpload" accept="image/*" style="color:#aaa;" />
            <p id="proofUploadStatus"></p>
          </div>

          <button class="btn-submit" id="btnUploadProof" onclick="uploadPaymentProof()" style="margin-top:10px;">
            &#8679;&nbsp;SUBMIT PAYMENT PROOF
          </button>

          <p style="margin-top:18px; font-size:13px; color:#666;">
            Please settle your 50% deposit at least 24 hours before your session to lock in your slot.
          </p>
          <br />
          <button class="btn-open-modal" style="max-width:260px;margin-top:10px;" onclick="resetModal()">BOOK ANOTHER SESSION</button>
        </div>
      </div>

    </div><!-- /modal-body -->
  </div><!-- /modal -->
</div><!-- /overlay -->

<!-- ══════════════ FOOTER ══════════════ -->
<footer>
    <img id="footerlogo" src="images/tekiicon.png" alt="">
    <h4>Teki Monkey Band Rehearsal Studio</h4>
    <hr>
    <nav>
        <a href="index.php">Home</a>
        <a href="about.php">About</a>
        <a href="reservation.php">Reserve</a>
        <a href="contact.php">Contact</a>
    </nav>
    <a href="https://www.facebook.com/profile.php?id=61580019908824" target="_blank" rel="noopener noreferrer">
        <div class="fb-row">
            <img src="images/facebook.png" alt="">
            <p>Teki Monkey Band Studio</p>
        </div>
    </a>
    <p class="footer-copyright">
        Teki Monkey Band Rehearsal Studio Website &copy; 2026. Developed by Macinas and Rafols. All Rights Reserved.
    </p>
</footer>

<!-- ══════════════ JAVASCRIPT ══════════════ -->
<script>
/* ═══════════════════════════════════════════════
   GLOBALS
═══════════════════════════════════════════════ */
let selectedDuration = '';
let currentStep      = 1;
let slotIsAvailable  = false; // Set by checkAvailability() AJAX
let confirmedBookingRef = '';  // Set after successful DB insert

/* ─────────────────────────────────────────────
   OPEN / CLOSE MODAL
───────────────────────────────────────────── */
function openModal() {
    document.getElementById('modalOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
    // Enforce min date = tomorrow (matching PHP rule: 24-hr advance)
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    document.getElementById('sesDate').min = tomorrow.toISOString().split('T')[0];
}
function closeModal() {
    document.getElementById('modalOverlay').classList.remove('active');
    document.body.style.overflow = '';
}
function handleOverlayClick(e) {
    if (e.target === document.getElementById('modalOverlay')) closeModal();
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

/* ─────────────────────────────────────────────
   TOAST NOTIFICATION
   Shows a brief pop-up message at the bottom.
───────────────────────────────────────────── */
function showToast(msg, isError = false) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className   = 'show' + (isError ? ' error' : '');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => { t.className = ''; }, 3500);
}

/* ─────────────────────────────────────────────
   DURATION CHIPS
───────────────────────────────────────────── */
function selectDuration(el, val) {
    document.querySelectorAll('.chip').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    selectedDuration = val;
    clearErr('duration');
}

/* ─────────────────────────────────────────────
   AVAILABILITY CHECK — AJAX call to PHP
   Called whenever date OR time changes.
───────────────────────────────────────────── */
let availTimer = null; // Debounce timer
function checkAvailability() {
    const date = document.getElementById('sesDate').value;
    const time = document.getElementById('sesTime').value;
    const wrap = document.getElementById('availBadgeWrap');
    const badge = document.getElementById('availBadge');
    const dot  = document.getElementById('availDot');
    const msg  = document.getElementById('availMsg');

    if (!date || !time) {
        wrap.style.display = 'none';
        slotIsAvailable    = false;
        return;
    }

    // Show badge in "checking" state
    wrap.style.display = 'block';
    badge.classList.remove('unavailable');
    msg.textContent    = 'Checking availability…';
    slotIsAvailable    = false;

    // Debounce: wait 300 ms before firing the fetch
    clearTimeout(availTimer);
    availTimer = setTimeout(async () => {
        try {
            const res  = await fetch(`check_availability.php?date=${encodeURIComponent(date)}&time=${encodeURIComponent(time)}`);
            const json = await res.json();

            if (json.available) {
                badge.classList.remove('unavailable');
                dot.style.background   = '';
                msg.textContent        = json.message;
                slotIsAvailable        = true;
            } else {
                badge.classList.add('unavailable');
                msg.textContent = json.message;
                slotIsAvailable = false;
            }
        } catch (err) {
            // Network error — let user proceed and server will validate
            msg.textContent = 'Could not check availability. Proceed and we will verify.';
            slotIsAvailable = true;
        }
    }, 300);
}

/* ─────────────────────────────────────────────
   STEP TRACKER UI
───────────────────────────────────────────── */
const stepLabels = [
    '',
    'Step 1 of 3 — Choose your date & time',
    'Step 2 of 3 — Your details',
    'Step 3 of 3 — Review & confirm'
];

function updateTracker(step) {
    for (let i = 1; i <= 3; i++) {
        const dot = document.getElementById('dot' + i);
        const lbl = document.getElementById('lbl' + i);
        dot.classList.remove('active','done');
        lbl.classList.remove('active','done');
        if (i < step) {
            dot.classList.add('done'); dot.innerHTML = '✓'; lbl.classList.add('done');
        } else if (i === step) {
            dot.classList.add('active'); dot.innerHTML = i; lbl.classList.add('active');
        } else {
            dot.innerHTML = i;
        }
    }
    for (let i = 1; i <= 2; i++) {
        document.getElementById('line' + i).classList.toggle('done', i < step);
    }
    document.getElementById('modalStepLabel').textContent = stepLabels[step] || '';
}

function showStep(n) {
    document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('visible'));
    const target = n === 'success'
        ? document.getElementById('stepSuccess')
        : document.getElementById('step' + n);
    if (target) target.classList.add('visible');
    currentStep = n;
    if (typeof n === 'number') updateTracker(n);
    document.getElementById('modalCard').scrollTop = 0;
}

/* ─────────────────────────────────────────────
   VALIDATION HELPERS
───────────────────────────────────────────── */
function clearErr(id) {
    const el    = document.getElementById('err-' + id);
    const input = document.getElementById(id);
    if (el)    el.textContent = '';
    if (input) input.classList.remove('field-error');
}
function setErr(id, msg) {
    const el    = document.getElementById('err-' + id);
    const input = document.getElementById(id);
    if (el)    el.textContent = msg;
    if (input) input.classList.add('field-error');
    return false;
}
function reqField(id, label) {
    const el = document.getElementById(id);
    if (!el) return true;
    if (!el.value.trim()) return setErr(id, label + ' is required.');
    clearErr(id);
    return true;
}

/* ─────────────────────────────────────────────
   NAVIGATION
───────────────────────────────────────────── */
function goNext(from) {
    if (from === 1) {
        let ok = true;
        ok = reqField('sesDate', 'Date')       && ok;
        ok = reqField('sesTime', 'Start time') && ok;
        if (!selectedDuration) {
            document.getElementById('err-duration').textContent = 'Please select a duration.';
            ok = false;
        } else {
            clearErr('duration');
        }
        // Warn if slot shows unavailable, but don't hard-block (server is authority)
        if (!ok) return;
        showStep(2);

    } else if (from === 2) {
        let ok = true;
        ok = reqField('firstName', 'First name')        && ok;
        ok = reqField('lastName',  'Last name')         && ok;
        const email = document.getElementById('email').value.trim();
        if (!email) {
            setErr('email','Email is required.'); ok = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            setErr('email','Enter a valid email.'); ok = false;
        } else {
            clearErr('email');
        }
        ok = reqField('phone',    'Phone number')       && ok;
        ok = reqField('bandName', 'Band/Artist name')   && ok;
        if (!ok) return;
        fillSummary();
        showStep(3);
    }
}
function goBack(from) { showStep(from - 1); }

/* ─────────────────────────────────────────────
   FILL SUMMARY (Step 3 preview)
───────────────────────────────────────────── */
function fillSummary() {
    const date      = document.getElementById('sesDate').value;
    const formatted = date
        ? new Date(date + 'T00:00').toLocaleDateString('en-PH',{weekday:'long',year:'numeric',month:'long',day:'numeric'})
        : '—';
    document.getElementById('sum-date').textContent     = formatted;
    document.getElementById('sum-time').textContent     = document.getElementById('sesTime').value    || '—';
    document.getElementById('sum-duration').textContent = selectedDuration                            || '—';
    document.getElementById('sum-name').textContent     =
        (document.getElementById('firstName').value + ' ' + document.getElementById('lastName').value).trim() || '—';
    document.getElementById('sum-email').textContent    = document.getElementById('email').value      || '—';
    document.getElementById('sum-phone').textContent    = document.getElementById('phone').value      || '—';
    document.getElementById('sum-band').textContent     = document.getElementById('bandName').value   || '—';
}

/* ─────────────────────────────────────────────
   SUBMIT RESERVATION — POST to process_reservation.php
───────────────────────────────────────────── */
async function submitReservation() {
    // Client-side terms check
    if (!document.getElementById('termsCheck').checked) {
        document.getElementById('err-terms').textContent = 'You must agree to the studio policies.';
        return;
    }
    document.getElementById('err-terms').textContent = '';

    // Disable the button to prevent double-submit
    const btn = document.getElementById('btnConfirm');
    btn.disabled = true;
    btn.textContent = 'Submitting…';

    // Show spinner
    document.getElementById('spinnerOverlay').classList.add('active');

    // Build the payload (field names match PHP $_POST keys)
    const payload = {
        sesDate:    document.getElementById('sesDate').value,
        sesTime:    document.getElementById('sesTime').value,
        duration:   selectedDuration,
        firstName:  document.getElementById('firstName').value.trim(),
        lastName:   document.getElementById('lastName').value.trim(),
        email:      document.getElementById('email').value.trim(),
        phone:      document.getElementById('phone').value.trim(),
        bandName:   document.getElementById('bandName').value.trim(),
        notes:      document.getElementById('notes').value.trim(),
        termsCheck: document.getElementById('termsCheck').checked,
    };

    try {
        const res  = await fetch('process_reservation.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify(payload),
        });
        const json = await res.json();

        if (json.success) {
            // Save the real booking ref from DB
            confirmedBookingRef = json.booking_ref;
            document.getElementById('bookingRef').textContent     = confirmedBookingRef;
            document.getElementById('bookingRefBadge').textContent = confirmedBookingRef;

            // Show success screen
            showStep('success');
            document.getElementById('modalStepLabel').textContent = 'Reservation confirmed!';
            document.querySelector('.step-tracker').style.display = 'none';
            document.querySelector('.step-labels').style.display  = 'none';

            showToast('🎉 Booking confirmed! Ref: ' + confirmedBookingRef);
        } else {
            // Server returned validation errors or conflict
            const msg = json.message
                || (json.errors ? json.errors.join(' ') : 'Something went wrong. Please try again.');
            showToast(msg, true);

            // Re-enable button
            btn.disabled    = false;
            btn.textContent = '✓ CONFIRM RESERVATION';
        }
    } catch (err) {
        showToast('Network error. Please check your connection and try again.', true);
        btn.disabled    = false;
        btn.textContent = '✓ CONFIRM RESERVATION';
    } finally {
        document.getElementById('spinnerOverlay').classList.remove('active');
    }
}

/* ─────────────────────────────────────────────
   UPLOAD PAYMENT PROOF — POST to upload_proof.php
───────────────────────────────────────────── */
async function uploadPaymentProof() {
    const fileInput = document.getElementById('proofUpload');
    const status    = document.getElementById('proofUploadStatus');

    if (!fileInput.files.length) {
        status.className = 'err';
        status.textContent = 'Please select an image file first.';
        return;
    }

    if (!confirmedBookingRef) {
        status.className = 'err';
        status.textContent = 'No booking reference found. Please complete the reservation first.';
        return;
    }

    const btn = document.getElementById('btnUploadProof');
    btn.disabled    = true;
    btn.textContent = 'Uploading…';
    status.className = '';
    status.textContent = 'Uploading your proof…';

    document.getElementById('spinnerOverlay').classList.add('active');

    // Use FormData for multipart file upload
    const formData = new FormData();
    formData.append('booking_ref', confirmedBookingRef);
    formData.append('proof_file',  fileInput.files[0]);

    try {
        const res  = await fetch('upload_proof.php', { method: 'POST', body: formData });
        const json = await res.json();

        if (json.success) {
            status.className   = 'ok';
            status.textContent = '✓ ' + json.message;
            btn.textContent    = 'PROOF SUBMITTED ✓';
            showToast('Payment proof submitted successfully!');
        } else {
            status.className   = 'err';
            status.textContent = json.message || 'Upload failed.';
            btn.disabled       = false;
            btn.textContent    = '↑ SUBMIT PAYMENT PROOF';
            showToast(json.message || 'Upload failed.', true);
        }
    } catch (err) {
        status.className   = 'err';
        status.textContent = 'Network error during upload. Please try again.';
        btn.disabled       = false;
        btn.textContent    = '↑ SUBMIT PAYMENT PROOF';
        showToast('Upload failed. Check your connection.', true);
    } finally {
        document.getElementById('spinnerOverlay').classList.remove('active');
    }
}

/* ─────────────────────────────────────────────
   RESET MODAL — clears everything for a new booking
───────────────────────────────────────────── */
function resetModal() {
    ['sesDate','sesTime','firstName','lastName','email','phone','bandName','notes'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    document.getElementById('termsCheck').checked = false;
    document.getElementById('proofUpload').value  = '';
    document.getElementById('proofUploadStatus').textContent = '';
    document.getElementById('proofUploadStatus').className   = '';

    const btnUpload = document.getElementById('btnUploadProof');
    btnUpload.disabled    = false;
    btnUpload.textContent = '↑ SUBMIT PAYMENT PROOF';

    const btnConfirm = document.getElementById('btnConfirm');
    btnConfirm.disabled    = false;
    btnConfirm.textContent = '✓ CONFIRM RESERVATION';

    selectedDuration    = '';
    confirmedBookingRef = '';
    slotIsAvailable     = false;

    document.querySelectorAll('.chip').forEach(c => c.classList.remove('selected'));
    document.getElementById('availBadgeWrap').style.display = 'none';
    document.querySelector('.step-tracker').style.display   = 'flex';
    document.querySelector('.step-labels').style.display    = 'flex';
    showStep(1);
}
</script>
</body>
</html>
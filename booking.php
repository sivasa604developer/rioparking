<?php
// booking.php - Place in C:\xampp\htdocs\PARKING\
$slotsFile = 'slots.ini';
$slots = [];
if (file_exists($slotsFile)) {
    $slots = parse_ini_file($slotsFile, true);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Parking Slot</title>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; min-height: 100vh; }

  .header {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white; padding: 16px 30px;
    display: flex; align-items: center; gap: 12px;
  }
  .header h1 { font-size: 22px; }
  .header a { color: white; text-decoration: none; font-size: 14px;
    margin-left: auto; border: 1px solid white; padding: 6px 14px; border-radius: 6px; }

  .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }

  .card { background: white; border-radius: 12px; padding: 28px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08); margin-bottom: 24px; }
  .card h2 { font-size: 18px; color: #333; margin-bottom: 20px;
    padding-bottom: 10px; border-bottom: 2px solid #f0f2f5; }

  /* Slot Grid */
  .slot-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
  .slot-card {
    border: 2px solid #e0e0e0; border-radius: 10px; padding: 16px;
    text-align: center; cursor: pointer; transition: all 0.2s;
  }
  .slot-card:hover { border-color: #667eea; background: #f8f7ff; }
  .slot-card.selected { border-color: #667eea; background: #ede9fe; }
  .slot-card.occupied { background: #fff3f3; border-color: #ffcdd2; cursor: not-allowed; opacity: 0.6; }
  .slot-card .slot-num { font-size: 24px; font-weight: 700; color: #333; }
  .slot-badge {
    display: inline-block; padding: 3px 10px; border-radius: 20px;
    font-size: 11px; font-weight: 600; margin-top: 6px;
  }
  .badge-empty { background: #e8f5e9; color: #2e7d32; }
  .badge-occupied { background: #ffebee; color: #c62828; }
  .badge-selected { background: #ede9fe; color: #5e35b1; }

  /* Form */
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .form-group { display: flex; flex-direction: column; gap: 6px; }
  .form-group.full { grid-column: 1 / -1; }
  label { font-size: 13px; font-weight: 600; color: #555; }
  input, select {
    padding: 10px 14px; border: 1.5px solid #e0e0e0; border-radius: 8px;
    font-size: 14px; outline: none; transition: border 0.2s;
  }
  input:focus, select:focus { border-color: #667eea; }

  /* Pricing */
  .pricing-box {
    background: #f8f7ff; border: 1.5px solid #ede9fe;
    border-radius: 10px; padding: 16px; margin-top: 8px;
  }
  .pricing-row { display: flex; justify-content: space-between;
    font-size: 14px; color: #555; margin-bottom: 8px; }
  .pricing-row.total { font-weight: 700; font-size: 16px; color: #333;
    border-top: 1px solid #ddd; padding-top: 8px; margin-top: 4px; }
  .rate-note { font-size: 12px; color: #888; margin-top: 6px; }

  /* Button */
  .pay-btn {
    width: 100%; padding: 14px; background: linear-gradient(135deg, #667eea, #764ba2);
    color: white; border: none; border-radius: 10px; font-size: 16px;
    font-weight: 600; cursor: pointer; transition: opacity 0.2s; margin-top: 8px;
  }
  .pay-btn:hover { opacity: 0.9; }
  .pay-btn:disabled { opacity: 0.5; cursor: not-allowed; }

  /* Success */
  .success-box {
    display: none; background: #e8f5e9; border: 2px solid #a5d6a7;
    border-radius: 12px; padding: 24px; text-align: center;
  }
  .success-box h3 { color: #2e7d32; font-size: 20px; margin-bottom: 8px; }
  .success-box p { color: #555; font-size: 14px; }
  .ticket-id { font-size: 22px; font-weight: 700; color: #5e35b1; margin: 12px 0; }

  .selected-info { font-size: 13px; color: #667eea; font-weight: 600; margin-top: 8px; }
</style>
</head>
<body>

<div class="header">
  <span style="font-size:22px">🅿</span>
  <h1>Smart Parking - Book a Slot</h1>
  <a href="dashboard.php">← Dashboard</a>
</div>

<div class="container">

  <!-- Step 1: Select Slot -->
  <div class="card">
    <h2>Step 1: Select a Parking Slot</h2>
    <div class="slot-grid">
      <?php foreach ($slots as $key => $slot):
        $num = str_replace('slot_', '', $key);
        $isOccupied = $slot['status'] === 'occupied';
      ?>
      <div class="slot-card <?= $isOccupied ? 'occupied' : '' ?>"
           id="slot-card-<?= $num ?>"
           onclick="selectSlot(<?= $num ?>, <?= $isOccupied ? 'true' : 'false' ?>)">
        <div class="slot-num"><?= $num ?></div>
        <span class="slot-badge <?= $isOccupied ? 'badge-occupied' : 'badge-empty' ?>">
          <?= $isOccupied ? 'OCCUPIED' : 'AVAILABLE' ?>
        </span>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="selected-info" id="selected-info">No slot selected</div>
  </div>

  <!-- Step 2: Details + Payment -->
  <div class="card">
    <h2>Step 2: Enter Details & Pay</h2>
    <div class="form-grid">
      <div class="form-group">
        <label>Full Name *</label>
        <input type="text" id="name" placeholder="Enter your name">
      </div>
      <div class="form-group">
        <label>Phone Number *</label>
        <input type="tel" id="phone" placeholder="10-digit mobile number" maxlength="10">
      </div>
      <div class="form-group">
        <label>Vehicle Number *</label>
        <input type="text" id="vehicle" placeholder="e.g. TN 01 AB 1234" style="text-transform:uppercase">
      </div>
      <div class="form-group">
        <label>Duration (Hours) *</label>
        <select id="hours" onchange="updatePrice()">
          <option value="1">1 Hour</option>
          <option value="2">2 Hours</option>
          <option value="3">3 Hours</option>
          <option value="4">4 Hours</option>
          <option value="6">6 Hours</option>
          <option value="12">12 Hours</option>
          <option value="24">24 Hours</option>
        </select>
      </div>
    </div>

    <!-- Pricing -->
    <div class="pricing-box" style="margin-top:16px">
      <div class="pricing-row"><span>Rate</span><span>₹20 / hour</span></div>
      <div class="pricing-row"><span>Duration</span><span id="price-hours">1 hour</span></div>
      <div class="pricing-row total"><span>Total Amount</span><span id="price-total">₹20</span></div>
      <div class="rate-note">* Payment via Razorpay (UPI / Card / Netbanking)</div>
    </div>

    <button class="pay-btn" id="pay-btn" onclick="initiatePayment()">
      💳 Pay & Confirm Booking
    </button>
  </div>

  <!-- Success Box -->
  <div class="success-box" id="success-box">
    <div style="font-size:48px">✅</div>
    <h3>Booking Confirmed!</h3>
    <div class="ticket-id" id="ticket-id">TKT-XXXXXX</div>
    <p id="success-details"></p>
    <br>
    <a href="dashboard.php" style="color:#5e35b1; font-weight:600;">← Back to Dashboard</a>
  </div>

</div>

<script>
const RATE_PER_HOUR = 20;
let selectedSlot = null;

function selectSlot(num, isOccupied) {
  if (isOccupied) return;

  // Deselect previous
  document.querySelectorAll('.slot-card').forEach(c => {
    c.classList.remove('selected');
    const badge = c.querySelector('.slot-badge');
    if (!c.classList.contains('occupied')) {
      badge.className = 'slot-badge badge-empty';
      badge.textContent = 'AVAILABLE';
    }
  });

  selectedSlot = num;
  const card = document.getElementById('slot-card-' + num);
  card.classList.add('selected');
  const badge = card.querySelector('.slot-badge');
  badge.className = 'slot-badge badge-selected';
  badge.textContent = 'SELECTED';

  document.getElementById('selected-info').textContent = 'Slot ' + num + ' selected ✓';
}

function updatePrice() {
  const hours = parseInt(document.getElementById('hours').value);
  const total = hours * RATE_PER_HOUR;
  document.getElementById('price-hours').textContent = hours + (hours === 1 ? ' hour' : ' hours');
  document.getElementById('price-total').textContent = '₹' + total;
}

function initiatePayment() {
  const name    = document.getElementById('name').value.trim();
  const phone   = document.getElementById('phone').value.trim();
  const vehicle = document.getElementById('vehicle').value.trim().toUpperCase();
  const hours   = parseInt(document.getElementById('hours').value);

  if (!selectedSlot) { alert('Please select a parking slot first!'); return; }
  if (!name)         { alert('Please enter your name!'); return; }
  if (!phone || phone.length !== 10) { alert('Please enter a valid 10-digit phone number!'); return; }
  if (!vehicle)      { alert('Please enter your vehicle number!'); return; }

  const amount = hours * RATE_PER_HOUR * 100; // Razorpay uses paise

  const options = {
    // ⚠️ REPLACE WITH YOUR RAZORPAY KEY ID
    key: 'rzp_test_XXXXXXXXXXXXXXXXXX',
    amount: amount,
    currency: 'INR',
    name: 'Smart Parking System',
    description: 'Slot ' + selectedSlot + ' - ' + hours + ' hour(s)',
    prefill: {
      name: name,
      contact: phone
    },
    theme: { color: '#667eea' },
    handler: function(response) {
      // Payment successful
      confirmBooking(name, phone, vehicle, selectedSlot, hours, amount/100, response.razorpay_payment_id);
    },
    modal: {
      ondismiss: function() {
        console.log('Payment cancelled');
      }
    }
  };

  const rzp = new Razorpay(options);
  rzp.open();
}

function confirmBooking(name, phone, vehicle, slot, hours, amount, paymentId) {
  fetch('booking_api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'confirm_booking',
      name, phone, vehicle, slot, hours, amount, paymentId
    })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      document.getElementById('ticket-id').textContent = data.ticket_id;
      document.getElementById('success-details').textContent =
        'Slot ' + slot + ' booked for ' + hours + ' hour(s) | Vehicle: ' + vehicle + ' | Payment ID: ' + paymentId;
      document.getElementById('success-box').style.display = 'block';
      document.querySelector('.container').scrollTop = 0;
      window.scrollTo(0, document.body.scrollHeight);
    }
  });
}
</script>
</body>
</html>

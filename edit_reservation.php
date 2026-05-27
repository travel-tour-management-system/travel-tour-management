<?php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: reservation.php");
    exit;
}
$reservation_id = (int)$_GET['id'];

$errors = [];
$success = null;

// fetch reservation
$stmt = $mysqli->prepare("SELECT * FROM reservations WHERE reservation_id = ?");
$stmt->bind_param("i", $reservation_id);
$stmt->execute();
$res = $stmt->get_result();
$reservation = $res->fetch_assoc();
$stmt->close();

if (!$reservation) {
    $_SESSION['error'] = "Reservation not found.";
    header("Location: reservation.php");
    exit;
}

// store previous status to detect transitions
$previous_status = $reservation['reservation_status'];

// fetch clients and tours
$clients = [];
$tours = [];
$r = $mysqli->query("SELECT client_id, name FROM clients ORDER BY name");
if ($r) { while ($row = $r->fetch_assoc()) $clients[] = $row; $r->free(); }
$r = $mysqli->query("SELECT tour_id, name, price FROM tours ORDER BY name");
if ($r) { while ($row = $r->fetch_assoc()) $tours[] = $row; $r->free(); }

/**
 * Helper to safely escape for HTML
 */
function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

/* ------------------------------
    INVOICE HELPERS
--------------------------------*/
function invoiceExists($mysqli, $booking_id) {
    $q = $mysqli->prepare("SELECT invoice_id FROM invoices WHERE booking_id=? LIMIT 1");
    if (!$q) return false;
    $q->bind_param("i", $booking_id);
    $q->execute();
    $res = $q->get_result();
    $exists = ($res && $res->num_rows > 0);
    $q->close();
    return $exists;
}

function generateInvoiceNumber($mysqli) {
    // Simple generator with a small retry loop to reduce collisions
    $tries = 0;
    do {
        $invoice_number = "INV-" . date("Y") . "-" . rand(10000, 99999);
        $q = $mysqli->prepare("SELECT invoice_id FROM invoices WHERE invoice_number = ? LIMIT 1");
        if (!$q) return $invoice_number;
        $q->bind_param("s", $invoice_number);
        $q->execute();
        $res = $q->get_result();
        $exists = ($res && $res->num_rows > 0);
        $q->close();
        $tries++;
    } while ($exists && $tries < 5);

    return $invoice_number;
}

function createInvoice($mysqli, $booking_id, $amount_due) {
    // ensure not duplicated
    if (invoiceExists($mysqli, $booking_id)) return;

    $invoice_number = generateInvoiceNumber($mysqli);

    $stmt = $mysqli->prepare("
        INSERT INTO invoices (booking_id, invoice_number, amount_due, amount_paid, payment_status, created_at)
        VALUES (?, ?, ?, 0.00, 'unpaid', NOW())
    ");
    if (!$stmt) return;
    $stmt->bind_param("isd", $booking_id, $invoice_number, $amount_due);
    $stmt->execute();
    $stmt->close();
}

/* ------------------------------
   HANDLE POST update
--------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
    $tour_id = isset($_POST['tour_id']) ? (int)$_POST['tour_id'] : 0;
    $reserved_seats = isset($_POST['reserved_seats']) ? (int)$_POST['reserved_seats'] : 1;
    $price_per_seat = isset($_POST['price_per_seat']) ? (float)$_POST['price_per_seat'] : 0.00;
    $payment_status = isset($_POST['payment_status']) ? $_POST['payment_status'] : 'unpaid';
    $reservation_status = isset($_POST['reservation_status']) ? $_POST['reservation_status'] : 'pending';

    if ($client_id <= 0) $errors[] = "Please select a client.";
    if ($tour_id <= 0) $errors[] = "Please select a tour.";
    if ($reserved_seats <= 0) $errors[] = "Reserved seats must be at least 1.";
    if ($price_per_seat < 0) $errors[] = "Invalid tour price.";

    $total_amount = round($price_per_seat * $reserved_seats, 2);

    if (empty($errors)) {
        // if updating to confirmed set confirmed_at now (if not already)
        $confirmed_at = ($reservation_status === 'confirmed' && empty($reservation['confirmed_at'])) ? date('Y-m-d H:i:s') : $reservation['confirmed_at'];

        // update reservation
        if ($confirmed_at === null) {
            $stmt = $mysqli->prepare("UPDATE reservations SET client_id=?, tour_id=?, reserved_seats=?, price_per_seat=?, total_amount=?, payment_status=?, reservation_status=? WHERE reservation_id=?");
            $stmt->bind_param("iiiddssi", $client_id, $tour_id, $reserved_seats, $price_per_seat, $total_amount, $payment_status, $reservation_status, $reservation_id);
        } else {
            $stmt = $mysqli->prepare("UPDATE reservations SET client_id=?, tour_id=?, reserved_seats=?, price_per_seat=?, total_amount=?, payment_status=?, reservation_status=?, confirmed_at=? WHERE reservation_id=?");
            $stmt->bind_param("iiiddsssi", $client_id, $tour_id, $reserved_seats, $price_per_seat, $total_amount, $payment_status, $reservation_status, $confirmed_at, $reservation_id);
        }

        if (!$stmt->execute()) {
            $errors[] = "Update failed: " . $stmt->error;
        } else {
            $stmt->close();

            // If reservation status transitioned from non-confirmed -> confirmed, create booking + invoice
            $went_confirmed = ($previous_status !== 'confirmed' && $reservation_status === 'confirmed');

            if ($went_confirmed) {
                // check if booking already exists
                $check = $mysqli->prepare("
                    SELECT booking_id FROM bookings 
                    WHERE client_id = ? AND tour_id = ? AND total_price = ? 
                    LIMIT 1
                ");
                if ($check) {
                    $check->bind_param("iid", $client_id, $tour_id, $total_amount);
                    $check->execute();
                    $result = $check->get_result();

                    if ($result && $result->num_rows === 0) {
                        // create booking
                        $ins = $mysqli->prepare("
                            INSERT INTO bookings (client_id, tour_id, participants, total_price, status, created_at, driver_id)
                            VALUES (?, ?, ?, ?, 'confirmed', NOW(), NULL)
                        ");
                        if ($ins) {
                            $ins->bind_param("iiid", $client_id, $tour_id, $reserved_seats, $total_amount);
                            $ins->execute();
                            $booking_id = $mysqli->insert_id;
                            $ins->close();

                            // create invoice for this new booking
                            if (!invoiceExists($mysqli, $booking_id)) {
                                createInvoice($mysqli, $booking_id, $total_amount);
                            }
                        }
                    } else if ($result && $result->num_rows > 0) {
                        // booking exists: ensure invoice exists
                        $existing = $result->fetch_assoc();
                        $booking_id = $existing['booking_id'];
                        if (!invoiceExists($mysqli, $booking_id)) {
                            createInvoice($mysqli, $booking_id, $total_amount);
                        }
                    }

                    $check->close();
                }
            }

            $_SESSION['success'] = "Reservation updated successfully.";
            header("Location: reservation.php");
            exit;
        }
    }

    // reload reservation with posted values so the form shows what user typed
    $reservation['client_id'] = $client_id;
    $reservation['tour_id'] = $tour_id;
    $reservation['reserved_seats'] = $reserved_seats;
    $reservation['price_per_seat'] = $price_per_seat;
    $reservation['total_amount'] = $total_amount;
    $reservation['payment_status'] = $payment_status;
    $reservation['reservation_status'] = $reservation_status;
    $reservation['confirmed_at'] = $confirmed_at;
}

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Edit Reservation #<?= h($reservation['reservation_id']) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
/* consistent styling with reservation.php */
body { font-family: Arial, sans-serif; background:#f7f9fb; color:#333; padding:20px; }
.container { max-width:900px; margin:0 auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,.06); }
.header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
h1 { margin:0; font-size:20px; }
.form-row { display:flex; gap:10px; margin-bottom:12px; }
.form-group { flex:1; display:flex; flex-direction:column; }
label { font-size:13px; margin-bottom:6px; color:#333; }
input[type="text"], input[type="number"], select { padding:8px 10px; border:1px solid #ddd; border-radius:6px; font-size:14px; }
.btn { padding:8px 14px; border-radius:6px; border:none; cursor:pointer; font-size:14px; }
.btn-primary { background:#0b73ff; color:#fff; }
.btn-ghost { background:#f0f0f0; color:#333; border:1px solid #e0e0e0; }
.alert { padding:10px; margin-bottom:12px; border-radius:6px; }
.alert-error { background:#ffeaea; color:#900; border:1px solid #f2caca; }
.alert-success { background:#e6ffef; color:#067a3a; border:1px solid #bfe9cf; }
.small { font-size:12px; color:#666; margin-top:4px; }
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Edit Reservation #<?= h($reservation['reservation_id']) ?></h1>
        <div>
            <a href="reservation.php" class="btn btn-ghost">← Back to reservations</a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $e) echo "<div>" . h($e) . "</div>"; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= h($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <form method="post" id="editReservationForm">
        <div class="form-row">
            <div class="form-group">
                <label for="client_id">Client</label>
                <select id="client_id" name="client_id" required>
                    <option value="">-- Select client --</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= (int)$c['client_id'] ?>" <?= ($reservation['client_id'] == $c['client_id']) ? 'selected' : '' ?>><?= h($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tour_id">Tour</label>
                <select id="tour_id" name="tour_id" required>
                    <option value="">-- Select tour --</option>
                    <?php foreach ($tours as $t): ?>
                        <option data-price="<?= h($t['price']) ?>" value="<?= (int)$t['tour_id'] ?>" <?= ($reservation['tour_id'] == $t['tour_id']) ? 'selected' : '' ?>><?= h($t['name']) ?> — <?= number_format($t['price'],2) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="small">Price auto-filled from tour; can be overridden.</div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="reserved_seats">Reserved seats</label>
                <input type="number" id="reserved_seats" name="reserved_seats" min="1" value="<?= h($reservation['reserved_seats']) ?>" required>
            </div>

            <div class="form-group">
                <label for="price_per_seat">Price per seat (MUR)</label>
                <input type="number" step="0.01" id="price_per_seat" name="price_per_seat" value="<?= h($reservation['price_per_seat']) ?>" required>
            </div>

            <div class="form-group">
                <label for="total_amount">Total amount (MUR)</label>
                <input type="text" id="total_amount" name="total_amount" value="<?= number_format($reservation['total_amount'],2) ?>" readonly>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="payment_status">Payment status</label>
                <select id="payment_status" name="payment_status" required>
                    <?php $ps = ['unpaid','deposit paid','paid','refunded']; foreach ($ps as $p): ?>
                        <option value="<?= $p ?>" <?= ($reservation['payment_status'] === $p) ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="reservation_status">Reservation status</label>
                <select id="reservation_status" name="reservation_status" required>
                    <?php $rs = ['pending','confirmed','cancelled']; foreach ($rs as $r): ?>
                        <option value="<?= $r ?>" <?= ($reservation['reservation_status'] === $r) ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="small">
                    Current confirmed_at: <?= $reservation['confirmed_at'] ? h($reservation['confirmed_at']) : 'N/A' ?>.
                    If you change to "confirmed", a booking will be created automatically and an invoice will be generated.
                </div>
            </div>
        </div>

        <div style="display:flex; gap:10px; margin-top:12px;">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a href="reservation.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<script>
(function(){
    const tourSelect = document.getElementById('tour_id');
    const priceInput = document.getElementById('price_per_seat');
    const seatsInput = document.getElementById('reserved_seats');
    const totalInput = document.getElementById('total_amount');

    function recalc() {
        let price = parseFloat(priceInput.value) || 0;
        let seats = parseInt(seatsInput.value) || 0;
        totalInput.value = (price * seats).toFixed(2);
    }

    tourSelect.addEventListener('change', function(){
        const opt = tourSelect.options[tourSelect.selectedIndex];
        if (opt && opt.dataset && opt.dataset.price !== undefined) {
            priceInput.value = parseFloat(opt.dataset.price).toFixed(2);
            recalc();
        }
    });

    priceInput.addEventListener('input', recalc);
    seatsInput.addEventListener('input', recalc);

    // initial calc
    recalc();
})();
</script>
</body>
</html>

<?php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';

$errors = [];
$success = null;

/* -------------------------------------
    FETCH CLIENTS + TOURS
--------------------------------------*/
$clients = [];
$tours = [];

$result = $mysqli->query("SELECT client_id, name FROM clients ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) $clients[] = $row;
    $result->free();
}

$result = $mysqli->query("SELECT tour_id, name, price FROM tours ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) $tours[] = $row;
    $result->free();
}

/* -------------------------------------
    INVOICE HELPERS
--------------------------------------*/
function generateInvoiceNumber($mysqli) {
    $attempts = 0;
    do {
        $invoice_number = "INV-" . date("Y") . "-" . rand(10000, 99999);
        $q = $mysqli->prepare("SELECT invoice_id FROM invoices WHERE invoice_number=? LIMIT 1");
        if (!$q) return $invoice_number;
        $q->bind_param("s", $invoice_number);
        $q->execute();
        $res = $q->get_result();
        $exists = ($res && $res->num_rows > 0);
        $q->close();
        $attempts++;
    } while ($exists && $attempts < 5);

    return $invoice_number;
}

/* -------------------------------------
    HANDLE FORM SUBMIT
--------------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $client_id = (int)($_POST['client_id'] ?? 0);
    $tour_id   = (int)($_POST['tour_id'] ?? 0);
    $reserved_seats = (int)($_POST['reserved_seats'] ?? 1);
    $price_per_seat = (float)($_POST['price_per_seat'] ?? 0.00);
    $payment_status = $_POST['payment_status'] ?? 'unpaid';
    $reservation_status = $_POST['reservation_status'] ?? 'pending';

    if ($client_id <= 0) $errors[] = "Please select a client.";
    if ($tour_id <= 0) $errors[] = "Please select a tour.";
    if ($reserved_seats <= 0) $errors[] = "Reserved seats must be at least 1.";
    if ($price_per_seat < 0) $errors[] = "Invalid price.";

    // total amount
    $total_amount = round($price_per_seat * $reserved_seats, 2);

    if (empty($errors)) {

        // confirmed_at only for confirmed reservations
        $confirmed_at = ($reservation_status === 'confirmed') ? date('Y-m-d H:i:s') : null;

        if ($confirmed_at === null) {
            // INSERT without confirmed_at
            $stmt = $mysqli->prepare("
                INSERT INTO reservations 
                (client_id, tour_id, reserved_seats, price_per_seat, total_amount, amount_paid, payment_status, reservation_status, reserved_at, confirmed_at) 
                VALUES (?, ?, ?, ?, ?, 0.00, ?, ?, NOW(), NULL)
            ");
            $stmt->bind_param("iiiddss", 
                $client_id, 
                $tour_id, 
                $reserved_seats, 
                $price_per_seat, 
                $total_amount, 
                $payment_status, 
                $reservation_status
            );
        } else {
            // INSERT with confirmed_at
            $stmt = $mysqli->prepare("
                INSERT INTO reservations 
                (client_id, tour_id, reserved_seats, price_per_seat, total_amount, amount_paid, payment_status, reservation_status, reserved_at, confirmed_at) 
                VALUES (?, ?, ?, ?, ?, 0.00, ?, ?, NOW(), ?)
            ");
            $stmt->bind_param("iiiddsss", 
                $client_id, 
                $tour_id, 
                $reserved_seats, 
                $price_per_seat, 
                $total_amount, 
                $payment_status, 
                $reservation_status,
                $confirmed_at
            );
        }

        if ($stmt->execute()) {
            $reservation_id = $stmt->insert_id;
            $stmt->close();

            /* -------------------------------------
                IF CONFIRMED → CREATE BOOKING + INVOICE
            --------------------------------------*/
            if ($reservation_status === "confirmed") {

                /*****************************************
                 * CREATE BOOKING
                 *****************************************/
                $bookQ = $mysqli->prepare("
                    INSERT INTO bookings 
                    (client_id, tour_id, participants, total_price, status, created_at, driver_id)
                    VALUES (?, ?, ?, ?, 'confirmed', NOW(), NULL)
                ");
                $bookQ->bind_param("iiid", 
                    $client_id, 
                    $tour_id, 
                    $reserved_seats, 
                    $total_amount
                );
                $bookQ->execute();
                $booking_id = $bookQ->insert_id;
                $bookQ->close();

                /*****************************************
                 * CREATE INVOICE
                 *****************************************/

                // Calculate invoice paid amount based on reservation payment_status
                $amount_paid_invoice = 0.00;
                $invoice_status = "unpaid";

                if ($payment_status === "paid") {
                    $amount_paid_invoice = $total_amount;
                    $invoice_status = "paid";
                }
                elseif ($payment_status === "deposit paid") {
                    // deposit = 30%
                    $amount_paid_invoice = $total_amount * 0.30;
                    $invoice_status = "partially paid";
                }
                elseif ($payment_status === "unpaid") {
                    $amount_paid_invoice = 0.00;
                    $invoice_status = "unpaid";
                }

                $invoice_number = generateInvoiceNumber($mysqli);

                $inv = $mysqli->prepare("
                    INSERT INTO invoices
                    (booking_id, invoice_number, amount_due, amount_paid, payment_status, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $inv->bind_param("isdss", 
                    $booking_id,
                    $invoice_number,
                    $total_amount,
                    $amount_paid_invoice,
                    $invoice_status
                );
                $inv->execute();
                $inv->close();
            }

            $_SESSION['success'] = "Reservation created successfully.";
            header("Location: reservation.php");
            exit;

        } else {
            $errors[] = "Insert failed: " . $stmt->error;
        }
    }
}

/* HTML escape */
function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Add Reservation</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body { font-family: Arial, sans-serif; background:#f7f9fb; color:#333; padding:20px; }
.container { max-width:900px; margin:0 auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,.06); }
.header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
h1 { margin:0; font-size:20px; }
.form-row { display:flex; gap:10px; margin-bottom:12px; }
.form-group { flex:1; display:flex; flex-direction:column; }
label { font-size:13px; margin-bottom:6px; }
input[type="text"], input[type="number"], select { padding:8px 10px; border:1px solid #ddd; border-radius:6px; font-size:14px; }
.btn { padding:8px 14px; border-radius:6px; border:none; cursor:pointer; font-size:14px; }
.btn-primary { background:#0b73ff; color:#fff; }
.btn-ghost { background:#f0f0f0; color:#333; border:1px solid #e0e0e0; }
.alert { padding:10px; margin-bottom:12px; border-radius:6px; }
.alert-error { background:#ffeaea; color:#900; border:1px solid #f2caca; }
.small { font-size:12px; color:#666; margin-top:4px; }
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Add Reservation</h1>
        <a href="reservation.php" class="btn btn-ghost">← Back</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $e) echo "<div>".h($e)."</div>"; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="form-row">
            <div class="form-group">
                <label>Client</label>
                <select name="client_id" required>
                    <option value="">-- Select client --</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= $c['client_id'] ?>"><?= h($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Tour</label>
                <select name="tour_id" id="tour_id" required>
                    <option value="">-- Select tour --</option>
                    <?php foreach ($tours as $t): ?>
                        <option value="<?= $t['tour_id'] ?>" data-price="<?= $t['price'] ?>">
                            <?= h($t['name']) ?> — <?= number_format($t['price'],2) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Reserved Seats</label>
                <input type="number" name="reserved_seats" id="reserved_seats" min="1" value="1" required>
            </div>

            <div class="form-group">
                <label>Price per Seat (MUR)</label>
                <input type="number" step="0.01" name="price_per_seat" id="price_per_seat" required>
            </div>

            <div class="form-group">
                <label>Total Amount (MUR)</label>
                <input type="text" id="total_amount" readonly>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Payment Status</label>
                <select name="payment_status">
                    <option>unpaid</option>
                    <option>deposit paid</option>
                    <option>paid</option>
                    <option>refunded</option>
                </select>
            </div>

            <div class="form-group">
                <label>Reservation Status</label>
                <select name="reservation_status">
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
                <small class="small">If confirmed → booking + invoice auto-created.</small>
            </div>
        </div>

        <button class="btn btn-primary">Add Reservation</button>
    </form>
</div>

<script>
(function(){
    const tour = document.getElementById("tour_id");
    const price = document.getElementById("price_per_seat");
    const seats = document.getElementById("reserved_seats");
    const total = document.getElementById("total_amount");

    function calc() {
        let p = parseFloat(price.value) || 0;
        let s = parseInt(seats.value) || 0;
        total.value = (p * s).toFixed(2);
    }

    tour.addEventListener("change", function(){
        const p = this.options[this.selectedIndex].dataset.price;
        price.value = parseFloat(p).toFixed(2);
        calc();
    });

    price.addEventListener("input", calc);
    seats.addEventListener("input", calc);

})();
</script>

</body>
</html>

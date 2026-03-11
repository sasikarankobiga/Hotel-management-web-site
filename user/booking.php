<?php
include '../includes/db.php';
include '../includes/auth_check.php';

/* page settings */
$pageClass = "bg-user";
$title = "Book Room";

$room_id = isset($_GET['room_id']) ? (int)($_GET['room_id']) : 0;
$user_id = $_SESSION['user_id'] ?? 0;

$error = "";
$success = "";
$room = null;
$total_price = 0;
$advance_amount = 0;

/* ======================
   GET ROOM DETAILS
====================== */
if ($room_id <= 0) {
    $error = "Invalid room selected.";
} else {
    $stmt = $conn->prepare("SELECT id, room_type, room_category, price, status FROM rooms WHERE id=? LIMIT 1");
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$room) {
        $error = "Room not found.";
    } elseif (($room['status'] ?? '') !== 'available') {
        $error = "This room is not available for booking.";
    }
}

if (isset($_POST['book']) && !$error) {

    $checkin  = trim($_POST['checkin'] ?? '');
    $checkout = trim($_POST['checkout'] ?? '');

    $today = date('Y-m-d');

    /* ======================
       DATE VALIDATION
    ====================== */
    if ($checkin === '' || $checkout === '') {
        $error = "All fields are required.";
    } elseif ($checkin < $today) {
        $error = "Check-in date must be today or a future date.";
    } elseif ($checkout < $checkin) {
        $error = "Check-out date cannot be before the check-in date.";
    } else {

        /* ======================
           CHECK ROOM AVAILABILITY
           only confirmed bookings block dates
        ====================== */
        $stmt = $conn->prepare("
            SELECT id FROM bookings
            WHERE room_id = ?
            AND status = 'confirmed'
            AND ((? < check_out) AND (? > check_in))
        ");
        $stmt->bind_param("iss", $room_id, $checkin, $checkout);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Room not available for selected dates.";
        } else {

            /* ======================
               CALCULATE TOTAL + 50% ADVANCE
               same-day booking = 1 day
            ====================== */
            $date1 = new DateTime($checkin);
            $date2 = new DateTime($checkout);
            $days  = $date1->diff($date2)->days;

            if ($days == 0) {
                $days = 1;
            }

            if ($days < 1) {
                $error = "Invalid booking duration.";
            } else {
                $price_per_day = (float)$room['price'];
                $total_price = $price_per_day * $days;
                $advance_amount = $total_price / 2;

                /* ======================
                   UPLOAD PAYMENT SLIP
                ====================== */
                $slipName = null;

                if (empty($_FILES['payment_slip']['name'])) {
                    $error = "Please upload your bank payment slip.";
                } else {
                    $uploadDir = __DIR__ . '/../uploads/payments/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }

                    $tmp       = $_FILES['payment_slip']['tmp_name'];
                    $size      = (int)($_FILES['payment_slip']['size'] ?? 0);
                    $errorCode = (int)($_FILES['payment_slip']['error'] ?? 0);
                    $ext       = strtolower(pathinfo($_FILES['payment_slip']['name'], PATHINFO_EXTENSION));
                    $allowed   = ['jpg', 'jpeg', 'png', 'pdf'];

                    if ($errorCode !== UPLOAD_ERR_OK) {
                        $error = "Payment slip upload failed. Error code: " . $errorCode;
                    } elseif (!in_array($ext, $allowed)) {
                        $error = "Only JPG, JPEG, PNG, and PDF files are allowed.";
                    } elseif ($size > 3 * 1024 * 1024) {
                        $error = "Payment slip too large. Max 3MB.";
                    } else {
                        $slipName = "pay_" . time() . "_" . rand(1000, 9999) . "." . $ext;
                        $targetPath = $uploadDir . $slipName;

                        if (!move_uploaded_file($tmp, $targetPath)) {
                            $error = "Failed to upload payment slip.";
                        }
                    }
                }

                /* ======================
                   INSERT BOOKING
                ====================== */
                if ($error === "") {
                    $insert = $conn->prepare("
                        INSERT INTO bookings 
                        (user_id, room_id, check_in, check_out, total_price, advance_amount, payment_slip, payment_status, paid_at, status, admin_status, user_status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'paid', NOW(), 'pending', 'pending', 'pending')
                    ");

                    $insert->bind_param(
                        "iissdds",
                        $user_id,
                        $room_id,
                        $checkin,
                        $checkout,
                        $total_price,
                        $advance_amount,
                        $slipName
                    );

                    if ($insert->execute()) {
                        $success = "Booking submitted successfully. Waiting for admin approval.";
                    } else {
                        $error = "Failed to save booking.";
                    }

                    $insert->close();
                }
            }
        }

        $stmt->close();
    }
}

include '../includes/header.php';
?>

<div class="mt-4">
    <form method="POST" class="card p-3" enctype="multipart/form-data">
        <h2>Book Room</h2>

        <?php if ($room): ?>
            <p><strong>Room Type:</strong> <?= htmlspecialchars($room['room_type']) ?></p>
            <p><strong>Category:</strong> <?= htmlspecialchars($room['room_category']) ?></p>
            <p><strong>Price Per Day:</strong> Rs <?= number_format((float)$room['price'], 2) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <label>Check-in Date:</label>
        <input
            type="date"
            id="checkin"
            name="checkin"
            required
            min="<?= date('Y-m-d'); ?>"
            value="<?= htmlspecialchars($_POST['checkin'] ?? '') ?>"
        >

        <label>Check-out Date:</label>
        <input
            type="date"
            id="checkout"
            name="checkout"
            required
            min="<?= date('Y-m-d'); ?>"
            value="<?= htmlspecialchars($_POST['checkout'] ?? '') ?>"
        >

        <div class="mt-3 mb-3 p-3" style="background:#f8f9fa;border-radius:8px;">
            <h5>Advance Payment Instructions</h5>
            <p class="mb-1"><strong>You must pay 50% advance payment before booking approval.</strong></p>
            <p class="mb-1"><strong>Bank Name:</strong> Bank of Ceylon</p>
            <p class="mb-1"><strong>Account Name:</strong> Find Book Relax Hotel</p>
            <p class="mb-1"><strong>Account Number:</strong> 1234567890</p>
            <p class="mb-0"><strong>Branch:</strong> Colombo</p>
        </div>

        <div id="pricePreview" class="mt-3 mb-3 p-3" style="background:#eef6ff;border-radius:8px;display:none;">
            <p class="mb-1"><strong>Booking Days:</strong> <span id="days">0</span></p>
            <p class="mb-1"><strong>Total Price:</strong> Rs <span id="total">0</span></p>
            <p class="mb-0"><strong>Advance Payment (50%):</strong> Rs <span id="advance">0</span></p>
        </div>

        <label>Upload Bank Slip:</label>
        <input type="file" name="payment_slip" accept=".jpg,.jpeg,.png,.pdf" required>

        <button type="submit" name="book" class="btn btn-primary mt-3">Submit Booking</button>
    </form>
</div>

<script>
const pricePerDay = <?= (float)($room['price'] ?? 0) ?>;

const checkinInput = document.getElementById("checkin");
const checkoutInput = document.getElementById("checkout");

const preview = document.getElementById("pricePreview");
const daysSpan = document.getElementById("days");
const totalSpan = document.getElementById("total");
const advanceSpan = document.getElementById("advance");

function calculatePrice() {
    const checkinValue = checkinInput.value;
    const checkoutValue = checkoutInput.value;

    if (!checkinValue || !checkoutValue) {
        preview.style.display = "none";
        return;
    }

    const checkin = new Date(checkinValue);
    const checkout = new Date(checkoutValue);

    let diffTime = checkout - checkin;
    let days = diffTime / (1000 * 60 * 60 * 24);

    if (days < 0) {
        preview.style.display = "none";
        return;
    }

    if (days === 0) {
        days = 1;
    }

    const total = days * pricePerDay;
    const advance = total / 2;

    daysSpan.innerText = days;
    totalSpan.innerText = total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
    advanceSpan.innerText = advance.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});

    preview.style.display = "block";
}

checkinInput.addEventListener("change", function() {
    checkoutInput.min = checkinInput.value || "<?= date('Y-m-d'); ?>";
    calculatePrice();
});

checkoutInput.addEventListener("change", calculatePrice);

window.addEventListener("load", function() {
    if (checkinInput.value) {
        checkoutInput.min = checkinInput.value;
    }
    calculatePrice();
});
</script>

<?php include '../includes/footer.php'; ?>
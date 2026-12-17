<?php
require_once 'header.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

$plate_id = $_GET['plate_id'] ?? '';
$stmt = $pdo->prepare("SELECT c.*, o.office_name, o.city, o.country FROM car c JOIN office o ON c.office_id = o.office_id WHERE c.plate_id = ?");
$stmt->execute([$plate_id]);
$car = $stmt->fetch();

if (!$car) {
    echo "<div class='msg error'>Car not found. <a href='index.php'>Back</a></div></div></body></html>";
    exit;
}

$offices = $pdo->query("SELECT * FROM office ORDER BY country, city")->fetchAll();
$pickup_date = $_POST['pickup_date'] ?? ($_GET['pickup_date'] ?? date('Y-m-d'));
$return_date = $_POST['return_date'] ?? ($_GET['return_date'] ?? date('Y-m-d', strtotime('+2 days')));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $return_office_id = (int)$_POST['return_office_id'];

    if ($car['status'] === 'Out of Service') {
        $error = "This car is currently Out of Service.";
    } elseif ($return_date < $pickup_date) {
        $error = "Return date must be on or after the pickup date.";
    } else {
        // منع الحجز المزدوج (Double Booking Check)
        $check = $pdo->prepare("SELECT COUNT(*) FROM reservation
                                WHERE plate_id = ?
                                  AND status IN ('Confirmed', 'Picked Up')
                                  AND NOT (return_date < ? OR pickup_date > ?)");
        $check->execute([$plate_id, $pickup_date, $return_date]);

        if ($check->fetchColumn() > 0) {
            $error = "Sorry! This car is already reserved during the selected dates. Please choose different dates.";
        } else {
            $days = (int)((strtotime($return_date) - strtotime($pickup_date)) / 86400) + 1;
            $total_cost = $days * $car['daily_rate'];

            $ins = $pdo->prepare("INSERT INTO reservation (customer_id, plate_id, pickup_office_id, return_office_id, pickup_date, return_date, total_cost, status)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, 'Confirmed')");
            $ins->execute([$_SESSION['customer_id'], $plate_id, $car['office_id'], $return_office_id, $pickup_date, $return_date, $total_cost]);

            header("Location: my_reservations.php?booked=1");
            exit;
        }
    }
}
?>

<div class="card" style="max-width: 580px; margin: 0 auto;">
    <h2>Reserve Car: <?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?> (<?= htmlspecialchars($car['plate_id']) ?>)</h2>
    <p>
        <strong>Specs:</strong> <?= $car['year'] ?> | <?= htmlspecialchars($car['color']) ?> | <?= $car['transmission'] ?><br>
        <strong>Pickup Office:</strong> <?= htmlspecialchars("{$car['office_name']} ({$car['city']}, {$car['country']})") ?><br>
        <strong>Daily Rate:</strong> $<?= number_format($car['daily_rate'], 2) ?> / day
    </p>

    <?php if ($error): ?><div class="msg error"><?= $error ?></div><?php endif; ?>

    <form method="POST">
        <div style="display: grid; gap: 12px;">
            <label>Pickup Date:
                <input type="date" name="pickup_date" value="<?= htmlspecialchars($pickup_date) ?>" required>
            </label>
            <label>Return Date:
                <input type="date" name="return_date" value="<?= htmlspecialchars($return_date) ?>" required>
            </label>
            <label>Return Office (You can return to any branch):
                <select name="return_office_id" required>
                    <?php foreach ($offices as $o): ?>
                        <option value="<?= $o['office_id'] ?>" <?= $o['office_id'] == $car['office_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars("{$o['country']} - {$o['city']} ({$o['office_name']})") ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn-green">Confirm Reservation</button>
        </div>
    </form>
</div>

</div></body></html>
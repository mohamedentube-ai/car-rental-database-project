<?php
require_once 'header.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

$msg = isset($_GET['booked']) ? "<div class='msg success'>Reservation confirmed! You can pay online below or at pickup.</div>" : '';

// معالجة الدفع أو الإلغاء
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res_id = (int)$_POST['reservation_id'];
    $action = $_POST['action'];

    if ($action === 'pay') {
        $method = $_POST['payment_method'] ?? 'Online';
        $stmt = $pdo->prepare("SELECT total_cost FROM reservation WHERE reservation_id = ? AND customer_id = ? AND status != 'Cancelled'");
        $stmt->execute([$res_id, $_SESSION['customer_id']]);
        $res = $stmt->fetch();

        $paid = $pdo->prepare("SELECT COUNT(*) FROM payment WHERE reservation_id = ?");
        $paid->execute([$res_id]);

        if ($res && $paid->fetchColumn() == 0) {
            $pdo->prepare("INSERT INTO payment (reservation_id, amount, payment_method) VALUES (?, ?, ?)")
                ->execute([$res_id, $res['total_cost'], $method]);
            $msg = "<div class='msg success'>Payment completed successfully!</div>";
        }
    } elseif ($action === 'cancel') {
        $pdo->prepare("UPDATE reservation SET status = 'Cancelled' WHERE reservation_id = ? AND customer_id = ? AND status = 'Confirmed'")
            ->execute([$res_id, $_SESSION['customer_id']]);
        $msg = "<div class='msg success'>Reservation cancelled.</div>";
    }
}

$stmt = $pdo->prepare("SELECT r.*, c.brand, c.model, o1.office_name AS pickup_office, o2.office_name AS return_office,
                              p.payment_id, p.payment_method, p.payment_date
                       FROM reservation r
                       JOIN car c ON r.plate_id = c.plate_id
                       JOIN office o1 ON r.pickup_office_id = o1.office_id
                       JOIN office o2 ON r.return_office_id = o2.office_id
                       LEFT JOIN payment p ON r.reservation_id = p.reservation_id
                       WHERE r.customer_id = ?
                       ORDER BY r.reservation_date DESC");
$stmt->execute([$_SESSION['customer_id']]);
$reservations = $stmt->fetchAll();
?>

<div class="card">
    <h2>My Reservations</h2>
    <?= $msg ?>
    <?php if (empty($reservations)): ?>
        <p>You have no reservations yet. <a href="index.php">Search cars now</a>.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Car (Plate)</th>
                    <th>Pickup / Return Office</th>
                    <th>Dates</th>
                    <th>Total Cost</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td><?= $r['reservation_id'] ?></td>
                        <td><?= htmlspecialchars("{$r['brand']} {$r['model']} ({$r['plate_id']})") ?></td>
                        <td><?= htmlspecialchars("{$r['pickup_office']} → {$r['return_office']}") ?></td>
                        <td><?= $r['pickup_date'] ?> to <?= $r['return_date'] ?></td>
                        <td><strong>$<?= number_format($r['total_cost'], 2) ?></strong></td>
                        <td><span class="badge b-blue"><?= $r['status'] ?></span></td>
                        <td>
                            <?php if ($r['payment_id']): ?>
                                <span class="badge b-green">Paid (<?= $r['payment_method'] ?>)</span>
                            <?php else: ?>
                                <span class="badge b-yellow">Unpaid</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$r['payment_id'] && $r['status'] !== 'Cancelled'): ?>
                                <form method="POST" style="display:inline-flex; gap:4px; align-items:center;">
                                    <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                                    <input type="hidden" name="action" value="pay">
                                    <select name="payment_method" style="width:auto; padding:4px; font-size:12px;">
                                        <option value="Online">Online</option>
                                        <option value="Card">Card</option>
                                    </select>
                                    <button type="submit" class="btn-green btn-sm">Pay</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($r['status'] === 'Confirmed' && !$r['payment_id']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn-red btn-sm">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</div></body></html>
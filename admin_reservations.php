<?php
require_once 'header.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res_id = (int)$_POST['reservation_id'];
    $action = $_POST['action'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM reservation WHERE reservation_id = ?");
    $stmt->execute([$res_id]);
    $res = $stmt->fetch();

    if ($res) {
        // استلام العربية: الحجز يبقى Picked Up والعربية تبقى Rented تلقائياً
        if ($action === 'pickup' && $res['status'] === 'Confirmed') {
            $pdo->prepare("UPDATE reservation SET status = 'Picked Up' WHERE reservation_id = ?")->execute([$res_id]);
            $pdo->prepare("UPDATE car SET status = 'Rented' WHERE plate_id = ?")->execute([$res['plate_id']]);
            $msg = "<div class='msg success'>Reservation #$res_id marked as Picked Up (Car is now Rented).</div>";
        }
        // تسليم العربية: الحجز يبقى Returned والعربية ترجع Active وتنتقل لفرع التسليم تلقائياً
        elseif ($action === 'return' && $res['status'] === 'Picked Up') {
            $pdo->prepare("UPDATE reservation SET status = 'Returned' WHERE reservation_id = ?")->execute([$res_id]);
            $pdo->prepare("UPDATE car SET status = 'Active', office_id = ? WHERE plate_id = ?")->execute([$res['return_office_id'], $res['plate_id']]);
            $msg = "<div class='msg success'>Reservation #$res_id Returned (Car is now Active at return branch).</div>";
        }
        // تسجيل الدفع من طرف الأدمن
        elseif ($action === 'pay' && $res['status'] !== 'Cancelled') {
            $check = $pdo->prepare("SELECT COUNT(*) FROM payment WHERE reservation_id = ?");
            $check->execute([$res_id]);
            if ($check->fetchColumn() == 0) {
                $method = $_POST['payment_method'] ?? 'Cash';
                $pdo->prepare("INSERT INTO payment (reservation_id, amount, payment_method) VALUES (?, ?, ?)")
                    ->execute([$res_id, $res['total_cost'], $method]);
                $msg = "<div class='msg success'>Payment recorded for Reservation #$res_id.</div>";
            }
        }
        // إلغاء الحجز
        elseif ($action === 'cancel' && $res['status'] === 'Confirmed') {
            $pdo->prepare("UPDATE reservation SET status = 'Cancelled' WHERE reservation_id = ?")->execute([$res_id]);
            $msg = "<div class='msg success'>Reservation #$res_id cancelled.</div>";
        }
    }
}

$reservations = $pdo->query("SELECT r.*, cu.full_name, cu.phone, c.brand, c.model,
                                    o1.city AS pickup_city, o2.city AS return_city,
                                    p.payment_id, p.payment_method
                             FROM reservation r
                             JOIN customer cu ON r.customer_id = cu.customer_id
                             JOIN car c ON r.plate_id = c.plate_id
                             JOIN office o1 ON r.pickup_office_id = o1.office_id
                             JOIN office o2 ON r.return_office_id = o2.office_id
                             LEFT JOIN payment p ON r.reservation_id = p.reservation_id
                             ORDER BY r.reservation_id DESC")->fetchAll();
?>

<div class="card">
    <h2>Manage Reservations (Pick Up / Return / Payment)</h2>
    <?= $msg ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Customer</th>
                <th>Car (Plate)</th>
                <th>Route</th>
                <th>Dates</th>
                <th>Total</th>
                <th>Status</th>
                <th>Payment</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reservations as $r): ?>
                <tr>
                    <td><?= $r['reservation_id'] ?></td>
                    <td><?= htmlspecialchars($r['full_name']) ?><br><small><?= htmlspecialchars($r['phone']) ?></small></td>
                    <td><?= htmlspecialchars("{$r['brand']} {$r['model']}") ?><br><small><?= htmlspecialchars($r['plate_id']) ?></small></td>
                    <td><?= htmlspecialchars("{$r['pickup_city']} → {$r['return_city']}") ?></td>
                    <td><?= $r['pickup_date'] ?><br>to <?= $r['return_date'] ?></td>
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
                        <div style="display:flex; flex-wrap:wrap; gap:5px;">
                            <?php if ($r['status'] === 'Confirmed'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                                    <input type="hidden" name="action" value="pickup">
                                    <button type="submit" class="btn-sm">Pick Up</button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn-red btn-sm">Cancel</button>
                                </form>
                            <?php elseif ($r['status'] === 'Picked Up'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                                    <input type="hidden" name="action" value="return">
                                    <button type="submit" class="btn-orange btn-sm">Return Car</button>
                                </form>
                            <?php endif; ?>

                            <?php if (!$r['payment_id'] && $r['status'] !== 'Cancelled'): ?>
                                <form method="POST" style="display:inline-flex; gap:3px;">
                                    <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                                    <input type="hidden" name="action" value="pay">
                                    <select name="payment_method" style="width:auto; padding:3px; font-size:11px;">
                                        <option value="Cash">Cash</option>
                                        <option value="Card">Card</option>
                                        <option value="Online">Online</option>
                                    </select>
                                    <button type="submit" class="btn-green btn-sm">Pay</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</div></body></html>
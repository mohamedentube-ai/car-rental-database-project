<?php
require_once 'header.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// التواريخ الافتراضية عشان التقارير تعرض نتايج فوراً أول ما تفتح الصفحة
$r1_start   = $_GET['r1_start']   ?? '2026-12-01';
$r1_end     = $_GET['r1_end']     ?? '2026-12-31';
$r2_date    = $_GET['r2_date']    ?? date('Y-m-d');
$r3_cust_id = $_GET['r3_cust_id'] ?? 1;
$r4_start   = $_GET['r4_start']   ?? '2026-12-01';
$r4_end     = $_GET['r4_end']     ?? '2026-12-31';

// التقرير 1: كل الحجوزات في فترة معينة (شاملة كل بيانات العربية والعميل)
$stmt1 = $pdo->prepare("SELECT r.reservation_id, r.pickup_date, r.return_date, r.total_cost, r.status AS res_status,
                               cu.full_name, cu.email, cu.phone, cu.license_no, cu.country,
                               c.plate_id, c.brand, c.model, c.year, c.color, c.transmission, c.daily_rate
                        FROM reservation r
                        JOIN customer cu ON r.customer_id = cu.customer_id
                        JOIN car c ON r.plate_id = c.plate_id
                        WHERE r.pickup_date BETWEEN ? AND ?
                        ORDER BY r.pickup_date ASC");
$stmt1->execute([$r1_start, $r1_end]);
$rep1 = $stmt1->fetchAll();

// التقرير 2: حالة كل العربيات في يوم محدد
$stmt2 = $pdo->prepare("SELECT c.plate_id, c.brand, c.model, c.year, o.office_name, o.city,
                               CASE
                                   WHEN EXISTS (
                                       SELECT 1 FROM reservation r
                                       WHERE r.plate_id = c.plate_id
                                         AND ? BETWEEN r.pickup_date AND r.return_date
                                         AND r.status IN ('Confirmed', 'Picked Up', 'Returned')
                                   ) THEN 'Rented / Reserved'
                                   WHEN c.status = 'Out of Service' THEN 'Out of Service'
                                   ELSE 'Available'
                               END AS status_on_date
                        FROM car c
                        JOIN office o ON c.office_id = o.office_id
                        ORDER BY c.plate_id");
$stmt2->execute([$r2_date]);
$rep2 = $stmt2->fetchAll();

// التقرير 3: كل حجوزات عميل معين (بيانات العميل + موديل العربية + Plate ID)
$customers = $pdo->query("SELECT customer_id, full_name, email FROM customer ORDER BY full_name")->fetchAll();
$stmt3 = $pdo->prepare("SELECT cu.full_name, cu.email, cu.phone, cu.license_no,
                               r.reservation_id, r.pickup_date, r.return_date, r.total_cost, r.status,
                               c.brand, c.model, c.plate_id
                        FROM customer cu
                        JOIN reservation r ON cu.customer_id = r.customer_id
                        JOIN car c ON r.plate_id = c.plate_id
                        WHERE cu.customer_id = ?
                        ORDER BY r.reservation_date DESC");
$stmt3->execute([$r3_cust_id]);
$rep3 = $stmt3->fetchAll();

// التقرير 4: المدفوعات اليومية خلال فترة معينة
$stmt4 = $pdo->prepare("SELECT DATE(p.payment_date) AS pay_day,
                               COUNT(p.payment_id) AS total_transactions,
                               SUM(p.amount) AS daily_total
                        FROM payment p
                        WHERE DATE(p.payment_date) BETWEEN ? AND ?
                        GROUP BY DATE(p.payment_date)
                        ORDER BY pay_day ASC");
$stmt4->execute([$r4_start, $r4_end]);
$rep4 = $stmt4->fetchAll();
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
    <h2 style="margin:0;">System Reports</h2>
    <button onclick="window.print()" class="btn-orange" style="width:auto;">Print Reports</button>
</div>

<!-- Report 1 -->
<div class="card">
    <h3>1. All Reservations Within a Period (Car &amp; Customer Info)</h3>
    <form method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <input type="hidden" name="r2_date" value="<?= htmlspecialchars($r2_date) ?>">
        <input type="hidden" name="r3_cust_id" value="<?= htmlspecialchars($r3_cust_id) ?>">
        <input type="hidden" name="r4_start" value="<?= htmlspecialchars($r4_start) ?>">
        <input type="hidden" name="r4_end" value="<?= htmlspecialchars($r4_end) ?>">
        <label>From: <input type="date" name="r1_start" value="<?= htmlspecialchars($r1_start) ?>" style="width:auto;"></label>
        <label>To: <input type="date" name="r1_end" value="<?= htmlspecialchars($r1_end) ?>" style="width:auto;"></label>
        <button type="submit" style="width:auto;">Filter</button>
    </form>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Dates</th>
                <th>Customer Info</th>
                <th>Car Info</th>
                <th>Total / Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rep1)): ?>
                <tr><td colspan="5">No reservations in this period.</td></tr>
            <?php else: foreach ($rep1 as $row): ?>
                <tr>
                    <td><?= $row['reservation_id'] ?></td>
                    <td><?= $row['pickup_date'] ?> to <?= $row['return_date'] ?></td>
                    <td><?= htmlspecialchars("{$row['full_name']} | {$row['email']} | {$row['phone']} | Lic: {$row['license_no']} ({$row['country']})") ?></td>
                    <td><?= htmlspecialchars("{$row['plate_id']} - {$row['brand']} {$row['model']} ({$row['year']}, {$row['color']}, {$row['transmission']}, \${$row['daily_rate']}/d)") ?></td>
                    <td><strong>$<?= number_format($row['total_cost'], 2) ?></strong> <span class="badge b-blue"><?= $row['res_status'] ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Report 2 -->
<div class="card">
    <h3>2. Status of All Cars on a Specific Day</h3>
    <form method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <input type="hidden" name="r1_start" value="<?= htmlspecialchars($r1_start) ?>">
        <input type="hidden" name="r1_end" value="<?= htmlspecialchars($r1_end) ?>">
        <input type="hidden" name="r3_cust_id" value="<?= htmlspecialchars($r3_cust_id) ?>">
        <input type="hidden" name="r4_start" value="<?= htmlspecialchars($r4_start) ?>">
        <input type="hidden" name="r4_end" value="<?= htmlspecialchars($r4_end) ?>">
        <label>Select Day: <input type="date" name="r2_date" value="<?= htmlspecialchars($r2_date) ?>" style="width:auto;"></label>
        <button type="submit" style="width:auto;">Check Status</button>
    </form>
    <table>
        <thead>
            <tr>
                <th>Plate ID</th>
                <th>Car</th>
                <th>Year</th>
                <th>Office</th>
                <th>Status on <?= htmlspecialchars($r2_date) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rep2 as $row): ?>
                <?php
                    $b = $row['status_on_date'] === 'Available' ? 'b-green' : ($row['status_on_date'] === 'Out of Service' ? 'b-red' : 'b-yellow');
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['plate_id']) ?></strong></td>
                    <td><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?></td>
                    <td><?= $row['year'] ?></td>
                    <td><?= htmlspecialchars("{$row['office_name']} ({$row['city']})") ?></td>
                    <td><span class="badge <?= $b ?>"><?= $row['status_on_date'] ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Report 3 -->
<div class="card">
    <h3>3. All Reservations of a Specific Customer</h3>
    <form method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <input type="hidden" name="r1_start" value="<?= htmlspecialchars($r1_start) ?>">
        <input type="hidden" name="r1_end" value="<?= htmlspecialchars($r1_end) ?>">
        <input type="hidden" name="r2_date" value="<?= htmlspecialchars($r2_date) ?>">
        <input type="hidden" name="r4_start" value="<?= htmlspecialchars($r4_start) ?>">
        <input type="hidden" name="r4_end" value="<?= htmlspecialchars($r4_end) ?>">
        <select name="r3_cust_id" style="width:auto;">
            <?php foreach ($customers as $cu): ?>
                <option value="<?= $cu['customer_id'] ?>" <?= $r3_cust_id == $cu['customer_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars("{$cu['full_name']} ({$cu['email']})") ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" style="width:auto;">Show Customer Reservations</button>
    </form>
    <table>
        <thead>
            <tr>
                <th>Customer Info</th>
                <th>Res #</th>
                <th>Car Model</th>
                <th>Plate ID</th>
                <th>Dates</th>
                <th>Total / Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rep3)): ?>
                <tr><td colspan="6">This customer has no reservations.</td></tr>
            <?php else: foreach ($rep3 as $row): ?>
                <tr>
                    <td><?= htmlspecialchars("{$row['full_name']} | {$row['email']} | {$row['phone']} | Lic: {$row['license_no']}") ?></td>
                    <td><?= $row['reservation_id'] ?></td>
                    <td><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?></td>
                    <td><strong><?= htmlspecialchars($row['plate_id']) ?></strong></td>
                    <td><?= $row['pickup_date'] ?> to <?= $row['return_date'] ?></td>
                    <td>$<?= number_format($row['total_cost'], 2) ?> <span class="badge b-blue"><?= $row['status'] ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Report 4 -->
<div class="card">
    <h3>4. Daily Payments Within a Specific Period</h3>
    <form method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <input type="hidden" name="r1_start" value="<?= htmlspecialchars($r1_start) ?>">
        <input type="hidden" name="r1_end" value="<?= htmlspecialchars($r1_end) ?>">
        <input type="hidden" name="r2_date" value="<?= htmlspecialchars($r2_date) ?>">
        <input type="hidden" name="r3_cust_id" value="<?= htmlspecialchars($r3_cust_id) ?>">
        <label>From: <input type="date" name="r4_start" value="<?= htmlspecialchars($r4_start) ?>" style="width:auto;"></label>
        <label>To: <input type="date" name="r4_end" value="<?= htmlspecialchars($r4_end) ?>" style="width:auto;"></label>
        <button type="submit" style="width:auto;">Show Payments</button>
    </form>
    <table>
        <thead>
            <tr>
                <th>Payment Day</th>
                <th>Number of Payments</th>
                <th>Daily Total</th>
            </tr>
        </thead>
        <tbody>
            <?php $grand_total = 0; ?>
            <?php if (empty($rep4)): ?>
                <tr><td colspan="3">No payments in this period.</td></tr>
            <?php else: foreach ($rep4 as $row): $grand_total += $row['daily_total']; ?>
                <tr>
                    <td><strong><?= $row['pay_day'] ?></strong></td>
                    <td><?= $row['total_transactions'] ?></td>
                    <td><strong>$<?= number_format($row['daily_total'], 2) ?></strong></td>
                </tr>
            <?php endforeach; ?>
                <tr style="background:#f1f5f9;">
                    <td colspan="2"><strong>Grand Total</strong></td>
                    <td><strong>$<?= number_format($grand_total, 2) ?></strong></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</div></body></html>
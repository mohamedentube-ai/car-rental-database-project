<?php
require_once 'header.php';

$offices = $pdo->query("SELECT * FROM office ORDER BY country, city")->fetchAll();

// قراءة قيم البحث
$office_id    = $_GET['office_id'] ?? '';
$brand        = trim($_GET['brand'] ?? '');
$model        = trim($_GET['model'] ?? '');
$year         = $_GET['year'] ?? '';
$color        = trim($_GET['color'] ?? '');
$transmission = $_GET['transmission'] ?? '';
$max_rate     = $_GET['max_rate'] ?? '';
$pickup_date  = $_GET['pickup_date'] ?? '';
$return_date  = $_GET['return_date'] ?? '';

$sql = "SELECT c.*, o.office_name, o.country, o.city
        FROM car c
        JOIN office o ON c.office_id = o.office_id
        WHERE c.status != 'Out of Service'";
$params = [];

if ($pickup_date && $return_date) {
    $sql .= " AND c.plate_id NOT IN (
                SELECT plate_id FROM reservation
                WHERE status IN ('Confirmed', 'Picked Up')
                  AND NOT (return_date < ? OR pickup_date > ?)
              )";
    $params[] = $pickup_date;
    $params[] = $return_date;
} else {
    $sql .= " AND c.status = 'Active'";
}

if ($office_id !== '')    { $sql .= " AND c.office_id = ?";     $params[] = $office_id; }
if ($brand !== '')        { $sql .= " AND c.brand LIKE ?";      $params[] = "%$brand%"; }
if ($model !== '')        { $sql .= " AND c.model LIKE ?";      $params[] = "%$model%"; }
if ($year !== '')         { $sql .= " AND c.year = ?";          $params[] = $year; }
if ($color !== '')        { $sql .= " AND c.color LIKE ?";      $params[] = "%$color%"; }
if ($transmission !== '') { $sql .= " AND c.transmission = ?";  $params[] = $transmission; }
if ($max_rate !== '')     { $sql .= " AND c.daily_rate <= ?";   $params[] = $max_rate; }

$sql .= " ORDER BY c.daily_rate ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cars = $stmt->fetchAll();
?>

<div class="card">
    <h2>Search Available Cars Worldwide</h2>
    <form method="GET">
        <div class="grid">
            <label style="font-size:12px; color:#475569;">Office / Location
                <select name="office_id">
                    <option value="">All Offices (Worldwide)</option>
                    <?php foreach ($offices as $o): ?>
                        <option value="<?= $o['office_id'] ?>" <?= $office_id == $o['office_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars("{$o['country']} - {$o['city']} ({$o['office_name']})") ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="font-size:12px; color:#475569;">Brand
                <input type="text" name="brand" placeholder="e.g., Toyota" value="<?= htmlspecialchars($brand) ?>">
            </label>
            <label style="font-size:12px; color:#475569;">Model
                <input type="text" name="model" placeholder="e.g., Corolla" value="<?= htmlspecialchars($model) ?>">
            </label>
            <label style="font-size:12px; color:#475569;">Year
                <input type="number" name="year" min="1990" max="2030" placeholder="e.g., 2024" value="<?= htmlspecialchars($year) ?>">
            </label>
            <label style="font-size:12px; color:#475569;">Color
                <input type="text" name="color" placeholder="e.g., White" value="<?= htmlspecialchars($color) ?>">
            </label>
            <label style="font-size:12px; color:#475569;">Transmission
                <select name="transmission">
                    <option value="">Any</option>
                    <option value="Automatic" <?= $transmission === 'Automatic' ? 'selected' : '' ?>>Automatic</option>
                    <option value="Manual" <?= $transmission === 'Manual' ? 'selected' : '' ?>>Manual</option>
                </select>
            </label>
            <label style="font-size:12px; color:#475569;">Max Daily Rate ($)
                <input type="number" step="0.01" min="0" name="max_rate" placeholder="e.g., 100" value="<?= htmlspecialchars($max_rate) ?>">
            </label>
            <label style="font-size:12px; color:#475569;">Pickup Date
                <input type="date" name="pickup_date" value="<?= htmlspecialchars($pickup_date) ?>">
            </label>
            <label style="font-size:12px; color:#475569;">Return Date
                <input type="date" name="return_date" value="<?= htmlspecialchars($return_date) ?>">
            </label>
        </div>
        <div style="margin-top: 12px; display: flex; gap: 10px;">
            <button type="submit" style="width: auto;">Search Cars</button>
            <a href="index.php" class="btn btn-orange" style="width: auto;">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <h3>Available Cars (<?= count($cars) ?>)</h3>
    <?php if (empty($cars)): ?>
        <p>No available cars match your search criteria.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Plate ID</th>
                    <th>Car</th>
                    <th>Year</th>
                    <th>Color</th>
                    <th>Transmission</th>
                    <th>Office / Location</th>
                    <th>Rate/Day</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cars as $car): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($car['plate_id']) ?></strong></td>
                        <td><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></td>
                        <td><?= $car['year'] ?></td>
                        <td><?= htmlspecialchars($car['color']) ?></td>
                        <td><?= $car['transmission'] ?></td>
                        <td><?= htmlspecialchars("{$car['city']}, {$car['country']}") ?></td>
                        <td><strong>$<?= number_format($car['daily_rate'], 2) ?></strong></td>
                        <td>
                            <?php if (isset($_SESSION['customer_id'])): ?>
                                <a class="btn btn-green btn-sm" href="reserve.php?plate_id=<?= urlencode($car['plate_id']) ?>&pickup_date=<?= urlencode($pickup_date) ?>&return_date=<?= urlencode($return_date) ?>">Reserve</a>
                            <?php elseif (!isset($_SESSION['admin_id'])): ?>
                                <a class="btn btn-sm" href="login.php">Login to Reserve</a>
                            <?php else: ?>
                                <span class="badge b-blue">Admin View</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</div></body></html>
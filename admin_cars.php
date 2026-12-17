<?php
require_once 'header.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. إضافة عربية جديدة
    if ($action === 'add_car') {
        try {
            $stmt = $pdo->prepare("INSERT INTO car (plate_id, office_id, brand, model, year, color, transmission, daily_rate, status)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                strtoupper(trim($_POST['plate_id'])),
                (int)$_POST['office_id'],
                trim($_POST['brand']),
                trim($_POST['model']),
                (int)$_POST['year'],
                trim($_POST['color']),
                $_POST['transmission'],
                (float)$_POST['daily_rate'],
                $_POST['status']
            ]);
            $msg = "<div class='msg success'>New car registered successfully!</div>";
        } catch (PDOException $e) {
            $msg = "<div class='msg error'>Error: Plate ID already exists!</div>";
        }
    }

    // 2. تحديث حالة العربية
    if ($action === 'update_status') {
        $stmt = $pdo->prepare("UPDATE car SET status = ? WHERE plate_id = ?");
        $stmt->execute([$_POST['status'], $_POST['plate_id']]);
        $msg = "<div class='msg success'>Car status updated successfully!</div>";
    }

    // 3. إضافة فرع جديد (Multiple Offices)
    if ($action === 'add_office') {
        $stmt = $pdo->prepare("INSERT INTO office (office_name, country, city, phone) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            trim($_POST['office_name']),
            trim($_POST['country']),
            trim($_POST['city']),
            trim($_POST['phone'])
        ]);
        $msg = "<div class='msg success'>New office added successfully!</div>";
    }
}

$offices = $pdo->query("SELECT * FROM office ORDER BY country, city")->fetchAll();
$cars = $pdo->query("SELECT c.*, o.office_name, o.city, o.country
                     FROM car c
                     JOIN office o ON c.office_id = o.office_id
                     ORDER BY c.plate_id")->fetchAll();
?>

<?= $msg ?>

<div class="card">
    <h2>Register New Car</h2>
    <form method="POST">
        <input type="hidden" name="action" value="add_car">
        <div class="grid">
            <input type="text" name="plate_id" placeholder="Plate ID (e.g., EG-505)" required>
            <select name="office_id" required>
                <option value="">Select Office</option>
                <?php foreach ($offices as $o): ?>
                    <option value="<?= $o['office_id'] ?>"><?= htmlspecialchars("{$o['country']} - {$o['city']} ({$o['office_name']})") ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="brand" placeholder="Brand (e.g., BMW)" required>
            <input type="text" name="model" placeholder="Model (e.g., 320i)" required>
            <input type="number" name="year" placeholder="Year" min="1990" max="2030" value="2025" required>
            <input type="text" name="color" placeholder="Color" required>
            <select name="transmission" required>
                <option value="Automatic">Automatic</option>
                <option value="Manual">Manual</option>
            </select>
            <input type="number" step="0.01" min="1" name="daily_rate" placeholder="Daily Rate ($)" required>
            <select name="status">
                <option value="Active">Active</option>
                <option value="Out of Service">Out of Service</option>
                <option value="Rented">Rented</option>
            </select>
        </div>
        <button type="submit" class="btn-green" style="width:auto; margin-top:12px;">Register Car</button>
    </form>
</div>

<div class="card">
    <h3>All Cars &amp; Status Management (<?= count($cars) ?>)</h3>
    <table>
        <thead>
            <tr>
                <th>Plate ID</th>
                <th>Car</th>
                <th>Year / Color</th>
                <th>Transmission</th>
                <th>Office</th>
                <th>Rate/Day</th>
                <th>Status</th>
                <th>Update Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cars as $c): ?>
                <?php
                    $badge = $c['status'] === 'Active' ? 'b-green' : ($c['status'] === 'Rented' ? 'b-yellow' : 'b-red');
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($c['plate_id']) ?></strong></td>
                    <td><?= htmlspecialchars($c['brand'] . ' ' . $c['model']) ?></td>
                    <td><?= $c['year'] ?> / <?= htmlspecialchars($c['color']) ?></td>
                    <td><?= $c['transmission'] ?></td>
                    <td><?= htmlspecialchars("{$c['city']}, {$c['country']}") ?></td>
                    <td>$<?= number_format($c['daily_rate'], 2) ?></td>
                    <td><span class="badge <?= $badge ?>"><?= $c['status'] ?></span></td>
                    <td>
                        <form method="POST" style="display:inline-flex; gap:6px; align-items:center;">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="plate_id" value="<?= htmlspecialchars($c['plate_id']) ?>">
                            <select name="status" style="width:auto; padding:4px; font-size:12px;">
                                <option value="Active" <?= $c['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                <option value="Rented" <?= $c['status'] === 'Rented' ? 'selected' : '' ?>>Rented</option>
                                <option value="Out of Service" <?= $c['status'] === 'Out of Service' ? 'selected' : '' ?>>Out of Service</option>
                            </select>
                            <button type="submit" class="btn-sm">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Add New Office (Worldwide Branches)</h3>
    <form method="POST">
        <input type="hidden" name="action" value="add_office">
        <div class="grid">
            <input type="text" name="office_name" placeholder="Office Name" required>
            <input type="text" name="country" placeholder="Country" required>
            <input type="text" name="city" placeholder="City" required>
            <input type="text" name="phone" placeholder="Phone Number" required>
        </div>
        <button type="submit" style="width:auto; margin-top:12px;">Add Office</button>
    </form>
</div>

</div></body></html>
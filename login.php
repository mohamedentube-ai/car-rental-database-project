<?php
require_once 'header.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier']);
    $password   = $_POST['password'];

    // 1. Check Admin first
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->execute([$identifier]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        header("Location: admin_cars.php");
        exit;
    }

    // 2. Check Customer
    $stmt = $pdo->prepare("SELECT * FROM customer WHERE email = ?");
    $stmt->execute([$identifier]);
    $customer = $stmt->fetch();

    if ($customer && password_verify($password, $customer['password_hash'])) {
        $_SESSION['customer_id'] = $customer['customer_id'];
        $_SESSION['customer_name'] = $customer['full_name'];
        header("Location: index.php");
        exit;
    }

    $error = "Invalid email/username or password!";
}
?>

<div class="card" style="max-width: 420px; margin: 0 auto;">
    <h2>Login (Customer / Admin)</h2>
    <?php if ($error): ?><div class="msg error"><?= $error ?></div><?php endif; ?>
    <form method="POST">
        <div style="display: grid; gap: 12px;">
            <input type="text" name="identifier" placeholder="Email (Customer) or Username (Admin)" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </div>
    </form>
    <p style="font-size: 13px; color: #64748b; margin-top: 15px;">
        <strong>Demo Accounts (Password: <code>password</code>):</strong><br>
        Admin: <code>admin</code> | Customer: <code>omar@test.com</code>
    </p>
</div>

</div></body></html>
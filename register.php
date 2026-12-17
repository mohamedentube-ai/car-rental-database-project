<?php
require_once 'header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name  = trim($_POST['full_name']);
    $email      = trim($_POST['email']);
    $phone      = trim($_POST['phone']);
    $license_no = trim($_POST['license_no']);
    $country    = trim($_POST['country']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {$msg = "<div class='msg error'>Please enter a valid email address (e.g., name@gmail.com).</div>";
    } else {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        try {
            $stmt =$pdo->prepare("INSERT INTO customer (full_name, email, password_hash, phone, license_no, country) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$full_name, $email,$password, $phone,$license_no, $country]);$msg = "<div class='msg success'>Account created successfully! <a href='login.php'>Login now</a></div>";
        } catch (PDOException $e) {$msg = "<div class='msg error'>Email or License Number already exists!</div>";
        }
    }
}
?>

<div class="card" style="max-width: 500px; margin: 0 auto;">
    <h2>Create Customer Account</h2>
    <?= $msg ?>
    <form method="POST">
        <div style="display: grid; gap: 12px;">
            <input type="text" name="full_name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email Address (e.g., name@gmail.com)" pattern="[^@\s]+@[^@\s]+\.[^@\s]+" title="Enter a valid email like name@gmail.com" required>
            <input type="password" name="password" placeholder="Password" required minlength="4">
            <input type="text" name="phone" placeholder="Phone Number" required>
            <input type="text" name="license_no" placeholder="Driver License No." required>
            <input type="text" name="country" placeholder="Country (e.g., Egypt, UAE, UK)" required>
            <button type="submit">Register</button>
        </div>
    </form>
</div>

</div></body></html>
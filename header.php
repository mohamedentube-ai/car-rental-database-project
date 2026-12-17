<?php require_once 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Rental System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
    <a href="index.php" class="brand">CarRental Global</a>
    <div>
        <a href="index.php">Search Cars</a>
        <?php if (isset($_SESSION['admin_id'])): ?>
            <a href="admin_cars.php">Manage Cars</a>
            <a href="admin_reservations.php">Reservations</a>
            <a href="admin_reports.php">Reports</a>
            <a href="logout.php">Logout (Admin)</a>
        <?php elseif (isset($_SESSION['customer_id'])): ?>
            <a href="my_reservations.php">My Reservations</a>
            <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['customer_name']) ?>)</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>
<div class="container">
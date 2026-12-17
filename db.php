<?php
session_start();

try {
    $pdo = new PDO("mysql:host=localhost;dbname=car_rental_db;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
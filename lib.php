<?php
// Common settings and helper functions for the TorqueLab garage portal
session_start();
date_default_timezone_set("Asia/Kolkata");

// Members are saved in this file, created on the first registration
// shortcut: the file can be opened from the browser; use a MySQL table for a real garage
define("MEMBERS_FILE", __DIR__ . "/members.json");

// Modification packages and their prices in rupees
const MODS = [
    "Custom Wrap" => 45000,
    "Alloy Wheels" => 60000,
    "Performance Exhaust" => 35000,
    "ECU Remap" => 25000,
    "Lowering Kit" => 40000,
    "LED Lighting" => 15000,
    "Body Kit" => 80000,
    "Interior Upholstery" => 30000,
];
const FUELS = ["Petrol", "Diesel", "CNG", "Electric"];
const BUDGETS = ["Under 50,000", "50,000 - 1 Lakh", "1 - 2 Lakh", "Above 2 Lakh"];

function load_members() {
    if (!file_exists(MEMBERS_FILE)) return [];
    $list = json_decode(file_get_contents(MEMBERS_FILE), true);
    return is_array($list) ? $list : [];
}

function save_members($members) {
    return file_put_contents(MEMBERS_FILE, json_encode($members, JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

// Find a member by username or email
function find_member($who) {
    $who = strtolower(trim($who));
    foreach (load_members() as $m) {
        if ($m["username"] === $who || $m["email"] === $who) return $m;
    }
    return null;
}

function esc($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

// Rupee format with Indian commas, e.g. 1,25,000
function rupees($amount) {
    $s = (string) $amount;
    if (strlen($s) <= 3) return "&#8377;" . $s;
    $last3 = substr($s, -3);
    $rest = substr($s, 0, -3);
    $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ",", $rest);
    return "&#8377;" . $rest . "," . $last3;
}

function total_cost($mods) {
    $sum = 0;
    foreach ($mods as $m) $sum += MODS[$m] ?? 0;
    return $sum;
}

function top($title) {
    $user = $_SESSION["member"] ?? null;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?> // TorqueLab Customs</title>
    <link rel="stylesheet" href="garage.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="garage.js" defer></script>
</head>
<body>
    <div class="stripe"></div>
    <header>
        <a href="index.php" class="logo">TORQUE<b>LAB</b> <small>CUSTOMS</small></a>
        <nav>
            <?php if ($user): ?>
                <span class="hi">@<?= esc($user) ?></span>
                <a href="garage.php">My Garage</a>
                <a href="logout.php" class="outline">Log Out</a>
            <?php else: ?>
                <a href="index.php">Book a Build</a>
                <a href="login.php" class="outline">Member Login</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
    <?php
}

function bottom() {
    ?>
    </main>
    <footer>TorqueLab Customs &middot; Peenya Industrial Area, Bengaluru &middot; Built different since 2015</footer>
</body>
</html>
    <?php
}

<?php
// =====================================================================
//  CommonCode.php  -  included at the top of EVERY page
//  - starts the session
//  - connects to the database
//  - contains small helper functions used by all pages
// =====================================================================

session_start();

// ---------- 1. Database connection ----------
$host     = getenv('DB_HOST');       // "db" (set in docker-compose.yml)
$user     = getenv('DB_USER');       // "root"
$password = getenv('DB_PASSWORD');

$pdo = new PDO("mysql:host=$host;dbname=pif;charset=utf8mb4", $user, $password);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);          // show SQL errors
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);     // rows as arrays with column names


// ---------- 2. Helper functions ----------

// Makes text safe before printing it in HTML (protects against XSS)
function safe($text)
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// true if somebody is logged in
function isLoggedIn()
{
    return isset($_SESSION['idUser']);
}

// Put this at the top of pages that only logged-in users may see
function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Returns the status of one port: "Free" or "Occupied until HH:MM"
// A port is occupied if a successful activation is running right now.
function getPortStatus($pdo, $idPort)
{
    $sql = "SELECT DATE_ADD(StartDateTime, INTERVAL DurationMinutes MINUTE) AS EndTime
            FROM PIF_Activation
            WHERE idPort = ?
              AND Success = TRUE
              AND StartDateTime <= NOW()
              AND DATE_ADD(StartDateTime, INTERVAL DurationMinutes MINUTE) > NOW()
            ORDER BY EndTime DESC
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idPort]);
    $row = $stmt->fetch();

    if ($row) {
        return 'Occupied until ' . date('H:i', strtotime($row['EndTime']));
    }
    return 'Free';
}

// Prints the top of every page (head + navigation menu)
function showHeader($title)
{
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= safe($title) ?> - Power In the Field</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
    <header>
        <a href="home.php" class="logo">⚡ Power In the Field</a>
        <nav>
            <a href="home.php">Home</a>
            <a href="locations.php">Locations</a>
            <a href="status.php">Status</a>
            <?php if (isLoggedIn()) { ?>
                <a href="profile.php">My account</a>
                <a href="buy.php">Buy Powercells</a>
                <a href="report.php">Report</a>
                <a href="logout.php">Log out</a>
            <?php } else { ?>
                <a href="login.php">Log in</a>
                <a href="register.php">Register</a>
            <?php } ?>
        </nav>
    </header>
    <main>
    <h1><?= safe($title) ?></h1>
    <?php
}

// Prints the bottom of every page
function showFooter()
{
    ?>
    </main>
    <footer>
        &copy; <?= date('Y') ?> Power In the Field &middot; Charge your phone everywhere in Luxembourg
    </footer>
    </body>
    </html>
    <?php
}
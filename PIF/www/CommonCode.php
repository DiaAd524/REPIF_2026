<?php
// =====================================================================
//  CommonCode.php  -  included at the top of EVERY page
//  - starts the session
//  - connects to the database
//  - contains small helper functions used by all pages
// =====================================================================

session_start();

// ---- PUT YOUR OWN GOOGLE MAPS API KEY HERE ----
define('GOOGLE_API_KEY', 'AIzaSyCdYdFGwwME20sBTTs52XR9ZrdZrzlD80I');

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

// Shows a Google map with one pin for every location in $locations
// $locations = rows from PIF_Locations (must contain Latitude and Longitude)
// $zoom      = how close the map is (10 = whole country, 16 = streets)
function showMap($locations, $zoom)
{
    // build a simple list of pins (text is made safe with safe())
    $pins = [];
    foreach ($locations as $location) {
        if ($location['Latitude'] != null && $location['Longitude'] != null) {
            $pins[] = [
                'id'      => (int) $location['idLocation'],
                'name'    => safe($location['LocationName']),
                'address' => safe($location['LocationAddress']),
                'lat'     => (float) $location['Latitude'],
                'lng'     => (float) $location['Longitude'],
            ];
        }
    }

    // no coordinates -> no map
    if (count($pins) == 0) {
        return;
    }
    ?>
    <div class="card"><div id="map"></div></div>

    <script>
        // the PHP list of pins, converted to a JavaScript array
        const pins = <?= json_encode($pins, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        // Google calls this function when the map script is loaded
        function initMap() {
            // centre of the map: middle of Luxembourg, or the pin itself if there is only one
            let center = { lat: 49.565, lng: 6.08 };
            if (pins.length == 1) {
                center = { lat: pins[0].lat, lng: pins[0].lng };
            }

            const map = new google.maps.Map(document.getElementById('map'), {
                center: center,
                zoom: <?= (int) $zoom ?>
            });

            // one info bubble that we reuse for all pins
            const infoWindow = new google.maps.InfoWindow();

            // put one pin (marker) on the map for every location
            pins.forEach(function (pin) {
                const marker = new google.maps.Marker({
                    position: { lat: pin.lat, lng: pin.lng },
                    map: map,
                    title: pin.name
                });

                // when the pin is clicked, show name, address and a link
                marker.addListener('click', function () {
                    infoWindow.setContent(
                        '<strong>' + pin.name + '</strong><br>' +
                        pin.address + '<br>' +
                        '<a href="location.php?id=' + pin.id + '">Show charging stations</a>'
                    );
                    infoWindow.open(map, marker);
                });
            });
        }
    </script>

    <!-- load Google Maps; when ready it calls initMap() -->
    <script async
        src="https://maps.googleapis.com/maps/api/js?key=<?= safe(GOOGLE_API_KEY) ?>&callback=initMap">
    </script>
    <?php
}

// Prints the top of every page (head + navigation menu)
// $showTitle = false: the page prints its own <h1> (e.g. below a map)
function showHeader($title, $showTitle = true)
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
        <!-- dropdown menu: <details> opens and closes when you click on <summary> -->
        <details class="menu">
            <summary>&#9776; Menu</summary>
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
        </details>
    </header>
    <main>
    <?php if ($showTitle) { ?>
        <h1><?= safe($title) ?></h1>
    <?php } ?>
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
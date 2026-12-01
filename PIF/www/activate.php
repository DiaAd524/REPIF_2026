<?php
require 'CommonCode.php';
requireLogin();

$idUser = $_SESSION['idUser'];
$idPort = (int) ($_GET['port'] ?? 0);
$error  = '';

// Possible charging times in minutes (1 minute = 1 Powercell)
$durations = [15, 30, 45, 60, 90, 120];

// ---- load the port with its station and location ----
$stmt = $pdo->prepare("SELECT P.idPort, P.PortNumber, P.PortType, C.StationName, L.LocationName, L.idLocation
                       FROM PIF_Port P
                       JOIN PIF_ChargingStation C ON C.idChargingStation = P.idChargingStation
                       JOIN PIF_Locations L       ON L.idLocation = C.idLocation
                       WHERE P.idPort = ?");
$stmt->execute([$idPort]);
$port = $stmt->fetch();

if (!$port) {
    showHeader('Port not found');
    echo '<p><a href="locations.php">Back to all locations</a></p>';
    showFooter();
    exit;
}

// ---- the user clicked "Start charging" ----
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $minutes = (int) $_POST['minutes'];

    if (!in_array($minutes, $durations)) {
        $error = 'Please choose a charging time.';
    } elseif (getPortStatus($pdo, $idPort) != 'Free') {
        $error = 'Sorry, this port is not free anymore.';
    } else {
        // take the Powercells from the balance - but only if the user has enough!
        $stmt = $pdo->prepare("UPDATE PIF_User SET PowercellBalance = PowercellBalance - ?
                               WHERE idUser = ? AND PowercellBalance >= ?");
        $stmt->execute([$minutes, $idUser, $minutes]);

        if ($stmt->rowCount() == 0) {
            $error = 'You do not have enough Powercells. <a href="buy.php">Buy Powercells</a>';
        } else {
            // save the activation (no confirmation from the charging station yet)
            $stmt = $pdo->prepare("INSERT INTO PIF_Activation (idUser, idPort, StartDateTime, DurationMinutes, Success)
                                   VALUES (?, ?, NOW(), ?, TRUE)");
            $stmt->execute([$idUser, $idPort, $minutes]);

            showHeader('Port activated');
            ?>
            <p class="success">Port <?= $port['PortNumber'] ?> at <?= safe($port['LocationName']) ?>
               (station <?= safe($port['StationName']) ?>) is now active for <?= $minutes ?> minutes.
               Plug in your device!</p>
            <p><a href="profile.php">Go to my account</a></p>
            <?php
            showFooter();
            exit;
        }
    }
}

// current balance of the user
$stmt = $pdo->prepare("SELECT PowercellBalance FROM PIF_User WHERE idUser = ?");
$stmt->execute([$idUser]);
$balance = $stmt->fetchColumn();

$status = getPortStatus($pdo, $idPort);

showHeader('Activate a port');
?>

<?php if ($error != '') { ?>
    <!-- $error is written by us (no user input), so the link inside may stay HTML -->
    <p class="error"><?= $error ?></p>
<?php } ?>

<div class="card">
    <p>Location: <strong><?= safe($port['LocationName']) ?></strong><br>
       Station: <strong><?= safe($port['StationName']) ?></strong><br>
       Port: <strong><?= $port['PortNumber'] ?> (<?= safe($port['PortType']) ?>)</strong><br>
       Status: <span class="<?= $status == 'Free' ? 'free' : 'busy' ?>"><?= safe($status) ?></span></p>
    <p>Your balance: <strong><?= $balance ?> Powercells</strong></p>

    <?php if ($status == 'Free') { ?>
        <form method="post">
            <label>How long do you want to charge?
                <select name="minutes">
                    <?php foreach ($durations as $d) { ?>
                        <option value="<?= $d ?>"><?= $d ?> minutes (<?= $d ?> Powercells)</option>
                    <?php } ?>
                </select>
            </label>
            <button type="submit">Start charging</button>
        </form>
    <?php } ?>
</div>

<p><a href="location.php?id=<?= $port['idLocation'] ?>">&larr; Back to the location</a></p>

<?php showFooter(); ?>
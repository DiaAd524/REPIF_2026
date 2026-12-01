<?php
require 'CommonCode.php';

// which location? (number from the URL, e.g. location.php?id=2)
$idLocation = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM PIF_Locations WHERE idLocation = ?");
$stmt->execute([$idLocation]);
$location = $stmt->fetch();

if (!$location) {
    showHeader('Location not found');
    echo '<p><a href="locations.php">Back to all locations</a></p>';
    showFooter();
    exit;
}

// charging stations of this location
$stmt = $pdo->prepare("SELECT * FROM PIF_ChargingStation WHERE idLocation = ? ORDER BY StationName");
$stmt->execute([$idLocation]);
$stations = $stmt->fetchAll();

showHeader($location['LocationName']);
?>

<p><?= safe($location['LocationAddress']) ?></p>
<p><?= safe($location['LocationDescription']) ?></p>

<?php
// map with only this location pinpointed (zoom 16 = street level)
showMap([$location], 16);
?>

<?php foreach ($stations as $station) {
    // ports of this charging station
    $stmt = $pdo->prepare("SELECT * FROM PIF_Port WHERE idChargingStation = ? ORDER BY PortNumber");
    $stmt->execute([$station['idChargingStation']]);
    $ports = $stmt->fetchAll();
    ?>
    <div class="card">
        <h2>Charging station <?= safe($station['StationName']) ?></h2>
        <p><?= safe($station['StationDescription']) ?></p>

        <table>
            <tr><th>Port</th><th>Type</th><th>Status</th><th></th></tr>
            <?php foreach ($ports as $port) {
                $status = getPortStatus($pdo, $port['idPort']);
                ?>
                <tr>
                    <td><?= $port['PortNumber'] ?></td>
                    <td><?= safe($port['PortType']) ?></td>
                    <td class="<?= $status == 'Free' ? 'free' : 'busy' ?>"><?= safe($status) ?></td>
                    <td>
                        <?php if ($status == 'Free' && isLoggedIn()) { ?>
                            <a class="button" href="activate.php?port=<?= $port['idPort'] ?>">Activate</a>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>
<?php } ?>

<?php if (!isLoggedIn()) { ?>
    <p><a href="login.php">Log in</a> to activate a port.</p>
<?php } ?>

<p><a href="locations.php">&larr; Back to all locations</a></p>

<?php showFooter(); ?>
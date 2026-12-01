<?php
require 'CommonCode.php';

// every port of every charging station, with location and station name
$sql = "SELECT L.LocationName, C.StationName, P.idPort, P.PortNumber, P.PortType
        FROM PIF_Port P
        JOIN PIF_ChargingStation C ON C.idChargingStation = P.idChargingStation
        JOIN PIF_Locations L       ON L.idLocation = C.idLocation
        ORDER BY L.LocationName, C.StationName, P.PortNumber";
$ports = $pdo->query($sql)->fetchAll();

showHeader('Status of all charging stations');
?>

<p>Current time: <?= date('d.m.Y H:i') ?> &middot; <a href="status.php">Refresh</a></p>

<table>
    <tr><th>Location</th><th>Station</th><th>Port</th><th>Type</th><th>Status</th></tr>
    <?php foreach ($ports as $port) {
        $status = getPortStatus($pdo, $port['idPort']);
        ?>
        <tr>
            <td><?= safe($port['LocationName']) ?></td>
            <td><?= safe($port['StationName']) ?></td>
            <td><?= $port['PortNumber'] ?></td>
            <td><?= safe($port['PortType']) ?></td>
            <td class="<?= $status == 'Free' ? 'free' : 'busy' ?>"><?= safe($status) ?></td>
        </tr>
    <?php } ?>
</table>

<?php showFooter(); ?>
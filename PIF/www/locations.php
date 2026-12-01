<?php
require 'CommonCode.php';

// all locations + how many charging stations each one has
$sql = "SELECT L.idLocation, L.LocationName, L.LocationAddress, L.LocationDescription,
               COUNT(C.idChargingStation) AS NumberOfStations
        FROM PIF_Locations L
        LEFT JOIN PIF_ChargingStation C ON C.idLocation = L.idLocation
        GROUP BY L.idLocation
        ORDER BY L.LocationName";
$locations = $pdo->query($sql)->fetchAll();

showHeader('Our locations');
?>

<div class="cards">
    <?php foreach ($locations as $location) { ?>
        <div class="card location">
            <h2><?= safe($location['LocationName']) ?></h2>
            <p class="small"><?= safe($location['LocationAddress']) ?></p>
            <p><?= safe($location['LocationDescription']) ?></p>
            <p><?= $location['NumberOfStations'] ?> charging station(s)</p>
            <a class="button" href="location.php?id=<?= $location['idLocation'] ?>">Show charging stations</a>
        </div>
    <?php } ?>
</div>

<?php showFooter(); ?>
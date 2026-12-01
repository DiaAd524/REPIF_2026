<?php
require 'CommonCode.php';

// all locations + how many charging stations each one has
$sql = "SELECT L.idLocation, L.LocationName, L.LocationAddress, L.LocationDescription,
               L.Latitude, L.Longitude,
               COUNT(C.idChargingStation) AS NumberOfStations
        FROM PIF_Locations L
        LEFT JOIN PIF_ChargingStation C ON C.idLocation = L.idLocation
        GROUP BY L.idLocation
        ORDER BY L.LocationName";
$locations = $pdo->query($sql)->fetchAll();

// false = do not print the title yet, because the map comes first
showHeader('Our locations', false);

// map with a pin for every location
showMap($locations, 10);
?>

<h1>Our locations</h1>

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
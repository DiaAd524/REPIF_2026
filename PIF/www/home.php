<?php
require 'CommonCode.php';

// Some numbers for the home page
$countLocations = $pdo->query("SELECT COUNT(*) FROM PIF_Locations")->fetchColumn();
$countStations  = $pdo->query("SELECT COUNT(*) FROM PIF_ChargingStation")->fetchColumn();
$countPorts     = $pdo->query("SELECT COUNT(*) FROM PIF_Port")->fetchColumn();

showHeader('Charge your phone, wherever you are');
?>

<p class="intro">
    Battery almost empty? <strong>Power In the Field</strong> has charging stations at
    shopping centres, train stations, the airport and more. Just plug in your phone and charge!
</p>

<div class="cards">
    <div class="card"><span class="big"><?= $countLocations ?></span> locations</div>
    <div class="card"><span class="big"><?= $countStations ?></span> charging stations</div>
    <div class="card"><span class="big"><?= $countPorts ?></span> charging ports</div>
</div>

<h2>How does it work?</h2>
<ol>
    <li><a href="register.php">Create a free account</a>.</li>
    <li><a href="buy.php">Buy Powercells</a> (our prepaid charging credit).</li>
    <li>Go to one of our <a href="locations.php">locations</a> and find a free port.</li>
    <li>Activate the port on this website and plug in your device.</li>
</ol>

<h2>Prices</h2>
<table>
    <tr><th>Package</th><th>Price</th></tr>
    <tr><td>20 Powercells</td><td>2 €</td></tr>
    <tr><td>50 Powercells</td><td>5 €</td></tr>
    <tr><td>100 Powercells</td><td>10 €</td></tr>
    <tr><td>200 Powercells</td><td>20 €</td></tr>
</table>
<p><strong>1 Powercell = 1 minute of charging.</strong> No subscription, no hidden costs.</p>

<h2>Which devices can I charge?</h2>
<p>Our stations have <strong>USB-C</strong> and <strong>Micro-USB</strong> ports.
   Smartphones, tablets, earbuds, power banks ... Bring your own cable or use the built-in one.</p>

<h2>Questions?</h2>
<p>Write to us: <a href="mailto:info@pif.lu">info@pif.lu</a></p>

<?php showFooter(); ?>
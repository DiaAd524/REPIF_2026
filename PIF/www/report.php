<?php
require 'CommonCode.php';
requireLogin();

$idUser = $_SESSION['idUser'];

// date range from the form (default: the last 30 days)
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$to   = $_GET['to']   ?? date('Y-m-d');

// make sure the dates have the format YYYY-MM-DD
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $from = date('Y-m-d', strtotime('-30 days')); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   { $to   = date('Y-m-d'); }

// only the charging sessions of the logged-in user!
$stmt = $pdo->prepare("SELECT A.StartDateTime, A.DurationMinutes, A.Success,
                              L.LocationName, C.StationName, P.PortNumber, P.PortType
                       FROM PIF_Activation A
                       JOIN PIF_Port P            ON P.idPort = A.idPort
                       JOIN PIF_ChargingStation C ON C.idChargingStation = P.idChargingStation
                       JOIN PIF_Locations L       ON L.idLocation = C.idLocation
                       WHERE A.idUser = ?
                         AND DATE(A.StartDateTime) BETWEEN ? AND ?
                       ORDER BY A.StartDateTime DESC");
$stmt->execute([$idUser, $from, $to]);
$sessions = $stmt->fetchAll();

// totals
$totalMinutes = 0;
foreach ($sessions as $s) {
    if ($s['Success']) {
        $totalMinutes += $s['DurationMinutes'];
    }
}

showHeader('Report of my charging sessions');
?>

<form method="get" class="inline">
    <label>From <input type="date" name="from" value="<?= safe($from) ?>"></label>
    <label>To <input type="date" name="to" value="<?= safe($to) ?>"></label>
    <button type="submit">Show report</button>
    <button type="button" onclick="window.print()">Print</button>
</form>

<p>User: <strong><?= safe($_SESSION['username']) ?></strong><br>
   Period: <?= date('d.m.Y', strtotime($from)) ?> &ndash; <?= date('d.m.Y', strtotime($to)) ?><br>
   Charging sessions: <strong><?= count($sessions) ?></strong><br>
   Total charging time: <strong><?= $totalMinutes ?> minutes</strong> (= <?= $totalMinutes ?> Powercells)</p>

<?php if (count($sessions) == 0) { ?>
    <p>No charging sessions in this period.</p>
<?php } else { ?>
    <table>
        <tr><th>Date</th><th>Location</th><th>Station</th><th>Port</th><th>Minutes</th><th>Result</th></tr>
        <?php foreach ($sessions as $s) { ?>
            <tr>
                <td><?= date('d.m.Y H:i', strtotime($s['StartDateTime'])) ?></td>
                <td><?= safe($s['LocationName']) ?></td>
                <td><?= safe($s['StationName']) ?></td>
                <td><?= $s['PortNumber'] ?> (<?= safe($s['PortType']) ?>)</td>
                <td><?= $s['DurationMinutes'] ?></td>
                <td><?= $s['Success'] ? 'OK' : 'Failed' ?></td>
            </tr>
        <?php } ?>
    </table>
<?php } ?>

<?php showFooter(); ?>
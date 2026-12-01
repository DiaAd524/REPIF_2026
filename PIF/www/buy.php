<?php
require 'CommonCode.php';
requireLogin();

$idUser  = $_SESSION['idUser'];
$message = '';
$error   = '';

// The packages we sell: price in euro => number of Powercells
$packages = [
    2  => 20,
    3  => 30,
    5  => 50,
    10 => 100,
    15 => 150,
    20 => 200,
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $euro = (int) $_POST['euro'];

    // only accept a package from our list (the user cannot choose their own price)
    if (!isset($packages[$euro])) {
        $error = 'Please choose a package.';
    } else {
        $cells = $packages[$euro];

        // 1. save the purchase
        $stmt = $pdo->prepare("INSERT INTO PIF_Purchase (idUser, PurchaseDateTime, AmountEuro, Powercells)
                               VALUES (?, NOW(), ?, ?)");
        $stmt->execute([$idUser, $euro, $cells]);

        // 2. add the Powercells to the user's balance
        $stmt = $pdo->prepare("UPDATE PIF_User SET PowercellBalance = PowercellBalance + ? WHERE idUser = ?");
        $stmt->execute([$cells, $idUser]);

        $message = "Thank you! $cells Powercells were added to your account.";
    }
}

// current balance
$stmt = $pdo->prepare("SELECT PowercellBalance FROM PIF_User WHERE idUser = ?");
$stmt->execute([$idUser]);
$balance = $stmt->fetchColumn();

// last purchases of this user
$stmt = $pdo->prepare("SELECT PurchaseDateTime, AmountEuro, Powercells FROM PIF_Purchase
                       WHERE idUser = ? ORDER BY PurchaseDateTime DESC LIMIT 10");
$stmt->execute([$idUser]);
$purchases = $stmt->fetchAll();

showHeader('Buy Powercells');
?>

<?php if ($error != '')   { ?><p class="error"><?= safe($error) ?></p><?php } ?>
<?php if ($message != '') { ?><p class="success"><?= safe($message) ?></p><?php } ?>

<p>Your balance: <strong><?= $balance ?> Powercells</strong> (1 Powercell = 1 minute of charging)</p>

<form method="post">
    <label>Choose a package
        <select name="euro">
            <?php foreach ($packages as $euro => $cells) { ?>
                <option value="<?= $euro ?>"><?= $cells ?> Powercells for <?= $euro ?> €</option>
            <?php } ?>
        </select>
    </label>
    <button type="submit">Buy now</button>
</form>
<p class="small">Note: payment is simulated in this version.</p>

<h2>My last purchases</h2>
<table>
    <tr><th>Date</th><th>Amount</th><th>Powercells</th></tr>
    <?php foreach ($purchases as $p) { ?>
        <tr>
            <td><?= date('d.m.Y H:i', strtotime($p['PurchaseDateTime'])) ?></td>
            <td><?= number_format($p['AmountEuro'], 2, ',', '.') ?> €</td>
            <td><?= $p['Powercells'] ?></td>
        </tr>
    <?php } ?>
</table>

<?php showFooter(); ?>
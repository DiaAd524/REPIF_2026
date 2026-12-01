<?php
require 'CommonCode.php';
requireLogin();

// IMPORTANT: the user id ALWAYS comes from the session, never from the URL or the form
$idUser  = $_SESSION['idUser'];
$error   = '';
$message = '';

// ---- the user changed their details ----
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email     = trim($_POST['email']);
    $phone     = trim($_POST['phone']);
    $password  = $_POST['password'];
    $password2 = $_POST['password2'];

    if ($email == '' || $phone == '') {
        $error = 'Email and phone number cannot be empty.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'The email address is not valid.';
    } elseif ($password != '' && strlen($password) < 8) {
        $error = 'The new password must have at least 8 characters.';
    } elseif ($password != $password2) {
        $error = 'The two passwords are not the same.';
    } else {
        // is the email used by ANOTHER user?
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM PIF_User WHERE Email = ? AND idUser <> ?");
        $stmt->execute([$email, $idUser]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'This email is already used by another account.';
        }
    }

    if ($error == '') {
        $stmt = $pdo->prepare("UPDATE PIF_User SET Email = ?, PhoneNumber = ? WHERE idUser = ?");
        $stmt->execute([$email, $phone, $idUser]);

        // change the password only if a new one was typed
        if ($password != '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE PIF_User SET UserPassword = ? WHERE idUser = ?");
            $stmt->execute([$hash, $idUser]);
        }
        $message = 'Your details were saved.';
    }
}

// ---- load the user's data ----
$stmt = $pdo->prepare("SELECT Username, Email, PhoneNumber, PowercellBalance, RegistrationDate
                       FROM PIF_User WHERE idUser = ?");
$stmt->execute([$idUser]);
$user = $stmt->fetch();

// ---- running charging sessions of this user ----
$stmt = $pdo->prepare("SELECT L.LocationName, C.StationName, P.PortNumber,
                              DATE_ADD(A.StartDateTime, INTERVAL A.DurationMinutes MINUTE) AS EndTime
                       FROM PIF_Activation A
                       JOIN PIF_Port P            ON P.idPort = A.idPort
                       JOIN PIF_ChargingStation C ON C.idChargingStation = P.idChargingStation
                       JOIN PIF_Locations L       ON L.idLocation = C.idLocation
                       WHERE A.idUser = ? AND A.Success = TRUE
                         AND A.StartDateTime <= NOW()
                         AND DATE_ADD(A.StartDateTime, INTERVAL A.DurationMinutes MINUTE) > NOW()");
$stmt->execute([$idUser]);
$running = $stmt->fetchAll();

showHeader('My account');
?>

<?php if ($error != '')   { ?><p class="error"><?= safe($error) ?></p><?php } ?>
<?php if ($message != '') { ?><p class="success"><?= safe($message) ?></p><?php } ?>

<div class="card">
    <h2>My Powercells</h2>
    <p class="big"><?= $user['PowercellBalance'] ?> Powercells</p>
    <p>= <?= $user['PowercellBalance'] ?> minutes of charging</p>
    <a class="button" href="buy.php">Buy Powercells</a>
</div>

<div class="card">
    <h2>Charging right now</h2>
    <?php if (count($running) == 0) { ?>
        <p>You are not charging at the moment. <a href="locations.php">Find a free port</a></p>
    <?php } else { ?>
        <ul>
            <?php foreach ($running as $r) { ?>
                <li><?= safe($r['LocationName']) ?>, station <?= safe($r['StationName']) ?>,
                    port <?= $r['PortNumber'] ?> &ndash; until <?= date('H:i', strtotime($r['EndTime'])) ?></li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>

<div class="card">
    <h2>My details</h2>
    <p>Username: <strong><?= safe($user['Username']) ?></strong><br>
       Member since: <?= date('d.m.Y', strtotime($user['RegistrationDate'])) ?></p>

    <form method="post">
        <label>Email
            <input type="email" name="email" required value="<?= safe($user['Email']) ?>">
        </label>
        <label>Phone number
            <input type="tel" name="phone" maxlength="20" required value="<?= safe($user['PhoneNumber']) ?>">
        </label>
        <label>New password (leave empty to keep the old one)
            <input type="password" name="password">
        </label>
        <label>Repeat new password
            <input type="password" name="password2">
        </label>
        <button type="submit">Save</button>
    </form>
</div>

<?php showFooter(); ?>
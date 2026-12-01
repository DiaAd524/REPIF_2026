<?php
require 'CommonCode.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // find the user
    $stmt = $pdo->prepare("SELECT idUser, Username, UserPassword FROM PIF_User WHERE Username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // check the password against the saved hash
    if ($user && password_verify($password, $user['UserPassword'])) {
        session_regenerate_id(true);               // new session id after login (security)
        $_SESSION['idUser']   = $user['idUser'];
        $_SESSION['username'] = $user['Username'];
        header('Location: profile.php');
        exit;
    } else {
        $error = 'Wrong username or password.';
    }
}

showHeader('Log in');
?>

<?php if ($error != '') { ?>
    <p class="error"><?= safe($error) ?></p>
<?php } ?>

<form method="post">
    <label>Username
        <input type="text" name="username" required value="<?= safe($_POST['username'] ?? '') ?>">
    </label>
    <label>Password
        <input type="password" name="password" required>
    </label>
    <button type="submit">Log in</button>
</form>

<p>No account yet? <a href="register.php">Register here</a></p>

<?php showFooter(); ?>
<?php
require 'CommonCode.php';

$error = '';

// The form was sent
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username  = trim($_POST['username']);
    $email     = trim($_POST['email']);
    $phone     = trim($_POST['phone']);
    $password  = $_POST['password'];
    $password2 = $_POST['password2'];

    // ---- check the input ----
    if ($username == '' || $email == '' || $phone == '' || $password == '') {
        $error = 'Please fill in all fields.';
    } elseif (strlen($username) > 13) {
        $error = 'The username can have at most 13 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'The email address is not valid.';
    } elseif (strlen($password) < 8) {
        $error = 'The password must have at least 8 characters.';
    } elseif ($password != $password2) {
        $error = 'The two passwords are not the same.';
    } else {
        // is the username or email already used?
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM PIF_User WHERE Username = ? OR Email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'This username or email is already used.';
        }
    }

    // ---- everything OK: save the new user ----
    if ($error == '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);   // never store the real password!

        $stmt = $pdo->prepare("INSERT INTO PIF_User (Username, Email, PhoneNumber, UserPassword, RegistrationDate)
                               VALUES (?, ?, ?, ?, CURDATE())");
        $stmt->execute([$username, $email, $phone, $hash]);

        // log the new user in directly
        session_regenerate_id(true);
        $_SESSION['idUser']   = $pdo->lastInsertId();
        $_SESSION['username'] = $username;

        header('Location: profile.php');
        exit;
    }
}

showHeader('Register');
?>

<?php if ($error != '') { ?>
    <p class="error"><?= safe($error) ?></p>
<?php } ?>

<form method="post">
    <label>Username (max. 13 characters)
        <input type="text" name="username" maxlength="13" required value="<?= safe($_POST['username'] ?? '') ?>">
    </label>
    <label>Email
        <input type="email" name="email" required value="<?= safe($_POST['email'] ?? '') ?>">
    </label>
    <label>Phone number
        <input type="tel" name="phone" maxlength="20" required value="<?= safe($_POST['phone'] ?? '') ?>">
    </label>
    <label>Password (min. 8 characters)
        <input type="password" name="password" required>
    </label>
    <label>Repeat password
        <input type="password" name="password2" required>
    </label>
    <button type="submit">Create account</button>
</form>

<p>Already have an account? <a href="login.php">Log in</a></p>

<?php showFooter(); ?>
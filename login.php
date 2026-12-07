<?php require 'config.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    $s = $pdo->prepare('SELECT * FROM users WHERE email=?');
    $s->execute([trim($_POST['email'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['u'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
        header('Location: index.php'); exit;
    }
    $err = 'Email atau sandi salah.';
}
include 'header.php'; ?>
<div class="login"><h1>Masuk</h1>
<?php if ($err) echo '<p class="err">' . e($err) . '</p>'; ?>
<form method="post"><input type="hidden" name="t" value="<?= csrf() ?>">
<label>Email<input type="email" name="email" required autofocus></label>
<label>Sandi<input type="password" name="password" required></label>
<button>Masuk</button></form>
<p class="muted">Contoh: admin@kampus.test atau rina@kampus.test, sandi password123</p></div>
<?php include 'footer.php';

<?php
require __DIR__ . '/db.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);

$hash = trim((string)@file_get_contents(DATA_DIR . '/admin.hash'));
$error = '';
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES);

if (isset($_POST['password'])) {
    if ($hash && password_verify($_POST['password'], $hash)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    } else {
        sleep(2); // slows down password guessing
        $error = 'Wrong password';
    }
}
$in = !empty($_SESSION['admin']);

if ($in && isset($_POST['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf'])) {
    if (isset($_POST['logout'])) { session_destroy(); header('Location: admin.php'); exit; }
    if (isset($_POST['delete'])) db()->prepare('DELETE FROM appointments WHERE id = ?')->execute([(int)$_POST['delete']]);
    header('Location: admin.php');
    exit;
}
?>
<!DOCTYPE html>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Clinic Admin</title>
<style>
  body { font-family: Arial, sans-serif; padding: 16px; }
  table { border-collapse: collapse; width: 100%; margin-top: 12px; }
  td, th { border: 1px solid #ccc; padding: 8px; text-align: left; }
  .wrap { overflow-x: auto; }
</style>
<h1>Clinic Admin</h1>
<?php if (!$in): ?>
  <form method="post">
    <input type="password" name="password" placeholder="Password" required>
    <button>Login</button>
    <p><?= $e($error) ?></p>
  </form>
<?php else: ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= $e($_SESSION['csrf']) ?>">
    <button name="logout" value="1">Logout</button>
  </form>
  <div class="wrap"><table>
    <tr><th>Patient</th><th>Phone</th><th>Doctor</th><th>Date</th><th>Time</th><th></th></tr>
    <?php foreach (db()->query('SELECT * FROM appointments ORDER BY date, id') as $a): ?>
      <tr>
        <td><?= $e($a['name']) ?></td><td><?= $e($a['phone']) ?></td><td><?= $e($a['doctor']) ?></td>
        <td><?= $e($a['date']) ?></td><td><?= $e($a['time']) ?></td>
        <td><form method="post">
          <input type="hidden" name="csrf" value="<?= $e($_SESSION['csrf']) ?>">
          <button name="delete" value="<?= (int)$a['id'] ?>">Delete</button>
        </form></td>
      </tr>
    <?php endforeach ?>
  </table></div>
<?php endif ?>

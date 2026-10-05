<?php
require 'guard/guard_admin.php';
require 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if ($name === '' || $email === '' || $password === '' || !in_array($role, ['admin', 'staff'], true)) {
        $error = 'Semua field wajib diisi dengan benar.';
    } else {
        $db = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email = :email");
        $check->execute([':email' => $email]);

        if ($check->fetch()) {
            $error = 'Email sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :hash, :role)");
            $stmt->execute([':name' => $name, ':email' => $email, ':hash' => $hash, ':role' => $role]);
            $success = 'User berhasil ditambahkan.';
        }
    }
}

$db = getDB();
$users = $db->query("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kelola User</title>
</head>
<body>
  <p><a href="index.php">&larr; Kembali ke Ticket</a></p>
  <h2>Tambah User</h2>

  <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if ($success): ?><p style="color:green;"><?= htmlspecialchars($success) ?></p><?php endif; ?>

  <form method="POST">
    <label>Nama:</label><br><input type="text" name="name" required><br><br>
    <label>Email:</label><br><input type="email" name="email" required><br><br>
    <label>Password:</label><br><input type="password" name="password" required><br><br>
    <label>Role:</label><br>
    <select name="role" required>
      <option value="staff">Staff</option>
      <option value="admin">Admin</option>
    </select><br><br>
    <button type="submit">Tambah</button>
  </form>

  <h2>Daftar User</h2>
  <table border="1" cellpadding="8">
    <tr><th>Nama</th><th>Email</th><th>Role</th></tr>
    <?php foreach ($users as $u): ?>
    <tr>
      <td><?= htmlspecialchars($u['name']) ?></td>
      <td><?= htmlspecialchars($u['email']) ?></td>
      <td><?= htmlspecialchars($u['role']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>
<?php
require "config.php";
need_login("admin");
$msg = $err = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $act = $_POST["act"] ?? "";
    $user = trim($_POST["username"] ?? "");
    if ($act === "add") {
        if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $user)) $err = "Username: 3-20 letters, digits or underscore.";
        elseif (strlen($_POST["password"] ?? "") < 6) $err = "Password must be at least 6 characters.";
        elseif (!in_array($_POST["role"] ?? "", ["teacher", "admin"], true)) $err = "Choose a role.";
        elseif (rows(q("SELECT username FROM users WHERE username = ?", "s", $user))) $err = "This username already exists.";
        else { q("INSERT INTO users VALUES (?, ?, ?)", "sss", $user, password_hash($_POST["password"], PASSWORD_DEFAULT), $_POST["role"]); $msg = "Account created."; }
    } elseif ($act === "delete") {
        if ($user === $_SESSION["user"]) $err = "You cannot delete your own account.";
        else { q("DELETE FROM users WHERE username = ? AND role IN ('teacher','admin')", "s", $user); $msg = "Account deleted."; }
    }
}
$staff = rows(q("SELECT username, role FROM users WHERE role IN ('teacher','admin') ORDER BY role, username"));
page_top("Teachers");
?>
<div class="box">
  <h2>Add teacher or admin</h2>
  <p class="msg"><?= e($msg) ?></p><p class="error"><?= e($err) ?></p>
  <form method="post" class="grid">
    <?= token() ?><input type="hidden" name="act" value="add">
    <label>Username<input name="username" required maxlength="20"></label>
    <label>Password<input type="password" name="password" required minlength="6"></label>
    <label>Role<select name="role"><option value="teacher">Teacher</option><option value="admin">Admin</option></select></label>
    <button>Create account</button>
  </form>
</div>
<div class="box">
  <h2>Staff accounts</h2>
  <table><tr><th>Username</th><th>Role</th><th></th></tr>
  <?php foreach ($staff as $u): ?>
  <tr><td><?= e($u["username"]) ?></td><td><?= e($u["role"]) ?></td>
      <td><?php if ($u["username"] !== $_SESSION["user"]): ?><form method="post"><?= token() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="username" value="<?= e($u["username"]) ?>"><button class="light">Delete</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></table>
</div>
<?php page_end();

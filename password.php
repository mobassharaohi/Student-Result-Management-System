<?php
require "config.php";
need_login(["admin", "teacher", "student"]);
$msg = $err = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $row = rows(q("SELECT password FROM users WHERE username = ?", "s", $_SESSION["user"]))[0];
    $new = $_POST["new"] ?? "";
    if (!password_verify($_POST["old"] ?? "", $row["password"])) $err = "Current password is wrong.";
    elseif (strlen($new) < 6) $err = "New password must be at least 6 characters.";
    elseif ($new !== ($_POST["again"] ?? "")) $err = "The two new passwords do not match.";
    else {
        q("UPDATE users SET password = ? WHERE username = ?", "ss", password_hash($new, PASSWORD_DEFAULT), $_SESSION["user"]);
        $msg = "Password changed.";
    }
}
page_top("Change password");
if (role() === "student") echo '<p><a href="student.php">Back to my result</a></p>';
?>
<div class="box">
  <h2>Change password</h2>
  <p class="msg"><?= e($msg) ?></p><p class="error"><?= e($err) ?></p>
  <form method="post" class="grid">
    <?= token() ?>
    <label>Current password<input type="password" name="old" required></label>
    <label>New password<input type="password" name="new" required minlength="6"></label>
    <label>New password again<input type="password" name="again" required minlength="6"></label>
    <button>Change</button>
  </form>
</div>
<?php page_end();

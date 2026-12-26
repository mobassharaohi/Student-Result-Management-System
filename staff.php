<?php
require "config.php";
need_login(["admin", "teacher"]);
$msg = $err = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $roll = trim($_POST["roll"] ?? "");
    $name = trim($_POST["name"] ?? "");
    $dept = trim($_POST["department"] ?? "");
    $batch = trim($_POST["batch"] ?? "");
    $pass = $_POST["password"] ?? "";
    if (!preg_match('/^[A-Za-z0-9-]{3,20}$/', $roll)) $err = "ID must be 3-20 letters, digits or dashes.";
    elseif ($name === "" || $dept === "" || $batch === "") $err = "Name, department and batch are required.";
    elseif (strlen($pass) < 6) $err = "Give the student a password of at least 6 characters.";
    elseif (rows(q("SELECT roll FROM students WHERE roll = ?", "s", $roll)) || rows(q("SELECT username FROM users WHERE username = ?", "s", $roll)))
        $err = "This ID already exists.";
    else {
        q("INSERT INTO students (roll, name, department, batch) VALUES (?, ?, ?, ?)", "ssss", $roll, $name, $dept, $batch);
        q("INSERT INTO users VALUES (?, ?, 'student')", "ss", $roll, password_hash($pass, PASSWORD_DEFAULT));
        header("Location: student_edit.php?roll=" . urlencode($roll));
        exit;
    }
}

$find = trim($_GET["q"] ?? "");
$like = "%" . $find . "%";
$list = rows(q("SELECT * FROM students WHERE roll LIKE ? OR name LIKE ? ORDER BY roll", "ss", $like, $like));
page_top("Students");
?>
<div class="box">
  <h2>Add new student</h2>
  <p class="msg"><?= e($msg) ?></p><p class="error"><?= e($err) ?></p>
  <form method="post" class="grid">
    <?= token() ?>
    <label>Student ID<input name="roll" required maxlength="20"></label>
    <label>Name<input name="name" required maxlength="60"></label>
    <label>Department<input name="department" value="CSE" required maxlength="40"></label>
    <label>Batch<input name="batch" placeholder="Fall 2024" required maxlength="20"></label>
    <label>Login password<input type="password" name="password" required minlength="6"></label>
    <button>Add student</button>
  </form>
</div>
<div class="box">
  <h2>All students</h2>
  <form method="get" class="grid" style="grid-template-columns:1fr auto;margin-bottom:10px">
    <label>Search by ID or name<input name="q" value="<?= e($find) ?>"></label><button class="light">Search</button>
  </form>
  <table>
    <tr><th>ID</th><th>Name</th><th>Department</th><th>Batch</th><th>CGPA</th><th></th></tr>
    <?php foreach ($list as $s):
        $rs = rows(q("SELECT marks, credit FROM results WHERE roll = ?", "s", $s["roll"])); ?>
    <tr><td><?= e($s["roll"]) ?></td><td><?= e($s["name"]) ?></td><td><?= e($s["department"]) ?></td><td><?= e($s["batch"]) ?></td>
        <td><?= $rs ? number_format(gpa($rs), 2) : "-" ?></td>
        <td><a href="student_edit.php?roll=<?= urlencode($s["roll"]) ?>">Open</a></td></tr>
    <?php endforeach; if (!$list) echo "<tr><td colspan='6'>No student found.</td></tr>"; ?>
  </table>
</div>
<?php page_end();

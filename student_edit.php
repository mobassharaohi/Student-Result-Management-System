<?php
require "config.php";
need_login(["admin", "teacher"]);
$roll = (string)($_GET["roll"] ?? $_POST["roll"] ?? "");
$s = rows(q("SELECT * FROM students WHERE roll = ?", "s", $roll))[0] ?? null;
if (!$s) { header("Location: staff.php"); exit; }
$msg = $err = "";
$self = "student_edit.php?roll=" . urlencode($roll);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $act = $_POST["act"] ?? "";
    if ($act === "info") {
        $name = trim($_POST["name"] ?? ""); $dept = trim($_POST["department"] ?? ""); $batch = trim($_POST["batch"] ?? "");
        if ($name === "" || $dept === "" || $batch === "") $err = "Name, department and batch are required.";
        else {
            q("UPDATE students SET name=?, department=?, batch=?, email=?, phone=? WHERE roll=?", "ssssss",
              $name, $dept, $batch, trim($_POST["email"] ?? ""), trim($_POST["phone"] ?? ""), $roll);
            $msg = "Student information updated.";
        }
    } elseif ($act === "password") {
        if (strlen($_POST["password"] ?? "") < 6) $err = "Password must be at least 6 characters.";
        else { q("UPDATE users SET password=? WHERE username=? AND role='student'", "ss", password_hash($_POST["password"], PASSWORD_DEFAULT), $roll); $msg = "Student password reset."; }
    } elseif ($act === "result") {
        $sem = filter_var($_POST["semester"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 12]]);
        $marks = filter_var($_POST["marks"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 0, "max_range" => 100]]);
        $credit = (float)($_POST["credit"] ?? 0);
        $code = strtoupper(trim($_POST["course_code"] ?? "")); $title = trim($_POST["course_title"] ?? "");
        if ($sem === false || $marks === false || $code === "" || $title === "" || $credit <= 0 || $credit > 9) $err = "Check semester (1-12), course, credit and marks (0-100).";
        else {
            $stmt = $conn->prepare(
                "INSERT INTO results (roll, semester, course_code, course_title, credit, marks)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE course_title=VALUES(course_title),
                                         credit=VALUES(credit), marks=VALUES(marks)"
            );
            if ($stmt && $stmt->bind_param("sissdi", $roll, $sem, $code, $title, $credit, $marks)
                      && $stmt->execute()) {
                $msg = "Result saved.";
            } else {
                $err = "Could not save the result. Please try again.";
            }
            if ($stmt) $stmt->close();
        }
    } elseif ($act === "delresult") {
        q("DELETE FROM results WHERE id = ? AND roll = ?", "is", (int)($_POST["id"] ?? 0), $roll);
        $msg = "Result row deleted.";
    } elseif ($act === "delete" && role() === "admin") {
        q("DELETE FROM students WHERE roll = ?", "s", $roll);
        q("DELETE FROM users WHERE username = ? AND role = 'student'", "s", $roll);
        header("Location: staff.php");
        exit;
    }
    $s = rows(q("SELECT * FROM students WHERE roll = ?", "s", $roll))[0];
}

$all = rows(q("SELECT * FROM results WHERE roll = ? ORDER BY semester, course_code", "s", $roll));
$bySem = [];
foreach ($all as $r) $bySem[$r["semester"]][] = $r;
page_top("Edit student");
?>
<p><a href="staff.php">&larr; All students</a></p>
<p class="msg"><?= e($msg) ?></p><p class="error"><?= e($err) ?></p>

<div class="box">
  <h2>Student information (ID <?= e($roll) ?>)</h2>
  <form method="post" class="grid">
    <?= token() ?><input type="hidden" name="roll" value="<?= e($roll) ?>"><input type="hidden" name="act" value="info">
    <label>Name<input name="name" value="<?= e($s["name"]) ?>" required maxlength="60"></label>
    <label>Department<input name="department" value="<?= e($s["department"]) ?>" required maxlength="40"></label>
    <label>Batch<input name="batch" value="<?= e($s["batch"]) ?>" required maxlength="20"></label>
    <label>Email<input type="email" name="email" value="<?= e($s["email"]) ?>" maxlength="80"></label>
    <label>Phone<input name="phone" value="<?= e($s["phone"]) ?>" maxlength="20"></label>
    <button>Save information</button>
  </form>
  <h3>Reset login password</h3>
  <form method="post" class="grid">
    <?= token() ?><input type="hidden" name="roll" value="<?= e($roll) ?>"><input type="hidden" name="act" value="password">
    <label>New password<input type="password" name="password" required minlength="6"></label>
    <button class="light">Reset password</button>
  </form>
</div>

<div class="box">
  <h2>Add or update a result</h2>
  <p class="muted">Use the same semester and course code to change marks.</p>
  <form method="post" class="grid">
    <?= token() ?><input type="hidden" name="roll" value="<?= e($roll) ?>"><input type="hidden" name="act" value="result">
    <label>Semester (1-12)<input type="number" name="semester" min="1" max="12" required></label>
    <label>Course code<input name="course_code" required maxlength="20"></label>
    <label>Course title<input name="course_title" required maxlength="60"></label>
    <label>Credit<input type="number" name="credit" value="3" step="0.5" min="0.5" max="9" required></label>
    <label>Marks (0-100)<input type="number" name="marks" min="0" max="100" required></label>
    <button>Save result</button>
  </form>
</div>

<?php foreach ($bySem as $n => $list): ?>
<div class="box">
  <h2>Semester <?= $n ?> <span class="muted">GPA <?= number_format(gpa($list), 2) ?></span></h2>
  <table>
    <tr><th>Code</th><th>Title</th><th>Credit</th><th>Marks</th><th>Grade</th><th></th></tr>
    <?php foreach ($list as $r): [$l] = grade((int)$r["marks"]); ?>
    <tr><td><?= e($r["course_code"]) ?></td><td><?= e($r["course_title"]) ?></td><td><?= e($r["credit"]) ?></td><td><?= (int)$r["marks"] ?></td>
        <td class="<?= $l === "F" ? "fail" : "" ?>"><?= $l ?></td>
        <td><form method="post"><?= token() ?><input type="hidden" name="roll" value="<?= e($roll) ?>"><input type="hidden" name="act" value="delresult"><input type="hidden" name="id" value="<?= (int)$r["id"] ?>"><button class="light">Delete</button></form></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endforeach; ?>
<?php if ($all): ?><p>CGPA: <b><?= number_format(gpa($all), 2) ?></b></p><?php endif; ?>

<?php if (role() === "admin"): ?>
<div class="box">
  <h2>Delete student (admin only)</h2>
  <form method="post"><?= token() ?><input type="hidden" name="roll" value="<?= e($roll) ?>"><input type="hidden" name="act" value="delete">
    <label style="flex-direction:row;align-items:center;gap:8px"><input type="checkbox" required style="width:auto"> I understand this deletes the student's account and all results.</label>
    <button class="danger">Delete student</button></form>
</div>
<?php endif;
page_end();

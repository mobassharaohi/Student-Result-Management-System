<?php
require "config.php";
need_login("student");

// a student can only ever see his or her own ID
$roll = $_SESSION["user"];
$s = rows(q("SELECT * FROM students WHERE roll = ?", "s", $roll))[0] ?? null;
$all = rows(q("SELECT * FROM results WHERE roll = ? ORDER BY semester, course_code", "s", $roll));

$bySem = [];
foreach ($all as $r) $bySem[$r["semester"]][] = $r;
$sems = array_keys($bySem);
$sel = (int)($_GET["semester"] ?? 0);
if (!isset($bySem[$sel])) $sel = $sems ? max($sems) : 0;

page_top("My Result");
if (!$s) { echo '<div class="box">No student record found for your ID. Contact your teacher.</div>'; page_end(); exit; }
?>
<div class="box">
  <h2><?= e($s["name"]) ?></h2>
  <p class="muted">ID <?= e($s["roll"]) ?> | <?= e($s["department"]) ?> | Batch <?= e($s["batch"]) ?><?= $s["email"] ? " | " . e($s["email"]) : "" ?><?= $s["phone"] ? " | " . e($s["phone"]) : "" ?></p>
  <?php if ($all): ?>
  <div class="cards">
    <div class="stat"><b><?= number_format(gpa($all), 2) ?></b>CGPA (all semesters)</div>
    <div class="stat"><b><?= number_format(gpa($bySem[$sel]), 2) ?></b>GPA of semester <?= $sel ?></div>
  </div>
  <?php endif; ?>
</div>
<?php if (!$all): ?>
<div class="box">No result has been published yet.</div>
<?php else: ?>
<div class="box">
  <form method="get" class="grid" style="grid-template-columns:200px auto">
    <label>Semester
      <select name="semester" onchange="this.form.submit()">
        <?php foreach ($sems as $n) echo "<option value='$n'" . ($n == $sel ? " selected" : "") . ">Semester $n</option>"; ?>
      </select>
    </label>
    <noscript><button>Show</button></noscript>
  </form>
  <h3>Semester <?= $sel ?></h3>
  <table>
    <tr><th>Course code</th><th>Course title</th><th>Credit</th><th>Marks</th><th>Grade</th><th>Point</th></tr>
    <?php foreach ($bySem[$sel] as $r): [$l, $p] = grade((int)$r["marks"]); ?>
    <tr><td><?= e($r["course_code"]) ?></td><td><?= e($r["course_title"]) ?></td><td><?= e($r["credit"]) ?></td><td><?= (int)$r["marks"] ?></td>
        <td class="<?= $l === "F" ? "fail" : "" ?>"><?= $l ?></td><td><?= number_format($p, 2) ?></td></tr>
    <?php endforeach; ?>
  </table>

  <h3>All semesters</h3>
  <table>
    <tr><th>Semester</th><th>Courses</th><th>GPA</th></tr>
    <?php foreach ($bySem as $n => $list): ?>
    <tr><td><a href="?semester=<?= $n ?>">Semester <?= $n ?></a></td><td><?= count($list) ?></td><td><?= number_format(gpa($list), 2) ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif;
page_end();

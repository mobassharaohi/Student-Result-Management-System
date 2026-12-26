<?php
// Operating System lab part: FCFS, SJF and Round Robin on result-processing requests.
require "config.php";
need_login(["admin", "teacher"]);
$students = rows(q("SELECT roll, name FROM students ORDER BY roll"));

function show($title, $roll, $bt, $ct) {
    $n = count($bt);
    echo "<div class='box'><h2>" . e($title) . "</h2><table><tr><th>ID</th><th>BT</th><th>CT</th><th>TAT</th><th>WT</th></tr>";
    for ($i = 0; $i < $n; $i++)
        echo "<tr><td>" . e($roll[$i]) . "</td><td>{$bt[$i]}</td><td>{$ct[$i]}</td><td>{$ct[$i]}</td><td>" . ($ct[$i] - $bt[$i]) . "</td></tr>";
    printf("</table><p>Average TAT: %.2f &nbsp; Average WT: %.2f</p></div>", array_sum($ct) / $n, (array_sum($ct) - array_sum($bt)) / $n);
}

page_top("CPU Scheduling");
echo '<div class="box"><h2>Result processing queue</h2><p class="muted">Each student is a process. All arrive at time 0. Enter burst times.</p><form method="post" class="grid">' . token();
foreach ($students as $s)
    echo "<label>" . e($s["roll"]) . " " . e($s["name"]) . "<input type='number' name='bt[" . e($s["roll"]) . "]' min='1' max='100' required value='" . e($_POST["bt"][$s["roll"]] ?? "") . "'></label>";
echo "<label>Time quantum<input type='number' name='tq' min='1' required value='" . e($_POST["tq"] ?? 2) . "'></label><button>Run all three</button></form></div>";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $students) {
    $roll = []; $bt = [];
    foreach ($students as $s) { $roll[] = $s["roll"]; $bt[] = (int)($_POST["bt"][$s["roll"]] ?? 0); }
    $tq = (int)($_POST["tq"] ?? 0);
    $n = count($bt);
    if (min($bt) < 1 || max($bt) > 100 || $tq < 1) {
        echo "<p class='error'>Burst time must be 1-100 and quantum at least 1.</p>";
    } else {
        $ct = []; $time = 0;                                   // FCFS
        for ($i = 0; $i < $n; $i++) { $time += $bt[$i]; $ct[$i] = $time; }
        show("FCFS", $roll, $bt, $ct);

        $order = $bt; asort($order); $ct = []; $time = 0;      // SJF (non-preemptive)
        foreach ($order as $i => $b) { $time += $b; $ct[$i] = $time; }
        show("SJF", $roll, $bt, $ct);

        $rt = $bt; $ct = []; $time = 0; $done = 0;             // Round Robin
        while ($done < $n)
            for ($i = 0; $i < $n; $i++)
                if ($rt[$i] > 0) {
                    $run = min($tq, $rt[$i]); $time += $run; $rt[$i] -= $run;
                    if ($rt[$i] == 0) { $ct[$i] = $time; $done++; }
                }
        show("Round Robin (quantum $tq)", $roll, $bt, $ct);
    }
}
page_end();

<?php
// ============ DATABASE SETTINGS (XAMPP) ============
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "result_portal";
// ====================================================

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_errno) {
    exit("Database connection failed. Check the settings in config.php.");
}
$conn->set_charset("utf8mb4");

$https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https";
session_set_cookie_params(["httponly" => true, "secure" => $https, "samesite" => "Lax"]);
session_start();
if (empty($_SESSION["token"])) {
    $_SESSION["token"] = bin2hex(random_bytes(16));
}
// every POST form must carry the session token
if ($_SERVER["REQUEST_METHOD"] === "POST" && !hash_equals($_SESSION["token"], (string)($_POST["token"] ?? ""))) {
    exit("Form expired. Go back and reload the page.");
}

function e($t) { return htmlspecialchars((string)$t, ENT_QUOTES); }
function token() { return '<input type="hidden" name="token" value="' . e($_SESSION["token"]) . '">'; }
function role() { return $_SESSION["role"] ?? ""; }
function is_staff() { return in_array(role(), ["admin", "teacher"], true); }

function need_login($roles) {
    if (!in_array(role(), (array)$roles, true)) {
        header("Location: index.php");
        exit;
    }
}

function q($sql, $types = "", ...$vals) {       // run a prepared query
    global $conn;
    $st = $conn->prepare($sql);
    if ($types !== "") $st->bind_param($types, ...$vals);
    $st->execute();
    return $st;
}
function rows($st) { return $st->get_result()->fetch_all(MYSQLI_ASSOC); }

// marks -> [letter, grade point]
function grade($m) {
    foreach ([[80,"A+",4.00],[75,"A",3.75],[70,"A-",3.50],[65,"B+",3.25],[60,"B",3.00],[55,"B-",2.75],[50,"C+",2.50],[45,"C",2.25],[40,"D",2.00]] as [$min, $l, $p])
        if ($m >= $min) return [$l, $p];
    return ["F", 0.00];
}

// GPA of a list of result rows (weighted by credit)
function gpa($list) {
    $pts = 0; $cr = 0;
    foreach ($list as $r) { $pts += grade((int)$r["marks"])[1] * $r["credit"]; $cr += $r["credit"]; }
    return $cr ? $pts / $cr : 0;
}

function page_top($title) {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($title) . ' - Student Result Portal</title><link rel="stylesheet" href="style.css"></head><body><main>';
    echo '<header><h1>Student Result Portal</h1>';
    if (role()) {
        echo '<nav>';
        if (is_staff()) echo '<a href="staff.php">Students</a>';
        if (role() === "admin") echo '<a href="admin.php">Teachers</a>';
        if (is_staff()) echo '<a href="scheduling.php">CPU Scheduling</a>';
        echo '<a href="password.php">Change password</a><a href="logout.php">Logout (' . e($_SESSION["user"]) . ')</a></nav>';
    }
    echo '</header>';
}
function page_end() { echo '</main></body></html>'; }

<?php
require "config.php";
$error = "";

if (role()) {                                   // already logged in
    header("Location: " . (is_staff() ? "staff.php" : "student.php"));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user = trim($_POST["username"] ?? "");
    $row = rows(q("SELECT * FROM users WHERE username = ?", "s", $user))[0] ?? null;
    // always run password_verify so response time does not reveal valid usernames
    $hash = $row["password"] ?? '$2y$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ0123';
    if (password_verify($_POST["password"] ?? "", $hash) && $row) {
        session_regenerate_id(true);
        $_SESSION["user"] = $row["username"];
        $_SESSION["role"] = $row["role"];
        header("Location: " . ($row["role"] === "student" ? "student.php" : "staff.php"));
        exit;
    }
    $error = "Wrong ID or password.";
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Student Result Portal</title>
  <link rel="stylesheet" href="style.css?v=campus1">
</head>
<body class="login-page">
  <main class="login-shell">
    <section class="campus" aria-labelledby="portal-title">
      <div class="portal-name">
        <svg class="cap" viewBox="0 0 64 52" fill="none" aria-hidden="true">
          <path d="M2 17 32 3l30 14-30 14z" fill="currentColor"/>
          <path d="M14 26v11q18 14 36 0V26L32 34Z" fill="currentColor"/>
          <path d="M58 19v16" stroke="currentColor" stroke-width="2.7"/>
          <circle cx="58" cy="36" r="3" fill="currentColor"/>
          <path d="m58 36-3.2 9h6.4z" fill="currentColor"/>
        </svg>
        <h1 id="portal-title">Student Result <span>Portal</span></h1>
      </div>
    </section>
    <section class="sign-in" aria-labelledby="login-title">
      <div class="login-content">
        <h2 id="login-title">Welcome back</h2>
        <p class="intro" id="login-guide">Log in with your student ID or staff username.</p>
        <form method="post" aria-describedby="login-guide">
          <?= token() ?>
          <?php if ($error !== ""): ?>
            <p class="error" role="alert"><?= e($error) ?></p>
          <?php endif; ?>
          <div class="field">
            <label for="username">Student ID or username</label>
            <div class="input-row">
              <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="7.5" r="4"/><path d="M4.5 21v-2A5.5 5.5 0 0 1 10 13.5h4a5.5 5.5 0 0 1 5.5 5.5v2"/>
              </svg>
              <input type="text" name="username" id="username" autocomplete="username"
                     autocapitalize="none" spellcheck="false" placeholder="Enter ID or username"
                     value="<?= e($user ?? '') ?>" required>
            </div>
          </div>
          <div class="field">
            <label for="password">Password</label>
            <div class="input-row">
              <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true">
                <rect x="4.5" y="10" width="15" height="11" rx="2.8"/>
                <path d="M7.5 10V7a4.5 4.5 0 1 1 9 0v3M12 14.5V17"/>
              </svg>
              <input type="password" name="password" id="password" placeholder="Enter password"
                     autocomplete="current-password" required>
              <button id="reveal" class="eye" type="button" aria-label="Show password"
                      aria-controls="password" title="Show password" hidden>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                  <circle cx="12" cy="12" r="3"/>
                  <path class="slash" d="M3.5 3.5 20.5 20.5"/>
                </svg>
              </button>
            </div>
          </div>
          <button class="submit-login" type="submit">Log in
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
          </button>
        </form>
        <details class="login-help">
          <summary>Need help logging in?
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </summary>
          <p>Students, enter your full ID including the dashes. If you forgot your password, ask your teacher to reset it. Teachers and admins should use their staff username and contact the portal administrator for help.</p>
        </details>
      </div>
    </section>
  </main>
  <script>
    const password = document.getElementById('password');
    const reveal = document.getElementById('reveal');
    reveal.hidden = false;
    reveal.addEventListener('click', () => {
      const show = password.type === 'password';
      password.type = show ? 'text' : 'password';
      reveal.classList.toggle('showing', show);
      reveal.title = show ? 'Hide password' : 'Show password';
      reveal.setAttribute('aria-label', reveal.title);
    });
  </script>
</body>
</html>

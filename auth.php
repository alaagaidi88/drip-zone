<?php
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$success = '';
$mode = $_GET['mode'] ?? 'login'; // 'login' or 'register'

// ── REGISTER ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $mode = 'register';
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($username)>50 || strlen($email)>100) $errors[] = 'Username or email is too long.';
    if (strlen($username) < 3)                        $errors[] = 'Username must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))   $errors[] = 'Please enter a valid email address.';
    if (strlen($password) < 6)                        $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)                       $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $db = getDB();
        // Check for duplicate username / email
        $check = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        if ($check->fetch()) {
            $errors[] = 'Username or email already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $hash]);
            session_regenerate_id(true);
            $_SESSION['user_id']   = $db->lastInsertId();
            $_SESSION['username']  = $username;
            $_SESSION['toast']     = '🎉 Welcome to DRIP ZONE, ' . htmlspecialchars($username) . '!';
            header('Location: index.php');
            exit;
        }
    }
}

// ── LOGIN ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $mode = 'login';
    $identifier = trim($_POST['identifier'] ?? ''); // username OR email
    $password   = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $errors[] = 'Please fill in all fields.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['toast']    = '👋 Welcome back, ' . htmlspecialchars($user['username']) . '!';
            $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect);
            exit;
        } else {
            $errors[] = 'Invalid username/email or password.';
        }
    }
}

$pageTitle = $mode === 'register' ? 'Create Account' : 'Sign In';
?>
<?php include 'includes/header.php'; ?>

<style>
/* Auth-specific styles */
.auth-wrapper {
  min-height: calc(100vh - 64px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 3rem 1rem;
  position: relative;
  overflow: hidden;
}

.auth-wrapper::before {
  content: '';
  position: fixed;
  inset: 0;
  background:
    radial-gradient(ellipse at 20% 40%, rgba(0,255,136,0.07) 0%, transparent 55%),
    radial-gradient(ellipse at 80% 60%, rgba(255,51,102,0.07) 0%, transparent 55%);
  pointer-events: none;
}

.auth-card {
  width: 100%;
  max-width: 460px;
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 2.5rem;
  position: relative;
  z-index: 1;
  box-shadow: 0 32px 80px rgba(0,0,0,0.5);
}

.auth-card::before {
  content: '';
  position: absolute;
  inset: -1px;
  border-radius: 17px;
  background: linear-gradient(135deg, rgba(0,255,136,0.15), transparent 50%, rgba(255,51,102,0.1));
  z-index: -1;
  opacity: 0;
  transition: opacity 0.4s;
}
.auth-card:hover::before { opacity: 1; }

.auth-logo {
  font-family: var(--font-display);
  font-size: 2.5rem;
  letter-spacing: 4px;
  text-align: center;
  margin-bottom: 0.25rem;
}
.auth-logo span { color: var(--accent); }

.auth-tagline {
  text-align: center;
  font-family: var(--font-mono);
  font-size: 0.65rem;
  color: var(--muted);
  letter-spacing: 2px;
  text-transform: uppercase;
  margin-bottom: 2rem;
}

/* Tab switcher */
.auth-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  background: var(--bg3);
  border: 1px solid var(--border);
  border-radius: 100px;
  padding: 3px;
  margin-bottom: 2rem;
}
.auth-tab {
  padding: 8px;
  text-align: center;
  font-size: 0.8rem;
  font-weight: 700;
  letter-spacing: 1px;
  text-transform: uppercase;
  text-decoration: none;
  border-radius: 100px;
  color: var(--muted);
  transition: all 0.2s;
}
.auth-tab.active {
  background: var(--accent);
  color: var(--bg);
}

/* Form fields */
.auth-form { display: flex; flex-direction: column; gap: 1rem; }

.auth-field { display: flex; flex-direction: column; gap: 6px; }
.auth-field label {
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 1.5px;
  text-transform: uppercase;
  color: var(--muted);
}
.auth-field input {
  padding: 12px 14px;
  background: var(--bg3);
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text);
  font-family: var(--font-body);
  font-size: 0.9rem;
  outline: none;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.auth-field input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(0,255,136,0.1);
}

.auth-submit {
  width: 100%;
  padding: 14px;
  background: var(--accent);
  color: var(--bg);
  border: none;
  border-radius: 100px;
  font-family: var(--font-body);
  font-size: 1rem;
  font-weight: 800;
  letter-spacing: 1px;
  text-transform: uppercase;
  cursor: pointer;
  transition: all 0.3s;
  margin-top: 0.5rem;
}
.auth-submit:hover {
  background: #00e07a;
  transform: translateY(-2px);
  box-shadow: 0 0 24px rgba(0,255,136,0.35);
}

.auth-divider {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--muted);
  font-size: 0.75rem;
  margin: 0.25rem 0;
}
.auth-divider::before,
.auth-divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: var(--border);
}

.auth-errors {
  background: rgba(255,51,102,0.1);
  border: 1px solid rgba(255,51,102,0.3);
  border-radius: 8px;
  padding: 12px 14px;
  margin-bottom: 1rem;
}
.auth-errors p {
  color: var(--accent2);
  font-size: 0.82rem;
  display: flex;
  align-items: center;
  gap: 6px;
}
.auth-errors p + p { margin-top: 4px; }

.auth-perks {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-top: 1.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid var(--border);
}
.auth-perk {
  font-size: 0.75rem;
  color: var(--muted);
  display: flex;
  align-items: center;
  gap: 8px;
}
</style>

<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-logo">DRIP<span>ZONE</span></div>
    <div class="auth-tagline">// Gen Z Streetwear Store</div>

    <!-- Tab switcher -->
    <div class="auth-tabs">
      <a href="auth.php?mode=login"    class="auth-tab <?= $mode === 'login'    ? 'active' : '' ?>">SIGN IN</a>
      <a href="auth.php?mode=register" class="auth-tab <?= $mode === 'register' ? 'active' : '' ?>">REGISTER</a>
    </div>

    <!-- Errors -->
    <?php if (!empty($errors)): ?>
    <div class="auth-errors">
      <?php foreach ($errors as $e): ?>
      <p>⚠️ <?= htmlspecialchars($e) ?></p>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- LOGIN FORM -->
    <?php if ($mode === 'login'): ?>
    <form method="POST" class="auth-form" id="loginForm"><input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <div class="auth-field">
        <label>Username or Email</label>
        <input type="text" name="identifier" placeholder="your_username or email@site.com"
               value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>" required autofocus>
      </div>
      <div class="auth-field">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required>
      </div>
      <button type="submit" name="login" class="auth-submit">🔓 SIGN IN</button>
    </form>
    <div class="auth-divider">or</div>
    <p style="text-align:center;font-size:0.8rem;color:var(--muted);">
      No account? <a href="auth.php?mode=register" style="color:var(--accent);font-weight:700;">Create one →</a>
    </p>

    <!-- REGISTER FORM -->
    <?php else: ?>
    <form method="POST" class="auth-form" id="registerForm"><input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <div class="auth-field">
        <label>Username</label>
        <input type="text" name="username" id="reg_username" placeholder="coolkid_99"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus autocomplete="off">
      </div>
      <div class="auth-field">
        <label>Email</label>
        <input type="email" name="email" id="reg_email" placeholder="you@example.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="off">
      </div>
      <div class="auth-field">
        <label>Password</label>
        <input type="password" name="password" id="reg_password" placeholder="Min. 6 characters" required>
        <div style="margin-top:6px;height:4px;background:var(--border);border-radius:2px;overflow:hidden;">
          <div id="passwordStrengthBar" style="height:100%;width:0%;transition:width 0.3s,background 0.3s;border-radius:2px;"></div>
        </div>
        <span id="passwordStrengthLabel" style="font-size:0.65rem;font-family:var(--font-mono);margin-top:3px;display:block;"></span>
      </div>
      <div class="auth-field">
        <label>Confirm Password</label>
        <input type="password" name="confirm_password" id="reg_confirm" placeholder="Repeat password" required>
      </div>
      <button type="submit" name="register" class="auth-submit">🚀 CREATE ACCOUNT</button>
    </form>
    <div class="auth-divider">or</div>
    <p style="text-align:center;font-size:0.8rem;color:var(--muted);">
      Already have an account? <a href="auth.php?mode=login" style="color:var(--accent);font-weight:700;">Sign in →</a>
    </p>
    <?php endif; ?>

    <!-- Perks -->
    <div class="auth-perks">
      <?php foreach (['🔒 Secure account', '📦 Cash on delivery', '💚 Free delivery from 300 TND'] as $p): ?>
      <div class="auth-perk"><?= $p ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

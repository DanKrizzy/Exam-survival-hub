<?php
require_once 'config.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login – Exam Survival Hub</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;600;700&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg: #0a0a0f;
  --surface: #12121a;
  --border: #1e1e2e;
  --accent: #ff6b35;
  --accent2: #ffd60a;
  --text: #e8e8f0;
  --muted: #6b6b8a;
  --danger: #ff4757;
  --success: #2ed573;
}

body {
  background: var(--bg);
  color: var(--text);
  font-family: 'Space Grotesk', sans-serif;
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background-image:
    radial-gradient(circle at 20% 50%, rgba(255,107,53,0.08) 0%, transparent 50%),
    radial-gradient(circle at 80% 20%, rgba(255,214,10,0.05) 0%, transparent 40%);
}

.auth-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 40px;
  width: 100%;
  max-width: 420px;
}

.logo {
  text-align: center;
  margin-bottom: 32px;
}

.logo-icon {
  font-size: 40px;
  display: block;
  margin-bottom: 8px;
}

.logo h1 {
  font-size: 22px;
  font-weight: 700;
  color: var(--text);
}

.logo p {
  font-size: 13px;
  color: var(--muted);
  margin-top: 4px;
}

.tabs {
  display: flex;
  background: var(--bg);
  border-radius: 8px;
  padding: 4px;
  margin-bottom: 28px;
}

.tab {
  flex: 1;
  padding: 8px;
  text-align: center;
  font-size: 14px;
  font-weight: 600;
  border-radius: 6px;
  cursor: pointer;
  color: var(--muted);
  transition: all 0.2s;
  border: none;
  background: none;
}

.tab.active {
  background: var(--accent);
  color: white;
}

.form-group {
  margin-bottom: 16px;
}

label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--muted);
  margin-bottom: 6px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

input {
  width: 100%;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 12px 14px;
  color: var(--text);
  font-size: 15px;
  font-family: inherit;
  transition: border-color 0.2s;
  outline: none;
}

input:focus {
  border-color: var(--accent);
}

.btn-primary {
  width: 100%;
  background: var(--accent);
  color: white;
  border: none;
  border-radius: 8px;
  padding: 13px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  margin-top: 8px;
  font-family: inherit;
  transition: opacity 0.2s, transform 0.1s;
}

.btn-primary:hover { opacity: 0.9; }
.btn-primary:active { transform: scale(0.99); }

.error-msg {
  background: rgba(255,71,87,0.15);
  border: 1px solid rgba(255,71,87,0.3);
  color: var(--danger);
  border-radius: 8px;
  padding: 10px 14px;
  font-size: 14px;
  margin-bottom: 16px;
  display: none;
}

.success-msg {
  background: rgba(46,213,115,0.1);
  border: 1px solid rgba(46,213,115,0.3);
  color: var(--success);
  border-radius: 8px;
  padding: 10px 14px;
  font-size: 14px;
  margin-bottom: 16px;
  display: none;
}

.form-panel { display: none; }
.form-panel.active { display: block; }

.hint { font-size: 12px; color: var(--muted); text-align: center; margin-top: 16px; }
</style>
</head>
<body>
<div class="auth-card">
  <div class="logo">
    <span class="logo-icon">📚</span>
    <h1>Exam Survival Hub</h1>
    <p>Study smart. Pass fast.</p>
  </div>

  <div class="tabs">
    <button class="tab active" onclick="switchTab('login')">Log In</button>
    <button class="tab" onclick="switchTab('register')">Register</button>
  </div>

  <div id="error-msg" class="error-msg"></div>
  <div id="success-msg" class="success-msg"></div>

  <!-- LOGIN -->
  <div id="login-panel" class="form-panel active">
    <div class="form-group">
      <label>Username or Email</label>
      <input type="text" id="login-field" placeholder="your username or email" autocomplete="username">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" id="login-pass" placeholder="••••••••" autocomplete="current-password">
    </div>
    <button class="btn-primary" onclick="doLogin()">Log In →</button>
    <p class="hint">Admin: username <strong>admin</strong>, password <strong>admin123</strong></p>
  </div>

  <!-- REGISTER -->
  <div id="register-panel" class="form-panel">
    <div class="form-group">
      <label>Username</label>
      <input type="text" id="reg-username" placeholder="choose a username">
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="email" id="reg-email" placeholder="your@email.com">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" id="reg-pass" placeholder="at least 6 characters">
    </div>
    <button class="btn-primary" onclick="doRegister()">Create Account →</button>
  </div>
</div>

<script>
function switchTab(tab) {
  document.querySelectorAll('.tab').forEach((t,i) => t.classList.toggle('active', (i===0&&tab==='login')||(i===1&&tab==='register')));
  document.getElementById('login-panel').classList.toggle('active', tab==='login');
  document.getElementById('register-panel').classList.toggle('active', tab==='register');
  hideMessages();
}

function showError(msg) {
  const el = document.getElementById('error-msg');
  el.textContent = msg; el.style.display = 'block';
  document.getElementById('success-msg').style.display = 'none';
}

function hideMessages() {
  document.getElementById('error-msg').style.display = 'none';
  document.getElementById('success-msg').style.display = 'none';
}

async function doLogin() {
  const login = document.getElementById('login-field').value.trim();
  const password = document.getElementById('login-pass').value;
  if (!login || !password) return showError('Please fill in all fields');

  const fd = new FormData();
  fd.append('action', 'login');
  fd.append('login', login);
  fd.append('password', password);

  try {
    const res = await fetch('auth.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.error) return showError(data.error);
    window.location = data.redirect;
  } catch(e) { showError('Network error'); }
}

async function doRegister() {
  const username = document.getElementById('reg-username').value.trim();
  const email = document.getElementById('reg-email').value.trim();
  const password = document.getElementById('reg-pass').value;
  if (!username || !email || !password) return showError('Please fill in all fields');

  const fd = new FormData();
  fd.append('action', 'register');
  fd.append('username', username);
  fd.append('email', email);
  fd.append('password', password);

  try {
    const res = await fetch('auth.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.error) return showError(data.error);
    window.location = data.redirect;
  } catch(e) { showError('Network error'); }
}

// Enter key support
document.addEventListener('keydown', e => {
  if (e.key === 'Enter') {
    if (document.getElementById('login-panel').classList.contains('active')) doLogin();
    else doRegister();
  }
});
</script>
</body>
</html>

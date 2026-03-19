<?php
require_once 'config.php';
requireLogin();
requireAdmin();
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel – Exam Survival Hub</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/app.css">
<style>
.admin-layout { max-width: 1200px; margin: 0 auto; padding: 24px 20px; }
.admin-title { font-size: 24px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }
.admin-tabs { display: flex; gap: 4px; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 4px; margin-bottom: 24px; width: fit-content; }
.atab { padding: 8px 18px; font-size: 13px; font-weight: 600; font-family: inherit; color: var(--muted); background: none; border: none; border-radius: 7px; cursor: pointer; }
.atab.active { background: var(--accent); color: white; }
.admin-panel { display: none; }
.admin-panel.active { display: block; }

table { width: 100%; border-collapse: collapse; }
th { text-align: left; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); padding: 10px 12px; border-bottom: 1px solid var(--border); }
td { padding: 10px 12px; font-size: 14px; border-bottom: 1px solid var(--border); vertical-align: middle; }
tr:hover td { background: var(--surface2); }

.table-wrap { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }

.badge-role { padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
.badge-admin { background: rgba(255,214,10,0.2); color: var(--accent2); }
.badge-student { background: var(--surface2); color: var(--muted); }

.btn-sm { padding: 5px 12px; font-size: 12px; border-radius: 6px; border: none; cursor: pointer; font-family: inherit; font-weight: 600; }
.btn-danger { background: rgba(255,71,87,0.15); color: var(--danger); border: 1px solid rgba(255,71,87,0.3); }
.btn-danger:hover { background: var(--danger); color: white; }
.btn-warn { background: rgba(255,214,10,0.12); color: var(--accent2); border: 1px solid rgba(255,214,10,0.3); }
.btn-warn:hover { background: var(--accent2); color: #000; }
.btn-success-sm { background: rgba(46,213,115,0.15); color: var(--success); border: 1px solid rgba(46,213,115,0.3); }
.btn-success-sm:hover { background: var(--success); color: #000; }

.add-course-form { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 20px; margin-bottom: 20px; }
.add-course-form h3 { font-size: 15px; font-weight: 700; margin-bottom: 14px; }
.form-inline { display: flex; gap: 10px; flex-wrap: wrap; }
.form-inline input { background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 9px 12px; color: var(--text); font-size: 14px; font-family: inherit; outline: none; flex: 1; min-width: 120px; }
.form-inline input:focus { border-color: var(--accent); }

.active-badge { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.active-badge.on { background: var(--success); }
.active-badge.off { background: var(--danger); }
</style>
</head>
<body>
<header class="header">
  <div class="header-inner">
    <div class="logo">
      <span>⚙</span>
      <span class="logo-text">Admin Panel</span>
    </div>
    <div class="header-actions">
      <a href="index.php" style="color:var(--muted);text-decoration:none;font-size:14px">← Back to Hub</a>
      <div class="user-menu">
        <div class="avatar" style="background:#ffd60a;color:#000">A</div>
        <span class="username"><?= h($user['username']) ?></span>
        <a href="auth.php?action=logout" class="logout-link">Logout</a>
      </div>
    </div>
  </div>
</header>

<div class="admin-layout">
  <div class="admin-title">⚙ Admin Panel</div>

  <div class="admin-tabs">
    <button class="atab active" onclick="switchAdminTab('users')">👥 Users</button>
    <button class="atab" onclick="switchAdminTab('resources')">📁 Resources</button>
    <button class="atab" onclick="switchAdminTab('questions')">❓ Questions</button>
    <button class="atab" onclick="switchAdminTab('courses')">📚 Courses</button>
  </div>

  <!-- USERS -->
  <div id="admin-users" class="admin-panel active">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Status</th><th>Username</th><th>Email</th><th>Role</th>
            <th>Joined</th><th>Last Login</th><th>Actions</th>
          </tr>
        </thead>
        <tbody id="users-tbody"><tr><td colspan="7" style="text-align:center;color:var(--muted)">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>

  <!-- RESOURCES -->
  <div id="admin-resources" class="admin-panel">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Title</th><th>Course</th><th>Uploader</th>
            <th>Views</th><th>DLs</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody id="resources-tbody"><tr><td colspan="7" style="text-align:center;color:var(--muted)">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>

  <!-- QUESTIONS -->
  <div id="admin-questions" class="admin-panel">
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Question</th><th>Course</th><th>Posted By</th><th>Upvotes</th><th>Actions</th></tr>
        </thead>
        <tbody id="questions-tbody"><tr><td colspan="5" style="text-align:center;color:var(--muted)">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>

  <!-- COURSES -->
  <div id="admin-courses" class="admin-panel">
    <div class="add-course-form">
      <h3>Add New Course</h3>
      <div class="form-inline">
        <input type="text" id="new-course-name" placeholder="Course name">
        <input type="text" id="new-course-code" placeholder="Code (e.g. CS201)">
        <input type="text" id="new-course-desc" placeholder="Description">
        <button class="btn-upload" onclick="addCourse()">Add Course</button>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>ID</th><th>Code</th><th>Name</th><th>Description</th><th>Resources</th></tr></thead>
        <tbody id="courses-tbody"><tr><td colspan="5" style="text-align:center;color:var(--muted)">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>
</div>

<script>
let adminSection = 'users';
const loaded = {};

function switchAdminTab(tab) {
  adminSection = tab;
  document.querySelectorAll('.atab').forEach((b,i) => {
    b.classList.toggle('active', ['users','resources','questions','courses'][i] === tab);
  });
  document.querySelectorAll('.admin-panel').forEach(p => p.classList.remove('active'));
  document.getElementById('admin-' + tab).classList.add('active');
  if (!loaded[tab]) { loadAdminTab(tab); loaded[tab] = true; }
}

async function loadAdminTab(tab) {
  if (tab === 'users') await loadAdminUsers();
  else if (tab === 'resources') await loadAdminResources();
  else if (tab === 'questions') await loadAdminQuestions();
  else if (tab === 'courses') await loadAdminCourses();
}

// Initial load
loadAdminUsers(); loaded.users = true;

async function loadAdminUsers() {
  const res = await fetch('api.php?action=admin_get_users');
  const users = await res.json();
  const tbody = document.getElementById('users-tbody');
  tbody.innerHTML = users.map(u => `
    <tr>
      <td><span class="active-badge ${u.is_active==1?'on':'off'}"></span></td>
      <td><strong>${esc(u.username)}</strong></td>
      <td>${esc(u.email)}</td>
      <td><span class="badge-role badge-${u.role}">${u.role}</span></td>
      <td style="color:var(--muted);font-size:12px">${u.created_at.substring(0,10)}</td>
      <td style="color:var(--muted);font-size:12px">${u.last_login ? u.last_login.substring(0,10) : 'Never'}</td>
      <td>
        ${u.role !== 'admin' ? `<button class="btn-sm btn-warn" onclick="toggleUser(${u.id}, this)">${u.is_active==1?'Suspend':'Activate'}</button>` : '<span style="color:var(--muted);font-size:12px">Protected</span>'}
      </td>
    </tr>
  `).join('');
}

async function toggleUser(id, btn) {
  const fd = new FormData(); fd.append('action','admin_toggle_user'); fd.append('id',id);
  await fetch('api.php', { method: 'POST', body: fd });
  loaded.users = false; loadAdminUsers(); loaded.users = true;
}

async function loadAdminResources() {
  const res = await fetch('api.php?action=get_resources&course_id=0&limit=100');
  const resources = await res.json();
  const tbody = document.getElementById('resources-tbody');
  tbody.innerHTML = resources.map(r => `
    <tr>
      <td style="max-width:200px"><strong>${esc(r.title)}</strong></td>
      <td>${r.course_code ? `<span style="font-size:12px;color:var(--muted)">${esc(r.course_code)}</span>` : '–'}</td>
      <td>${esc(r.uploader || '–')}</td>
      <td>${r.views}</td>
      <td>${r.downloads}</td>
      <td><span style="color:${r.is_approved==1?'var(--success)':'var(--danger)'};font-size:12px">${r.is_approved==1?'✓ Active':'✗ Hidden'}</span></td>
      <td style="display:flex;gap:6px">
        <button class="btn-sm btn-warn" onclick="approveResource(${r.id}, this)">${r.is_approved==1?'Hide':'Show'}</button>
        <button class="btn-sm btn-danger" onclick="deleteResource(${r.id}, this)">Delete</button>
      </td>
    </tr>
  `).join('');
}

async function approveResource(id) {
  const fd = new FormData(); fd.append('action','admin_approve_resource'); fd.append('id',id);
  await fetch('api.php', { method: 'POST', body: fd });
  loadAdminResources();
}

async function deleteResource(id) {
  if (!confirm('Delete this resource permanently?')) return;
  const fd = new FormData(); fd.append('action','admin_delete_resource'); fd.append('id',id);
  await fetch('api.php', { method: 'POST', body: fd });
  loadAdminResources();
}

async function loadAdminQuestions() {
  const res = await fetch('api.php?action=get_questions&course_id=0&limit=100');
  const qs = await res.json();
  const tbody = document.getElementById('questions-tbody');
  tbody.innerHTML = qs.map(q => `
    <tr>
      <td style="max-width:350px">${esc(q.question)}</td>
      <td>${q.course_name ? esc(q.course_name) : '–'}</td>
      <td>${esc(q.poster || '–')}</td>
      <td><strong>${q.upvotes}</strong></td>
      <td><button class="btn-sm btn-danger" onclick="deleteQuestion(${q.id})">Delete</button></td>
    </tr>
  `).join('');
}

async function deleteQuestion(id) {
  if (!confirm('Delete this question?')) return;
  const fd = new FormData(); fd.append('action','admin_delete_question'); fd.append('id',id);
  await fetch('api.php', { method: 'POST', body: fd });
  loadAdminQuestions();
}

async function loadAdminCourses() {
  const res = await fetch('api.php?action=get_courses');
  const courses = await res.json();
  const tbody = document.getElementById('courses-tbody');
  tbody.innerHTML = courses.map(c => `
    <tr>
      <td style="color:var(--muted);font-family:monospace">${c.id}</td>
      <td><strong>${esc(c.code)}</strong></td>
      <td>${esc(c.name)}</td>
      <td style="color:var(--muted);font-size:13px">${esc(c.description || '–')}</td>
      <td>${c.resource_count}</td>
    </tr>
  `).join('');
}

async function addCourse() {
  const name = document.getElementById('new-course-name').value.trim();
  const code = document.getElementById('new-course-code').value.trim();
  const desc = document.getElementById('new-course-desc').value.trim();
  if (!name || !code) return alert('Name and code required');
  const fd = new FormData();
  fd.append('action','admin_add_course'); fd.append('name',name); fd.append('code',code); fd.append('description',desc);
  const res = await fetch('api.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.error) return alert(data.error);
  document.getElementById('new-course-name').value = '';
  document.getElementById('new-course-code').value = '';
  document.getElementById('new-course-desc').value = '';
  loadAdminCourses();
}

function esc(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
</body>
</html>

<?php
require_once 'config.php';
requireLogin();
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Exam Survival Hub</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/app.css">
</head>
<body>

<!-- HEADER -->
<header class="header">
  <div class="header-inner">
    <div class="logo">
      <span>📚</span>
      <span class="logo-text">Exam Survival Hub</span>
    </div>
    <div class="header-actions">
      <button class="btn-pass-mode" id="btn-pass-mode" onclick="togglePassMode()">
        ⚡ Pass in 1 Hour
      </button>
      <div class="user-menu">
        <div class="avatar" style="background:<?= h($user['avatar_color']) ?>">
          <?= strtoupper(substr($user['username'], 0, 1)) ?>
        </div>
        <span class="username"><?= h($user['username']) ?></span>
        <?php if ($user['role'] === 'admin'): ?>
        <a href="admin.php" class="admin-link">⚙ Admin</a>
        <?php endif; ?>
        <a href="auth.php?action=logout" class="logout-link">Logout</a>
      </div>
    </div>
  </div>
</header>

<!-- PASS MODE BANNER -->
<div id="pass-mode-banner" class="pass-mode-banner hidden">
  <div class="pass-mode-inner">
    <span>⚡ PASS IN 1 HOUR MODE</span>
    <span class="pass-mode-course" id="pass-course-name">Select a course below</span>
    <button onclick="togglePassMode()">✕ Exit</button>
  </div>
</div>

<!-- MAIN LAYOUT -->
<div class="app-layout">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <!-- Stats -->
    <div class="sidebar-section">
      <div class="stats-grid" id="stats-grid">
        <div class="stat-box"><div class="stat-num" id="stat-resources">–</div><div class="stat-label">Resources</div></div>
        <div class="stat-box"><div class="stat-num" id="stat-questions">–</div><div class="stat-label">Questions</div></div>
        <div class="stat-box"><div class="stat-num" id="stat-notes">–</div><div class="stat-label">Notes</div></div>
        <div class="stat-box"><div class="stat-num" id="stat-users">–</div><div class="stat-label">Students</div></div>
      </div>
    </div>

    <!-- Search -->
    <div class="sidebar-section">
      <div class="search-box">
        <span class="search-icon">🔍</span>
        <input type="text" id="search-input" placeholder="Search resources…" oninput="debounceSearch()">
      </div>
    </div>

    <!-- Course Filter -->
    <div class="sidebar-section">
      <h3 class="sidebar-title">Courses</h3>
      <div id="course-list" class="course-list">
        <div class="course-item active" data-id="0" onclick="selectCourse(0, 'All Courses')">
          <span>📖</span> All Courses
        </div>
      </div>
    </div>

    <!-- Topic Filter -->
    <div class="sidebar-section" id="topic-section" style="display:none">
      <h3 class="sidebar-title">Topics</h3>
      <div id="topic-list" class="course-list"></div>
    </div>

    <!-- Sort -->
    <div class="sidebar-section">
      <h3 class="sidebar-title">Sort By</h3>
      <select id="sort-select" class="sort-select" onchange="loadResources()">
        <option value="newest">⏱ Newest</option>
        <option value="trending">🔥 Trending</option>
        <option value="downloads">⬇ Most Downloaded</option>
        <option value="rating">⭐ Highest Rated</option>
      </select>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="main-content">

    <!-- SECTION TABS -->
    <div class="section-tabs">
      <button class="stab active" data-section="resources" onclick="switchSection('resources')">📁 Resources</button>
      <button class="stab" data-section="hot" onclick="switchSection('hot')">🔥 Hot Right Now</button>
      <button class="stab" data-section="notes" onclick="switchSection('notes')">⚡ Last-Minute Notes</button>
      <button class="stab" data-section="questions" onclick="switchSection('questions')">❓ Predicted Questions</button>
    </div>

    <!-- RESOURCES SECTION -->
    <section id="section-resources" class="content-section">
      <div class="section-header">
        <h2 id="resources-title">All Resources</h2>
        <button class="btn-upload" onclick="openUploadModal()">+ Upload Resource</button>
      </div>
      <div id="resources-grid" class="resources-grid">
        <div class="loading">Loading resources…</div>
      </div>
    </section>

    <!-- HOT RIGHT NOW -->
    <section id="section-hot" class="content-section hidden">
      <div class="section-header">
        <h2>🔥 Hot Right Now</h2>
        <span class="section-desc">Trending based on views & downloads</span>
      </div>
      <div id="hot-grid" class="resources-grid">
        <div class="loading">Loading…</div>
      </div>
    </section>

    <!-- LAST MINUTE NOTES -->
    <section id="section-notes" class="content-section hidden">
      <div class="section-header">
        <h2>⚡ Last-Minute Notes</h2>
        <button class="btn-upload" onclick="openNoteModal()">+ Add Note</button>
      </div>
      <div id="notes-list" class="notes-list">
        <div class="loading">Loading notes…</div>
      </div>
    </section>

    <!-- PREDICTED QUESTIONS -->
    <section id="section-questions" class="content-section hidden">
      <div class="section-header">
        <h2>❓ Most Likely Questions</h2>
        <button class="btn-upload" onclick="openQuestionModal()">+ Post Question</button>
      </div>
      <div id="questions-list" class="questions-list">
        <div class="loading">Loading questions…</div>
      </div>
    </section>

  </main>
</div>

<!-- UPLOAD RESOURCE MODAL -->
<div id="upload-modal" class="modal hidden">
  <div class="modal-backdrop" onclick="closeModal('upload-modal')"></div>
  <div class="modal-box">
    <div class="modal-header">
      <h3>Upload Resource</h3>
      <button onclick="closeModal('upload-modal')">✕</button>
    </div>
    <div class="modal-body">
      <div id="upload-error" class="form-error hidden"></div>
      <div class="form-row">
        <label>Title *</label>
        <input type="text" id="up-title" placeholder="e.g. Calculus Cheat Sheet">
      </div>
      <div class="form-row">
        <label>Description</label>
        <textarea id="up-desc" placeholder="What's in this resource?" rows="3"></textarea>
      </div>
      <div class="form-row two-col">
        <div>
          <label>Course *</label>
          <select id="up-course">
            <option value="">Select course…</option>
          </select>
        </div>
        <div>
          <label>Topic</label>
          <select id="up-topic">
            <option value="">Select topic…</option>
          </select>
        </div>
      </div>
      <div class="form-row two-col">
        <div>
          <label><input type="checkbox" id="up-lastminute"> Last-Minute Resource</label>
        </div>
        <div>
          <label><input type="checkbox" id="up-pass1hr"> Include in Pass in 1 Hour</label>
        </div>
      </div>
      <div class="form-row">
        <label>File (PDF, DOC, TXT, Image – max 10MB)</label>
        <div class="file-drop" id="file-drop" onclick="document.getElementById('up-file').click()">
          <span id="file-drop-text">📎 Click to choose file or drag & drop</span>
          <input type="file" id="up-file" accept=".pdf,.doc,.docx,.txt,.jpg,.png" style="display:none" onchange="updateFileName()">
        </div>
      </div>
      <button class="btn-primary" onclick="uploadResource()">Upload Resource</button>
    </div>
  </div>
</div>

<!-- POST NOTE MODAL -->
<div id="note-modal" class="modal hidden">
  <div class="modal-backdrop" onclick="closeModal('note-modal')"></div>
  <div class="modal-box">
    <div class="modal-header">
      <h3>Add Last-Minute Note</h3>
      <button onclick="closeModal('note-modal')">✕</button>
    </div>
    <div class="modal-body">
      <div id="note-error" class="form-error hidden"></div>
      <div class="form-row">
        <label>Title *</label>
        <input type="text" id="note-title" placeholder="e.g. Key Formulas for Calculus">
      </div>
      <div class="form-row two-col">
        <div>
          <label>Course</label>
          <select id="note-course"><option value="">All courses</option></select>
        </div>
        <div>
          <label>Topic</label>
          <select id="note-topic"><option value="">All topics</option></select>
        </div>
      </div>
      <div class="form-row">
        <label>Content *</label>
        <textarea id="note-content" rows="8" placeholder="Write your short summary here. Keep it clear and concise!"></textarea>
      </div>
      <div class="form-row">
        <label><input type="checkbox" id="note-pass1hr"> Include in Pass in 1 Hour</label>
      </div>
      <button class="btn-primary" onclick="postNote()">Post Note</button>
    </div>
  </div>
</div>

<!-- POST QUESTION MODAL -->
<div id="question-modal" class="modal hidden">
  <div class="modal-backdrop" onclick="closeModal('question-modal')"></div>
  <div class="modal-box">
    <div class="modal-header">
      <h3>Post a Predicted Question</h3>
      <button onclick="closeModal('question-modal')">✕</button>
    </div>
    <div class="modal-body">
      <div id="q-error" class="form-error hidden"></div>
      <div class="form-row two-col">
        <div>
          <label>Course</label>
          <select id="q-course"><option value="">All courses</option></select>
        </div>
        <div>
          <label>Topic</label>
          <select id="q-topic"><option value="">All topics</option></select>
        </div>
      </div>
      <div class="form-row">
        <label>Question *</label>
        <textarea id="q-text" rows="4" placeholder="e.g. What is the difference between mitosis and meiosis?"></textarea>
      </div>
      <button class="btn-primary" onclick="postQuestion()">Post Question</button>
    </div>
  </div>
</div>

<!-- RESOURCE DETAIL MODAL -->
<div id="detail-modal" class="modal hidden">
  <div class="modal-backdrop" onclick="closeModal('detail-modal')"></div>
  <div class="modal-box modal-wide">
    <div class="modal-header">
      <h3 id="detail-title">Resource</h3>
      <button onclick="closeModal('detail-modal')">✕</button>
    </div>
    <div class="modal-body" id="detail-body"></div>
  </div>
</div>

<!-- NOTE DETAIL MODAL -->
<div id="note-detail-modal" class="modal hidden">
  <div class="modal-backdrop" onclick="closeModal('note-detail-modal')"></div>
  <div class="modal-box modal-wide">
    <div class="modal-header">
      <h3 id="note-detail-title"></h3>
      <button onclick="closeModal('note-detail-modal')">✕</button>
    </div>
    <div class="modal-body" id="note-detail-body"></div>
  </div>
</div>

<script src="js/app.js"></script>
</body>
</html>

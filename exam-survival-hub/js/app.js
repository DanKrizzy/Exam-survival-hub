// app.js - Exam Survival Hub main JS

let state = {
  courseId: 0,
  courseName: 'All Courses',
  topicId: 0,
  section: 'resources',
  search: '',
  sort: 'newest',
  passMode: false,
  courses: [],
};

let searchTimer = null;

// ─── INIT ─────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  loadStats();
  loadCourses();
  loadResources();
});

// ─── STATS ────────────────────────────────────────────────
async function loadStats() {
  try {
    const data = await api('get_stats');
    document.getElementById('stat-resources').textContent = data.resources;
    document.getElementById('stat-questions').textContent = data.questions;
    document.getElementById('stat-notes').textContent = data.notes;
    document.getElementById('stat-users').textContent = data.users;
  } catch(e) {}
}

// ─── COURSES ──────────────────────────────────────────────
async function loadCourses() {
  const courses = await api('get_courses');
  state.courses = courses;

  // Populate selects
  const selects = ['up-course', 'note-course', 'q-course'];
  selects.forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    const placeholder = el.options[0].outerHTML;
    el.innerHTML = placeholder;
    courses.forEach(c => {
      const opt = new Option(`${c.code} – ${c.name}`, c.id);
      el.add(opt);
    });
  });

  // Sidebar course list
  const list = document.getElementById('course-list');
  list.innerHTML = `<div class="course-item active" data-id="0" onclick="selectCourse(0,'All Courses')">📖 All Courses</div>`;
  const icons = ['📐','⚗️','🔬','💻','🧬','📜','💰','📝','🎨','🏛️'];
  courses.forEach((c, i) => {
    const div = document.createElement('div');
    div.className = 'course-item';
    div.dataset.id = c.id;
    div.onclick = () => selectCourse(c.id, c.name);
    div.innerHTML = `${icons[i % icons.length]} ${c.name} <span style="margin-left:auto;font-size:11px;color:var(--muted)">${c.resource_count}</span>`;
    list.appendChild(div);
  });
}

async function selectCourse(id, name) {
  state.courseId = id;
  state.courseName = name;
  state.topicId = 0;

  document.querySelectorAll('.course-item').forEach(el => {
    el.classList.toggle('active', parseInt(el.dataset.id) === id);
  });

  if (id > 0) {
    await loadTopics(id);
  } else {
    document.getElementById('topic-section').style.display = 'none';
  }

  reloadCurrentSection();
}

async function loadTopics(courseId) {
  const topics = await api('get_topics', { course_id: courseId });
  const section = document.getElementById('topic-section');
  const list = document.getElementById('topic-list');

  if (!topics.length) { section.style.display = 'none'; return; }

  section.style.display = 'block';
  list.innerHTML = `<div class="course-item active" data-topic-id="0" onclick="selectTopic(0)">All Topics</div>`;

  // Populate topic selects
  ['up-topic', 'note-topic', 'q-topic'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.innerHTML = '<option value="">Select topic…</option>';
    topics.forEach(t => el.add(new Option(t.name, t.id)));
  });

  topics.forEach(t => {
    const div = document.createElement('div');
    div.className = 'course-item';
    div.dataset.topicId = t.id;
    div.onclick = () => selectTopic(t.id);
    div.textContent = t.name;
    list.appendChild(div);
  });
}

function selectTopic(id) {
  state.topicId = id;
  document.querySelectorAll('[data-topic-id]').forEach(el => {
    el.classList.toggle('active', parseInt(el.dataset.topicId) === id);
  });
  reloadCurrentSection();
}

// Sync course select in upload modal with sidebar selection
document.addEventListener('change', e => {
  if (e.target.id === 'up-course') {
    const courseId = parseInt(e.target.value);
    if (courseId) loadTopicsForSelect(courseId, 'up-topic');
  }
  if (e.target.id === 'note-course') {
    const courseId = parseInt(e.target.value);
    if (courseId) loadTopicsForSelect(courseId, 'note-topic');
  }
  if (e.target.id === 'q-course') {
    const courseId = parseInt(e.target.value);
    if (courseId) loadTopicsForSelect(courseId, 'q-topic');
  }
});

async function loadTopicsForSelect(courseId, selectId) {
  const topics = await api('get_topics', { course_id: courseId });
  const el = document.getElementById(selectId);
  el.innerHTML = '<option value="">Select topic…</option>';
  topics.forEach(t => el.add(new Option(t.name, t.id)));
}

// ─── SECTIONS ──────────────────────────────────────────────
function switchSection(name) {
  state.section = name;
  document.querySelectorAll('.stab').forEach(b => b.classList.toggle('active', b.dataset.section === name));
  document.querySelectorAll('.content-section').forEach(s => s.classList.add('hidden'));
  document.getElementById('section-' + name).classList.remove('hidden');
  reloadCurrentSection();
}

function reloadCurrentSection() {
  switch (state.section) {
    case 'resources': loadResources(); break;
    case 'hot': loadHot(); break;
    case 'notes': loadNotes(); break;
    case 'questions': loadQuestions(); break;
  }
}

// ─── RESOURCES ─────────────────────────────────────────────
async function loadResources() {
  state.sort = document.getElementById('sort-select').value;
  const grid = document.getElementById('resources-grid');
  grid.innerHTML = '<div class="loading">Loading resources…</div>';

  const params = {
    course_id: state.courseId,
    topic_id: state.topicId,
    search: state.search,
    sort: state.sort,
  };

  if (state.passMode) params.pass_mode = 1;

  const resources = await api('get_resources', params);
  document.getElementById('resources-title').textContent =
    (state.passMode ? '⚡ ' : '') + (state.courseId ? state.courseName : 'All Courses') + ' Resources';

  renderResources(resources, grid);
}

async function loadHot() {
  const grid = document.getElementById('hot-grid');
  grid.innerHTML = '<div class="loading">Loading…</div>';
  const resources = await api('get_resources', {
    course_id: state.courseId,
    topic_id: state.topicId,
    sort: 'trending',
    limit: 20,
  });
  renderResources(resources, grid);
}

function renderResources(resources, container) {
  if (!resources.length) {
    container.innerHTML = `<div class="empty-state"><div class="icon">📭</div><p>No resources found.<br>Be the first to upload!</p></div>`;
    return;
  }
  container.innerHTML = resources.map(r => resourceCard(r)).join('');
}

function resourceCard(r) {
  const typeClass = `type-${r.file_type || 'other'}`;
  const typeLabel = (r.file_type || 'resource').toUpperCase();
  const pct = parseInt(r.helpful_pct);
  const ratingClass = r.rating_count == 0 ? 'rating-none' : pct >= 70 ? 'rating-high' : pct >= 40 ? 'rating-mid' : 'rating-low';
  const ratingText = r.rating_count == 0 ? 'Not rated' : `${pct}% helpful`;

  const badges = [];
  if (r.is_pass_in_1hr == 1) badges.push('<span class="badge badge-pass">🏆 Pass in 1hr</span>');
  else if (r.is_last_minute == 1) badges.push('<span class="badge badge-lm">⚡ Last Minute</span>');

  return `
  <div class="resource-card" onclick="openResource(${r.id})">
    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px">
      <span class="card-type ${typeClass}">${typeLabel}</span>
      ${badges.join('')}
    </div>
    <div class="card-title">${esc(r.title)}</div>
    ${r.description ? `<div class="card-desc">${esc(r.description)}</div>` : ''}
    <div class="card-tags">
      ${r.course_name ? `<span class="tag course-tag">${esc(r.course_code)}</span>` : ''}
      ${r.topic_name ? `<span class="tag">${esc(r.topic_name)}</span>` : ''}
    </div>
    <div class="card-footer">
      <div class="card-meta">
        <span>👁 ${r.views}</span>
        <span>⬇ ${r.downloads}</span>
        ${r.file_size > 0 ? `<span>${formatSize(r.file_size)}</span>` : ''}
      </div>
      <span class="rating-badge ${ratingClass}">${ratingText}</span>
    </div>
  </div>`;
}

async function openResource(id) {
  await api('view_resource', { id }, 'GET');
  const resources = await api('get_resources', { course_id: 0, limit: 50 });
  const r = resources.find(x => x.id == id);
  if (!r) return;

  document.getElementById('detail-title').textContent = r.title;
  const pct = parseInt(r.helpful_pct);
  const ratingClass = r.rating_count == 0 ? 'rating-none' : pct >= 70 ? 'rating-high' : pct >= 40 ? 'rating-mid' : 'rating-low';

  document.getElementById('detail-body').innerHTML = `
    <div class="detail-meta">
      ${r.course_name ? `<div class="detail-meta-item"><span class="label">Course</span><span class="value">${esc(r.course_name)}</span></div>` : ''}
      ${r.topic_name ? `<div class="detail-meta-item"><span class="label">Topic</span><span class="value">${esc(r.topic_name)}</span></div>` : ''}
      <div class="detail-meta-item"><span class="label">Uploaded by</span><span class="value">${esc(r.uploader || 'Unknown')}</span></div>
      <div class="detail-meta-item"><span class="label">Views</span><span class="value">👁 ${r.views}</span></div>
      <div class="detail-meta-item"><span class="label">Downloads</span><span class="value">⬇ ${r.downloads}</span></div>
      ${r.rating_count > 0 ? `<div class="detail-meta-item"><span class="label">Helpfulness</span><span class="value rating-badge ${ratingClass}">${pct}% (${r.rating_count} votes)</span></div>` : ''}
    </div>
    ${r.description ? `<div class="detail-desc">${esc(r.description)}</div>` : ''}
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
      ${r.file_path ? `<a class="btn-download" href="api.php?action=download_resource&id=${r.id}">⬇ Download File</a>` : '<span style="color:var(--muted);font-size:14px">No file attached</span>'}
    </div>
    <div class="rating-section">
      <h4>Did this resource help you? Rate it:</h4>
      <div class="rating-btns">
        <button class="rate-btn yes" onclick="rateResource(${r.id}, 1, this)">👍 Yes, it helped!</button>
        <button class="rate-btn no" onclick="rateResource(${r.id}, 0, this)">👎 Not really</button>
      </div>
    </div>
  `;

  openModal('detail-modal');
}

async function rateResource(id, helped, btn) {
  const fd = new FormData();
  fd.append('action', 'rate_resource');
  fd.append('resource_id', id);
  fd.append('helped', helped);
  await fetch('api.php', { method: 'POST', body: fd });
  btn.parentElement.querySelectorAll('.rate-btn').forEach(b => b.classList.remove('selected'));
  btn.classList.add('selected');
  btn.textContent = helped ? '✅ Rated helpful!' : '✅ Feedback saved';
}

// ─── NOTES ─────────────────────────────────────────────────
async function loadNotes() {
  const list = document.getElementById('notes-list');
  list.innerHTML = '<div class="loading">Loading…</div>';
  const notes = await api('get_notes', {
    course_id: state.courseId,
    pass_mode: state.passMode ? 1 : 0,
  });

  if (!notes.length) {
    list.innerHTML = `<div class="empty-state"><div class="icon">⚡</div><p>No last-minute notes yet.<br>Share your knowledge!</p></div>`;
    return;
  }

  list.innerHTML = notes.map(n => `
    <div class="note-card" onclick="openNote(${n.id}, ${JSON.stringify(n).replace(/"/g,'&quot;')})">
      <div class="note-card-header">
        <div class="note-card-title">${esc(n.title)}</div>
        <div style="display:flex;gap:6px">
          ${n.course_name ? `<span class="tag course-tag">${esc(n.course_name)}</span>` : ''}
          ${n.is_pass_in_1hr == 1 ? '<span class="badge badge-pass">🏆</span>' : ''}
        </div>
      </div>
      <div class="note-preview">${esc(n.content)}</div>
      <div class="note-footer">
        <span>👁 ${n.views} views</span>
        ${n.topic_name ? `<span>📌 ${esc(n.topic_name)}</span>` : ''}
        <span>by ${esc(n.author || 'Anonymous')}</span>
      </div>
    </div>
  `).join('');
}

function openNote(id, note) {
  document.getElementById('note-detail-title').textContent = note.title;
  document.getElementById('note-detail-body').innerHTML = `
    <div class="detail-meta">
      ${note.course_name ? `<div class="detail-meta-item"><span class="label">Course</span><span class="value">${esc(note.course_name)}</span></div>` : ''}
      ${note.topic_name ? `<div class="detail-meta-item"><span class="label">Topic</span><span class="value">${esc(note.topic_name)}</span></div>` : ''}
      <div class="detail-meta-item"><span class="label">Author</span><span class="value">${esc(note.author || 'Anonymous')}</span></div>
      <div class="detail-meta-item"><span class="label">Views</span><span class="value">👁 ${note.views}</span></div>
    </div>
    <div class="note-full-content">${esc(note.content)}</div>
  `;
  openModal('note-detail-modal');
  api('view_resource', {}, 'GET'); // increment would need a separate endpoint; skip for notes
}

// ─── QUESTIONS ──────────────────────────────────────────────
async function loadQuestions() {
  const list = document.getElementById('questions-list');
  list.innerHTML = '<div class="loading">Loading…</div>';
  const qs = await api('get_questions', { course_id: state.courseId });

  if (!qs.length) {
    list.innerHTML = `<div class="empty-state"><div class="icon">❓</div><p>No questions yet.<br>Post predicted exam questions!</p></div>`;
    return;
  }

  list.innerHTML = qs.map(q => `
    <div class="question-card" data-qid="${q.id}">
      <div class="vote-col">
        <button class="vote-btn" onclick="upvote(${q.id}, this)">▲</button>
        <span class="vote-count">${q.upvotes}</span>
      </div>
      <div class="question-body" style="flex:1">
        <div class="question-text">${esc(q.question)}</div>
        <div class="question-meta">
          ${q.course_name ? `<span>📘 ${esc(q.course_name)}</span>` : ''}
          ${q.topic_name ? `<span>📌 ${esc(q.topic_name)}</span>` : ''}
          <span>by ${esc(q.poster || 'Anonymous')}</span>
        </div>
      </div>
    </div>
  `).join('');
}

async function upvote(id, btn) {
  const fd = new FormData();
  fd.append('action', 'upvote_question');
  fd.append('id', id);
  const res = await fetch('api.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.success) {
    const card = btn.closest('.question-card');
    const countEl = card.querySelector('.vote-count');
    const cur = parseInt(countEl.textContent);
    countEl.textContent = data.removed ? cur - 1 : cur + 1;
    btn.classList.toggle('voted', !data.removed);
  }
}

// ─── PASS MODE ──────────────────────────────────────────────
function togglePassMode() {
  state.passMode = !state.passMode;
  const btn = document.getElementById('btn-pass-mode');
  const banner = document.getElementById('pass-mode-banner');
  btn.classList.toggle('active', state.passMode);
  banner.classList.toggle('hidden', !state.passMode);
  if (state.passMode) {
    document.getElementById('pass-course-name').textContent =
      state.courseId > 0 ? `Course: ${state.courseName}` : 'Select a course from the sidebar';
  }
  reloadCurrentSection();
}

// ─── UPLOAD ─────────────────────────────────────────────────
function openUploadModal() {
  // Pre-fill course from current selection
  if (state.courseId > 0) {
    const sel = document.getElementById('up-course');
    sel.value = state.courseId;
    loadTopicsForSelect(state.courseId, 'up-topic');
  }
  openModal('upload-modal');
}

async function uploadResource() {
  const title = document.getElementById('up-title').value.trim();
  const desc = document.getElementById('up-desc').value.trim();
  const courseId = document.getElementById('up-course').value;
  const topicId = document.getElementById('up-topic').value;
  const isLM = document.getElementById('up-lastminute').checked ? 1 : 0;
  const isPass = document.getElementById('up-pass1hr').checked ? 1 : 0;
  const file = document.getElementById('up-file').files[0];

  if (!title) return showFormError('upload-error', 'Please enter a title');
  if (!courseId) return showFormError('upload-error', 'Please select a course');

  const fd = new FormData();
  fd.append('action', 'upload_resource');
  fd.append('title', title);
  fd.append('description', desc);
  fd.append('course_id', courseId);
  fd.append('topic_id', topicId || '');
  fd.append('is_last_minute', isLM);
  fd.append('is_pass_in_1hr', isPass);
  if (file) fd.append('file', file);

  const res = await fetch('api.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.error) return showFormError('upload-error', data.error);

  closeModal('upload-modal');
  loadStats();
  loadResources();
}

function updateFileName() {
  const file = document.getElementById('up-file').files[0];
  if (file) document.getElementById('file-drop-text').textContent = '✅ ' + file.name;
}

// ─── POST NOTE ──────────────────────────────────────────────
function openNoteModal() {
  if (state.courseId > 0) {
    document.getElementById('note-course').value = state.courseId;
    loadTopicsForSelect(state.courseId, 'note-topic');
  }
  openModal('note-modal');
}

async function postNote() {
  const title = document.getElementById('note-title').value.trim();
  const content = document.getElementById('note-content').value.trim();
  const courseId = document.getElementById('note-course').value;
  const topicId = document.getElementById('note-topic').value;
  const isPass = document.getElementById('note-pass1hr').checked ? 1 : 0;

  if (!title) return showFormError('note-error', 'Please enter a title');
  if (!content) return showFormError('note-error', 'Please enter content');

  const fd = new FormData();
  fd.append('action', 'post_note');
  fd.append('title', title);
  fd.append('content', content);
  fd.append('course_id', courseId || '');
  fd.append('topic_id', topicId || '');
  fd.append('is_pass_in_1hr', isPass);

  const res = await fetch('api.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.error) return showFormError('note-error', data.error);

  closeModal('note-modal');
  loadNotes();
  loadStats();
}

// ─── POST QUESTION ──────────────────────────────────────────
function openQuestionModal() {
  if (state.courseId > 0) {
    document.getElementById('q-course').value = state.courseId;
    loadTopicsForSelect(state.courseId, 'q-topic');
  }
  openModal('question-modal');
}

async function postQuestion() {
  const question = document.getElementById('q-text').value.trim();
  const courseId = document.getElementById('q-course').value;
  const topicId = document.getElementById('q-topic').value;

  if (!question || question.length < 10) return showFormError('q-error', 'Question is too short (min 10 chars)');

  const fd = new FormData();
  fd.append('action', 'post_question');
  fd.append('question', question);
  fd.append('course_id', courseId || '');
  fd.append('topic_id', topicId || '');

  const res = await fetch('api.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.error) return showFormError('q-error', data.error);

  closeModal('question-modal');
  loadQuestions();
  loadStats();
}

// ─── SEARCH ─────────────────────────────────────────────────
function debounceSearch() {
  state.search = document.getElementById('search-input').value.trim();
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    if (state.section === 'resources') loadResources();
  }, 350);
}

// ─── MODALS ─────────────────────────────────────────────────
function openModal(id) {
  document.getElementById(id).classList.remove('hidden');
  document.body.style.overflow = 'hidden';
}

function closeModal(id) {
  document.getElementById(id).classList.add('hidden');
  document.body.style.overflow = '';
}

// Close modals with Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal:not(.hidden)').forEach(m => {
      m.classList.add('hidden');
    });
    document.body.style.overflow = '';
  }
});

// ─── UTILS ──────────────────────────────────────────────────
async function api(action, params = {}, method = 'GET') {
  let url = `api.php?action=${action}`;
  if (method === 'GET') {
    Object.entries(params).forEach(([k, v]) => { if (v !== undefined && v !== '') url += `&${k}=${encodeURIComponent(v)}`; });
    const res = await fetch(url);
    return res.json();
  } else {
    const fd = new FormData();
    Object.entries(params).forEach(([k, v]) => fd.append(k, v));
    const res = await fetch('api.php', { method: 'POST', body: fd });
    return res.json();
  }
}

function esc(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function formatSize(bytes) {
  if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
  if (bytes >= 1024) return (bytes / 1024).toFixed(0) + ' KB';
  return bytes + ' B';
}

function showFormError(id, msg) {
  const el = document.getElementById(id);
  el.textContent = msg;
  el.classList.remove('hidden');
  setTimeout(() => el.classList.add('hidden'), 5000);
}

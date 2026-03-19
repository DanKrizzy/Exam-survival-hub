<?php
// api.php - Main API endpoint
require_once 'config.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db = getDB();

// ─── COURSES ───────────────────────────────────────────────────
if ($action === 'get_courses') {
    $stmt = $db->query("SELECT c.*, COUNT(DISTINCT r.id) as resource_count FROM courses c LEFT JOIN resources r ON c.id = r.course_id AND r.is_approved=1 GROUP BY c.id ORDER BY c.name");
    jsonResponse($stmt->fetchAll());
}

if ($action === 'get_topics') {
    $course_id = (int)($_GET['course_id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM topics WHERE course_id = ? ORDER BY name");
    $stmt->execute([$course_id]);
    jsonResponse($stmt->fetchAll());
}

// ─── RESOURCES ─────────────────────────────────────────────────
if ($action === 'get_resources') {
    $course_id = (int)($_GET['course_id'] ?? 0);
    $topic_id = (int)($_GET['topic_id'] ?? 0);
    $search = trim($_GET['search'] ?? '');
    $sort = $_GET['sort'] ?? 'newest';
    $last_minute = (int)($_GET['last_minute'] ?? 0);
    $pass_mode = (int)($_GET['pass_mode'] ?? 0);
    $limit = min((int)($_GET['limit'] ?? 20), 50);

    $where = ["r.is_approved = 1"];
    $params = [];

    if ($course_id) { $where[] = "r.course_id = ?"; $params[] = $course_id; }
    if ($topic_id)  { $where[] = "r.topic_id = ?";  $params[] = $topic_id; }
    if ($last_minute) { $where[] = "r.is_last_minute = 1"; }
    if ($pass_mode)   { $where[] = "r.is_pass_in_1hr = 1"; }
    if ($search) {
        $where[] = "(r.title LIKE ? OR r.description LIKE ?)";
        $params[] = "%$search%"; $params[] = "%$search%";
    }

    $orderBy = match($sort) {
        'downloads' => 'r.downloads DESC',
        'views'     => 'r.views DESC',
        'rating'    => 'helpful_pct DESC',
        'trending'  => '(r.views + r.downloads*2) / GREATEST(TIMESTAMPDIFF(HOUR, r.created_at, NOW())+2, 1) DESC',
        default     => 'r.created_at DESC',
    };

    $whereStr = implode(' AND ', $where);
    $sql = "SELECT r.*, c.name as course_name, c.code as course_code, t.name as topic_name,
                   u.username as uploader,
                   COUNT(DISTINCT rr.id) as rating_count,
                   ROUND(AVG(CASE WHEN rr.helped_pass=1 THEN 100 ELSE 0 END), 0) as helpful_pct
            FROM resources r
            LEFT JOIN courses c ON r.course_id = c.id
            LEFT JOIN topics t ON r.topic_id = t.id
            LEFT JOIN users u ON r.uploaded_by = u.id
            LEFT JOIN resource_ratings rr ON r.id = rr.resource_id
            WHERE $whereStr
            GROUP BY r.id
            ORDER BY $orderBy
            LIMIT $limit";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    jsonResponse($stmt->fetchAll());
}

if ($action === 'upload_resource') {
    requireLogin();
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $course_id = (int)($_POST['course_id'] ?? 0);
    $topic_id = (int)($_POST['topic_id'] ?? 0) ?: null;
    $is_last_minute = (int)($_POST['is_last_minute'] ?? 0);
    $is_pass = (int)($_POST['is_pass_in_1hr'] ?? 0);

    if (strlen($title) < 3) jsonResponse(['error' => 'Title too short'], 400);
    if (!$course_id) jsonResponse(['error' => 'Select a course'], 400);

    $filePath = null;
    $fileType = 'notes';
    $fileSize = 0;

    if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXTENSIONS)) jsonResponse(['error' => 'File type not allowed'], 400);
        if ($_FILES['file']['size'] > MAX_FILE_SIZE) jsonResponse(['error' => 'File too large (max 10MB)'], 400);

        $fname = uniqid('res_') . '.' . $ext;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], UPLOAD_DIR . $fname)) {
            jsonResponse(['error' => 'File upload failed'], 500);
        }
        $filePath = $fname;
        $fileType = $ext === 'pdf' ? 'pdf' : 'other';
        $fileSize = $_FILES['file']['size'];
    }

    $stmt = $db->prepare("INSERT INTO resources (title, description, file_path, file_type, file_size, course_id, topic_id, uploaded_by, is_last_minute, is_pass_in_1hr) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$title, $description, $filePath, $fileType, $fileSize, $course_id, $topic_id, $_SESSION['user_id'], $is_last_minute, $is_pass]);
    jsonResponse(['success' => true, 'id' => $db->lastInsertId()]);
}

if ($action === 'view_resource') {
    $id = (int)($_GET['id'] ?? 0);
    $db->prepare("UPDATE resources SET views = views + 1 WHERE id = ?")->execute([$id]);
    jsonResponse(['success' => true]);
}

if ($action === 'download_resource') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM resources WHERE id = ? AND is_approved = 1");
    $stmt->execute([$id]);
    $res = $stmt->fetch();
    if (!$res || !$res['file_path']) jsonResponse(['error' => 'Not found'], 404);

    $db->prepare("UPDATE resources SET downloads = downloads + 1 WHERE id = ?")->execute([$id]);
    $filePath = UPLOAD_DIR . $res['file_path'];
    if (!file_exists($filePath)) jsonResponse(['error' => 'File not found'], 404);

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($res['file_path']) . '"');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
}

// ─── RATINGS ───────────────────────────────────────────────────
if ($action === 'rate_resource') {
    requireLogin();
    $resource_id = (int)($_POST['resource_id'] ?? 0);
    $helped = (int)($_POST['helped'] ?? 0);

    $stmt = $db->prepare("INSERT INTO resource_ratings (resource_id, user_id, helped_pass) VALUES (?,?,?) ON DUPLICATE KEY UPDATE helped_pass=VALUES(helped_pass)");
    $stmt->execute([$resource_id, $_SESSION['user_id'], $helped]);
    jsonResponse(['success' => true]);
}

// ─── QUESTIONS ─────────────────────────────────────────────────
if ($action === 'get_questions') {
    $course_id = (int)($_GET['course_id'] ?? 0);
    $pass_mode = (int)($_GET['pass_mode'] ?? 0);
    $limit = min((int)($_GET['limit'] ?? 20), 50);

    $where = ["pq.is_approved = 1"];
    $params = [];
    if ($course_id) { $where[] = "pq.course_id = ?"; $params[] = $course_id; }

    $whereStr = implode(' AND ', $where);
    $sql = "SELECT pq.*, c.name as course_name, t.name as topic_name, u.username as poster
            FROM predicted_questions pq
            LEFT JOIN courses c ON pq.course_id = c.id
            LEFT JOIN topics t ON pq.topic_id = t.id
            LEFT JOIN users u ON pq.posted_by = u.id
            WHERE $whereStr
            ORDER BY pq.upvotes DESC, pq.created_at DESC
            LIMIT $limit";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    jsonResponse($stmt->fetchAll());
}

if ($action === 'post_question') {
    requireLogin();
    $question = trim($_POST['question'] ?? '');
    $course_id = (int)($_POST['course_id'] ?? 0) ?: null;
    $topic_id = (int)($_POST['topic_id'] ?? 0) ?: null;

    if (strlen($question) < 10) jsonResponse(['error' => 'Question too short'], 400);

    $stmt = $db->prepare("INSERT INTO predicted_questions (question, course_id, topic_id, posted_by) VALUES (?,?,?,?)");
    $stmt->execute([$question, $course_id, $topic_id, $_SESSION['user_id']]);
    jsonResponse(['success' => true, 'id' => $db->lastInsertId()]);
}

if ($action === 'upvote_question') {
    requireLogin();
    $id = (int)($_POST['id'] ?? 0);
    try {
        $db->prepare("INSERT INTO question_votes (question_id, user_id) VALUES (?,?)")->execute([$id, $_SESSION['user_id']]);
        $db->prepare("UPDATE predicted_questions SET upvotes = upvotes + 1 WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true]);
    } catch (PDOException $e) {
        // already voted - toggle off
        $db->prepare("DELETE FROM question_votes WHERE question_id=? AND user_id=?")->execute([$id, $_SESSION['user_id']]);
        $db->prepare("UPDATE predicted_questions SET upvotes = GREATEST(upvotes-1,0) WHERE id=?")->execute([$id]);
        jsonResponse(['success' => true, 'removed' => true]);
    }
}

// ─── NOTES ─────────────────────────────────────────────────────
if ($action === 'get_notes') {
    $course_id = (int)($_GET['course_id'] ?? 0);
    $pass_mode = (int)($_GET['pass_mode'] ?? 0);

    $where = [];
    $params = [];
    if ($course_id) { $where[] = "n.course_id = ?"; $params[] = $course_id; }
    if ($pass_mode) { $where[] = "n.is_pass_in_1hr = 1"; }

    $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $sql = "SELECT n.*, c.name as course_name, t.name as topic_name, u.username as author
            FROM last_minute_notes n
            LEFT JOIN courses c ON n.course_id = c.id
            LEFT JOIN topics t ON n.topic_id = t.id
            LEFT JOIN users u ON n.created_by = u.id
            $whereStr ORDER BY n.views DESC, n.created_at DESC LIMIT 30";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    jsonResponse($stmt->fetchAll());
}

if ($action === 'post_note') {
    requireLogin();
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $course_id = (int)($_POST['course_id'] ?? 0) ?: null;
    $topic_id = (int)($_POST['topic_id'] ?? 0) ?: null;
    $is_pass = (int)($_POST['is_pass_in_1hr'] ?? 0);

    if (strlen($title) < 3) jsonResponse(['error' => 'Title too short'], 400);
    if (strlen($content) < 10) jsonResponse(['error' => 'Content too short'], 400);

    $stmt = $db->prepare("INSERT INTO last_minute_notes (title, content, course_id, topic_id, created_by, is_pass_in_1hr) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$title, $content, $course_id, $topic_id, $_SESSION['user_id'], $is_pass]);
    jsonResponse(['success' => true]);
}

// ─── STATS ─────────────────────────────────────────────────────
if ($action === 'get_stats') {
    $stats = [];
    $stats['resources'] = $db->query("SELECT COUNT(*) FROM resources WHERE is_approved=1")->fetchColumn();
    $stats['questions'] = $db->query("SELECT COUNT(*) FROM predicted_questions WHERE is_approved=1")->fetchColumn();
    $stats['notes'] = $db->query("SELECT COUNT(*) FROM last_minute_notes")->fetchColumn();
    $stats['users'] = $db->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();
    jsonResponse($stats);
}

// ─── ADMIN ─────────────────────────────────────────────────────
if ($action === 'admin_get_users') {
    requireAdmin();
    $stmt = $db->query("SELECT id, username, email, role, is_active, created_at, last_login FROM users ORDER BY created_at DESC");
    jsonResponse($stmt->fetchAll());
}

if ($action === 'admin_toggle_user') {
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    $db->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role != 'admin'")->execute([$id]);
    jsonResponse(['success' => true]);
}

if ($action === 'admin_delete_resource') {
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $db->prepare("SELECT file_path FROM resources WHERE id = ?");
    $stmt->execute([$id]);
    $res = $stmt->fetch();
    if ($res && $res['file_path'] && file_exists(UPLOAD_DIR . $res['file_path'])) {
        unlink(UPLOAD_DIR . $res['file_path']);
    }
    $db->prepare("DELETE FROM resources WHERE id = ?")->execute([$id]);
    jsonResponse(['success' => true]);
}

if ($action === 'admin_approve_resource') {
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    $db->prepare("UPDATE resources SET is_approved = 1 - is_approved WHERE id = ?")->execute([$id]);
    jsonResponse(['success' => true]);
}

if ($action === 'admin_delete_question') {
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    $db->prepare("DELETE FROM predicted_questions WHERE id = ?")->execute([$id]);
    jsonResponse(['success' => true]);
}

if ($action === 'admin_add_course') {
    requireAdmin();
    $name = trim($_POST['name'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if (!$name || !$code) jsonResponse(['error' => 'Name and code required'], 400);
    $stmt = $db->prepare("INSERT INTO courses (name, code, description, created_by) VALUES (?,?,?,?)");
    $stmt->execute([$name, $code, $desc, $_SESSION['user_id']]);
    jsonResponse(['success' => true, 'id' => $db->lastInsertId()]);
}

jsonResponse(['error' => 'Unknown action'], 400);
?>

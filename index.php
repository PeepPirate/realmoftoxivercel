<?php
session_start();

require_once 'auth.php';
require_once '../includes/functions.php';

// 🔐 Ensure admin session exists
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// 🔐 Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 🔐 Validate CSRF
function verify_csrf() {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token");
    }
}

// 🔥 Handle DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    verify_csrf();

    $id = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);

    if ($id) {
        $del = $pdo->prepare("DELETE FROM posts WHERE id = ?");
        $del->execute([$id]);
    }

    redirect('index.php?deleted=1');
}

// 🔥 Handle TOGGLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    verify_csrf();

    $id = filter_input(INPUT_POST, 'toggle_id', FILTER_VALIDATE_INT);

    if ($id) {
        $tog = $pdo->prepare("UPDATE posts SET published = 1 - published WHERE id = ?");
        $tog->execute([$id]);
    }

    redirect('index.php');
}

// 🔥 Fetch posts
$stmt = $pdo->prepare("
    SELECT p.*, 
    (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count 
    FROM posts p 
    ORDER BY p.created_at DESC
");
$stmt->execute();
$posts = $stmt->fetchAll();

html_head('Admin Dashboard', true);
?>
<?php html_nav(true); ?>

<div class="admin-wrap">
  <div class="admin-header">
    <div>
      <h1>Dashboard <span class="admin-badge">Admin</span></h1>
      <p style="color:var(--text-muted);font-size:0.9rem;margin-top:0.4rem;">
        <?= count($posts) ?> total post<?= count($posts) !== 1 ? 's' : '' ?>
      </p>
    </div>

    <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
      <a href="post-edit.php" class="btn btn-primary">+ New Post</a>
      <a href="logout.php" class="btn btn-ghost">Log out</a>
    </div>
  </div>

  <?php if (isset($_GET['deleted'])): ?>
    <div class="flash flash-success">Post deleted successfully.</div>
  <?php endif; ?>

  <?php if (isset($_GET['saved'])): ?>
    <div class="flash flash-success">Post saved successfully.</div>
  <?php endif; ?>

  <?php if (empty($posts)): ?>
    <div class="empty-state">
      <div class="es-icon">✦</div>
      <h3>No posts yet.</h3>
      <p>Create your first post to get started.</p>
      <a href="post-edit.php" class="btn btn-primary" style="margin-top:1.5rem;">+ New Post</a>
    </div>

  <?php else: ?>
    <div class="admin-table-wrap">
      <table>
        <thead>
          <tr>
            <th>Title</th>
            <th>Category</th>
            <th>Status</th>
            <th>Comments</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
          <?php foreach ($posts as $post): ?>
            <tr>

              <td class="td-title">
                <a href="../post.php?slug=<?= urlencode($post['slug']) ?>" target="_blank">
                  <?= e($post['title']) ?>
                </a>
              </td>

              <td class="td-cat">
                <?= $post['category'] ? e($post['category']) : '<span style="color:var(--text-dim)">—</span>' ?>
              </td>

              <td>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                  <input type="hidden" name="toggle_id" value="<?= (int)$post['id'] ?>">

                  <button type="submit"
                          class="btn btn-sm <?= $post['published'] ? 'btn-ghost' : 'btn-danger' ?>">
                    <?= $post['published'] ? '● Live' : '○ Draft' ?>
                  </button>
                </form>
              </td>

              <td><?= (int)$post['comment_count'] ?></td>

              <td><?= date('M j, Y', strtotime($post['created_at'])) ?></td>

              <td>
                <div class="td-actions">

                  <a href="post-edit.php?id=<?= (int)$post['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>

                  <a href="comments.php?post_id=<?= (int)$post['id'] ?>" class="btn btn-ghost btn-sm">Comments</a>

                  <form method="POST" onsubmit="return confirm('Delete this post and all its comments?')">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="delete_id" value="<?= (int)$post['id'] ?>">

                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>

                </div>
              </td>

            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php html_foot(); ?>
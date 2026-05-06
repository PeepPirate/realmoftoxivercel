<?php
require_once 'includes/functions.php';

// Pagination
$per_page = 9;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

$total = (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE published=1")->fetchColumn();
$pages = (int)ceil($total / $per_page);

$stmt = $pdo->prepare("SELECT * FROM posts WHERE published=1 ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $per_page, PDO::PARAM_INT);
$stmt->bindValue(2, $offset,   PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

html_head(SITE_TAGLINE);
?>
<?php html_nav(); ?>

<main>
  <div class="hero">
    <p class="hero-eyebrow">↯ Ideas &amp; Discussions</p>
    <h1>Where <em>opinions</em><br>find their voice.</h1>
    <p class="hero-sub"><?= e(SITE_TAGLINE) ?> — Read. React. Disagree. Discuss.</p>
  </div>

  <div class="posts-wrap">
    <p class="section-label">
      <?php if ($page > 1): ?>
        Page <?= $page ?> of <?= $pages ?> &mdash;
      <?php endif; ?>
      <?= $total ?> post<?= $total !== 1 ? 's' : '' ?> published
    </p>

    <?php if (empty($posts)): ?>
      <div class="empty-state">
        <div class="es-icon">✦</div>
        <h3>Nothing here yet.</h3>
        <p>The admin hasn't published any posts. Check back soon.</p>
      </div>
    <?php else: ?>
      <div class="post-grid">
        <?php foreach ($posts as $i => $post): ?>
          <?php
            $href        = 'post.php?slug=' . urlencode($post['slug']);
            $comment_cnt = (int)$pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id=?")->execute([$post['id']]) ?: 0;
            // simpler count:
            $cc_stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id=?");
            $cc_stmt->execute([$post['id']]);
            $comment_cnt = (int)$cc_stmt->fetchColumn();
          ?>
          <article class="post-card" onclick="location.href='<?= $href ?>'" style="animation-delay:<?= 0.1 + $i*0.1 ?>s">
            <div class="post-card-meta">
              <?php if ($post['category']): ?>
                <span class="post-cat"><?= e($post['category']) ?></span>
              <?php endif; ?>
              <span><?= date('M j, Y', strtotime($post['created_at'])) ?></span>
              <span><?= reading_time($post['content']) ?></span>
            </div>
            <h2><?= e($post['title']) ?></h2>
            <p class="post-excerpt"><?= e(excerpt($post['content'], $i === 0 ? 220 : 160)) ?></p>
            <div class="post-card-footer">
              <span><?= $comment_cnt ?> comment<?= $comment_cnt !== 1 ? 's' : '' ?></span>
              <a href="<?= $href ?>" class="read-link">Read →</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <?php if ($pages > 1): ?>
        <div class="pagination">
          <?php for ($p = 1; $p <= $pages; $p++): ?>
            <?php if ($p === $page): ?>
              <span class="active"><?= $p ?></span>
            <?php else: ?>
              <a href="?page=<?= $p ?>"><?= $p ?></a>
            <?php endif; ?>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

<?php html_foot(); ?>

<?php 
$page_title = 'Event Gallery';
include('includes/header.php'); 

$slug = $_GET['slug'] ?? '';
if (!$slug) {
  header('Location: discover.php');
  exit;
}

session_start();
$is_logged_in = isset($_SESSION['user_id']);

try {
  include('includes/db.php');
  $stmt = $pdo->prepare("SELECT e.*, u.name as organizer_name FROM events e JOIN users u ON e.organizer_id = u.id WHERE e.slug = ? AND e.status = 'approved'");
  $stmt->execute([$slug]);
  $event = $stmt->fetch();
  
  if (!$event) {
    throw new Exception('Event not found');
  }
  
  // Media
  $media_stmt = $pdo->prepare("SELECT m.*, u.name as uploader_name FROM media m JOIN users u ON m.uploader_id = u.id WHERE m.event_id = ? AND m.status = 'approved' ORDER BY m.created_at DESC");
  $media_stmt->execute([$event['id']]);
  $media = $media_stmt->fetchAll();
  
} catch (Exception $e) {
  $error = $e->getMessage();
}
?>

<?php if (isset($error)): ?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-8 text-center">
      <div class="alert alert-warning">
        <h4><?php echo htmlspecialchars($error); ?></h4>
        <a href="discover.php" class="btn btn-primary">Browse Events</a>
      </div>
    </div>
  </div>
</div>
<?php include('includes/footer.php'); exit; ?>

<div class="container py-5">
  <!-- Event Header -->
  <div class="row mb-5">
    <div class="col-md-8">
      <h1 class="display-4 fw-bold mb-2" style="font-family: 'Playfair Display', serif;"><?php echo htmlspecialchars($event['name']); ?></h1>
      <p class="lead mb-1"><?php echo htmlspecialchars($event['description']); ?></p>
      <div class="d-flex flex-wrap gap-3 mb-4 small text-muted">
        <span><i class="bi bi-calendar-event"></i> <?php echo date('F j, Y g:i A', strtotime($event['event_date'])); ?></span>
        <span><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($event['location']); ?></span>
        <span><i class="bi bi-tag"></i> <?php echo htmlspecialchars($event['category']); ?></span>
        <span class="badge bg-success fs-6"><?php echo count($media); ?> Memories</span>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <button class="btn btn-outline-primary btn-sm" onclick="navigator.clipboard.writeText('<?php echo "http://" . $_SERVER['HTTP_HOST'] . "/memora1/gallery.php?slug=" . $event['slug']; ?>'); alert('Link copied!')">Share Event</button>
        <?php if ($is_logged_in && $event['allow_downloads']): ?>
          <button class="btn btn-success btn-sm" onclick="downloadAll()">Download All</button>
        <?php endif; ?>
      </div>
    </div>
    <div class="col-md-4 text-md-end">
      <p class="mb-2"><strong>Organized by:</strong> <?php echo htmlspecialchars($event['organizer_name']); ?></p>
      <?php if ($is_logged_in): ?>
        <a href="upload.php?event=<?php echo $event['id']; ?>" class="btn btn-primary">📤 Upload Memory</a>
      <?php else: ?>
        <a href="login.php?return=gallery.php?slug=<?php echo $slug; ?>" class="btn btn-primary">Login to Upload</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Media Grid -->
  <?php if (empty($media)): ?>
    <div class="text-center py-10">
      <div class="display-1 opacity-25 mb-4">📸</div>
      <h3>No memories yet</h3>
      <p>Be the first to upload photos or videos!</p>
      <?php if ($is_logged_in): ?>
        <a href="upload.php?event=<?php echo $event['id']; ?>" class="btn btn-primary btn-lg">Upload First Memory</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="row g-3 mb-5" id="media-grid">
      <?php foreach ($media as $item): ?>
        <div class="col-xl-3 col-lg-4 col-md-6">
          <div class="media-card polaroid lift-hover position-relative overflow-hidden h-100" data-media-id="<?php echo $item['id']; ?>">
            <?php if ($item['type'] == 'video'): ?>
              <video class="media-thumb w-100 h-100 object-fit-cover" poster="<?php echo $item['thumbnail_url'] ?: 'uploads/thumbs/' . pathinfo($item['file_url'], PATHINFO_FILENAME) . '.jpg'; ?>" muted loop playsinline>
                <source src="uploads/videos/<?php echo htmlspecialchars($item['file_url']); ?>" type="video/mp4">
              </video>
            <?php else: ?>
              <img src="uploads/thumbs/<?php echo htmlspecialchars($item['thumbnail_url'] ?: $item['file_url']); ?>" class="media-thumb w-100 h-100 object-fit-cover" alt="<?php echo htmlspecialchars($item['caption']); ?>">
            <?php endif; ?>
            <div class="media-overlay position-absolute bottom-0 start-0 w-100 p-3">
              <small class="text-white fw-bold"><?php echo htmlspecialchars($item['uploader_name']); ?></small>
            </div>
            <div class="media-stats position-absolute top-0 end-0 p-3 text-white">
              <div class="d-flex gap-2">
                <span class="like-count">❤️ <?php echo $item['like_count']; ?></span>
                <span>💬</span>
              </div>
            </div>
            <a href="#" class="stretched-link media-link" data-bs-toggle="modal" data-bs-target="#lightbox-<?php echo $item['id']; ?>">
              <span class="visually-hidden">View details</span>
            </a>
          </div>
        </div>

        <!-- Lightbox Modal -->
        <div class="modal fade" id="lightbox-<?php echo $item['id']; ?>" tabindex="-1">
          <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
              <div class="modal-body p-0">
                <?php if ($item['type'] == 'video'): ?>
                  <video class="w-100" style="max-height: 80vh;" controls poster="<?php echo $item['thumbnail_url']; ?>">
                    <source src="uploads/videos/<?php echo htmlspecialchars($item['file_url']); ?>">
                  </video>
                <?php else: ?>
                  <img src="uploads/photos/<?php echo htmlspecialchars($item['file_url']); ?>" class="w-100" style="max-height: 80vh; object-fit: contain;">
                <?php endif; ?>
              </div>
              <div class="modal-footer border-0 p-4">
                <div class="row w-100 gx-4">
                  <div class="col-md-8">
                    <h5 class="mb-2"><?php echo htmlspecialchars($item['caption'] ?: 'No caption'); ?></h5>
                    <small class="text-muted">by <?php echo htmlspecialchars($item['uploader_name']); ?> • <?php echo date('M j, Y', strtotime($item['created_at'])); ?></small>
                  </div>
                  <div class="col-md-4 text-md-end">
                    <?php if ($event['allow_downloads']): ?>
                      <a href="uploads/<?php echo $item['type'] == 'video' ? 'videos' : 'photos'; ?>/<?php echo htmlspecialchars($item['file_url']); ?>" class="btn btn-outline-accent me-2" download>⬇️ Download</a>
                    <?php endif; ?>
                    <button class="btn btn-like <?php echo $is_logged_in ? '' : 'disabled'; ?>" data-media-id="<?php echo $item['id']; ?>">
                      ❤️ <?php echo $item['like_count']; ?>
                    </button>
                    <button class="btn btn-primary ms-2" data-bs-toggle="collapse" data-bs-target="#comments-<?php echo $item['id']; ?>">💬 Comment</button>
                  </div>
                </div>
                <div class="collapse mt-3" id="comments-<?php echo $item['id']; ?>">
                  <!-- Comments will be loaded via AJAX or static for demo -->
                  <div class="border-start border-primary ps-3">
                    <small class="text-muted">Comments feature coming soon...</small>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<style>
.media-card { transition: transform 0.3s, box-shadow 0.3s; cursor: pointer; }
.media-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(0,0,0,0.15); }
.media-overlay, .media-stats { background: linear-gradient(transparent, rgba(0,0,0,0.8)); }
.lift-hover:hover { transform: translateY(-5px); }
.btn-like { background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; }
.btn-like:hover { background: var(--accent); color: var(--dark); }
</style>

<script>
// Optimistic likes (demo)
document.querySelectorAll('.btn-like').forEach(btn => {
  btn.addEventListener('click', function(e) {
    e.preventDefault();
    if (!<?php echo $is_logged_in ? 'true' : 'false'; ?>) {
      alert('Login to like');
      return;
    }
    const count = parseInt(this.textContent.match(/(\d+)/)[1]);
    this.innerHTML = `❤️ ${count + 1}`;
    this.classList.add('active');
    // Real: AJAX to api/like.php
  });
});

// Download all (demo)
function downloadAll() {
  alert('Download all feature - select multiple in full UI');
}
</script>

<?php include('includes/footer.php'); ?>


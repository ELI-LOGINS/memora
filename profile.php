<?php 
session_start();
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php?return=profile.php');
  exit;
}
//profile section
$page_title = 'My Profile - ' . $_SESSION['name'];
include('includes/header.php'); 

$user_id = $_SESSION['user_id'];
include('includes/db.php');

// My events
$events_stmt = $pdo->prepare("
  SELECT DISTINCT e.* FROM events e 
  LEFT JOIN event_participants ep ON e.id = ep.event_id 
  WHERE e.organizer_id = ? OR ep.user_id = ?
  ORDER BY e.event_date DESC
");
$events_stmt->execute([$user_id, $user_id]);
$my_events = $events_stmt->fetchAll();

// My uploads
$uploads_stmt = $pdo->prepare("
  SELECT m.*, e.name as event_name, e.slug 
  FROM media m 
  JOIN events e ON m.event_id = e.id 
  WHERE m.uploader_id = ? AND m.status = 'approved'
  ORDER BY m.created_at DESC 
  LIMIT 12
");
$uploads_stmt->execute([$user_id]);
$uploads = $uploads_stmt->fetchAll();

// Notifications (stub)
$notifs = []; // TODO: fetch from DB
?>

<div class="container py-5">
  <!-- Profile Header -->
  <div class="row mb-5">
    <div class="col-md-8">
      <div class="d-flex align-items-center mb-4">
        <div class="bg-primary rounded-circle me-4 p-4 d-flex align-items-center justify-content-center" style="width: 100px; height: 100px;">
          <i class="bi bi-person fs-1 text-white"></i>
        </div>
        <div>
          <h1 class="display-5 fw-bold mb-1"><?php echo htmlspecialchars($_SESSION['name']); ?></h1>
          <span class="badge fs-6 bg-<?php echo $_SESSION['role']=='admin' ? 'danger' : ($_SESSION['role']=='organizer' ? 'success' : 'primary'); ?>">
            <?php echo ucfirst($_SESSION['role']); ?>
          </span>
          <p class="text-muted mb-0"><?php echo htmlspecialchars($_SESSION['email']); ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-4 text-md-end">
      <?php if ($_SESSION['role'] == 'participant'): ?>
        <a href="upload.php" class="btn btn-primary btn-lg mb-2 w-100 w-md-auto">📤 Upload Memories</a>
      <?php endif; ?>
      <a href="logout.php" class="btn btn-outline-secondary">Logout</a>
    </div>
  </div>

  <!-- Notifications -->
  <div class="card mb-5 shadow-sm polaroid">
    <div class="card-header bg-light">
      <h5 class="mb-0"><i class="bi bi-bell"></i> Notifications (<?php echo count($notifs); ?>)</h5>
    </div>
    <div class="card-body">
      <?php if (empty($notifs)): ?>
        <div class="text-center py-4 text-muted">
          <i class="bi bi-bell-slash fs-1 opacity-50 mb-3"></i>
          <p>No new notifications</p>
        </div>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <!-- Dynamic notifications -->
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- My Events Tab -->
  <div class="card shadow-lg mb-5 polaroid">
    <div class="card-header bg-light border-0">
      <h5 class="mb-0 fw-bold"><i class="bi bi-calendar4-event"></i> My Events (<?php echo count($my_events); ?>)</h5>
    </div>
    <div class="card-body p-0">
      <?php if (empty($my_events)): ?>
        <div class="p-5 text-center">
          <i class="bi bi-calendar-x fs-1 text-muted mb-3"></i>
          <h6 class="text-muted">No events yet</h6>
          <p class="text-muted">Join events by accessing their links or create one as organizer.</p>
          <a href="<?php echo $_SESSION['role']=='organizer' ? 'dashboard/event_create.php' : 'discover.php'; ?>" class="btn btn-primary">
            <?php echo $_SESSION['role']=='organizer' ? 'Create Event' : 'Find Events'; ?>
          </a>
        </div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($my_events as $event): ?>
            <div class="col-md-6 col-lg-4">
              <div class="card h-100 lift-hover">
                <div class="card-body">
                  <h6 class="card-title fw-bold"><?php echo htmlspecialchars($event['name']); ?></h6>
                  <p class="small text-muted mb-2"><?php echo date('M j', strtotime($event['event_date'])); ?></p>
                  <small class="text-muted"><?php echo htmlspecialchars($event['category']); ?></small>
                </div>
                <div class="card-footer bg-transparent border-0 pt-0">
                  <a href="gallery.php?slug=<?php echo htmlspecialchars($event['slug']); ?>" class="btn btn-sm btn-accent w-100">View Gallery</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- My Uploads -->
  <div class="card shadow-lg polaroid">
    <div class="card-header bg-light border-0">
      <h5 class="mb-0 fw-bold"><i class="bi bi-images"></i> My Uploads (<?php echo count($uploads); ?>)</h5>
    </div>
    <div class="card-body p-0">
      <?php if (empty($uploads)): ?>
        <div class="p-5 text-center">
          <i class="bi bi-image fs-1 text-muted mb-3"></i>
          <h6 class="text-muted">No uploads yet</h6>
          <p>Upload your first memory to an event!</p>
          <a href="upload.php" class="btn btn-primary">Upload Now</a>
        </div>
      <?php else: ?>
        <div class="row g-2">
          <?php foreach ($uploads as $upload): ?>
            <div class="col-6 col-md-3 col-lg-2">
              <a href="gallery.php?slug=<?php echo htmlspecialchars($upload['slug']); ?>#media-<?php echo $upload['id']; ?>" class="media-thumb-link">
                <img src="uploads/thumbs/<?php echo htmlspecialchars($upload['thumbnail_url'] ?: $upload['file_url']); ?>" class="w-100 rounded lift-hover" style="aspect-ratio: 1; object-fit: cover; height: 120px;" 
                     alt="<?php echo htmlspecialchars($upload['caption']); ?>">
                <div class="small mt-1"><?php echo htmlspecialchars($upload['event_name']); ?></div>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include('includes/footer.php'); ?>


<?php 
$page_title = 'Discover Events';
include('includes/header.php'); 

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$date_filter = $_GET['date'] ?? '';

$where = "status = 'approved'";
$params = [];

if ($search) {
  $where .= " AND (name LIKE ? OR description LIKE ?)";
  $params[] = "%$search%";
  $params[] = "%$search%";
}
if ($category && $category != 'all') {
  $where .= " AND category = ?";
  $params[] = $category;
}

include('includes/db.php');
$stmt = $pdo->prepare("SELECT * FROM events WHERE $where ORDER BY event_date DESC");
$stmt->execute($params);
$events = $stmt->fetchAll();
?>

<div class="container py-5">
  <div class="row mb-5">
    <div class="col">
      <h1 class="display-5 fw-bold mb-4" style="font-family: 'Playfair Display', serif;">Discover Events</h1>
      <p class="lead mb-0">Find public events and join the memories</p>
    </div>
    <div class="col-auto">
      <a href="register.php" class="btn btn-primary btn-lg px-4">Create Your Event</a>
    </div>
  </div>

  <!-- Search & Filter -->
  <div class="card shadow-sm mb-5 polaroid">
    <div class="card-body">
      <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label fw-bold small text-muted">Search events</label>
          <input type="text" name="search" class="form-control form-control-lg" placeholder="Wedding, conference..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-bold small text-muted">Category</label>
          <select name="category" class="form-select form-select-lg">
            <option value="all">All categories</option>
            <option value="Wedding" <?php echo $category=='Wedding' ? 'selected' : ''; ?>>Wedding</option>
            <option value="Birthday" <?php echo $category=='Birthday' ? 'selected' : ''; ?>>Birthday</option>
            <option value="Conference" <?php echo $category=='Conference' ? 'selected' : ''; ?>>Conference</option>
            <option value="Concert" <?php echo $category=='Concert' ? 'selected' : ''; ?>>Concert</option>
            <option value="Graduation" <?php echo $category=='Graduation' ? 'selected' : ''; ?>>Graduation</option>
            <option value="Other" <?php echo $category=='Other' ? 'selected' : ''; ?>>Other</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-bold small text-muted">Sort by</label>
          <select name="date" class="form-select form-select-lg">
            <option value="recent" <?php echo ($date_filter=='recent' || !$date_filter) ? 'selected' : ''; ?>>Recently created</option>
            <option value="upcoming" <?php echo $date_filter=='upcoming' ? 'selected' : ''; ?>>Upcoming</option>
            <option value="ended" <?php echo $date_filter=='ended' ? 'selected' : ''; ?>>Past events</option>
          </select>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-primary btn-lg w-100 h-100">Search</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Events Grid -->
  <?php if (empty($events)): ?>
    <div class="text-center py-10">
      <img src="https://via.placeholder.com/300x200/D4845A/FDF8F3?text=No+Events" class="img-fluid mx-auto mb-4 opacity-75">
      <h3 class="mb-3">No events match your search</h3>
      <p>Try different keywords or categories, or <a href="register.php">create your own event</a>.</p>
      <a href="?" class="btn btn-outline-primary">Clear filters</a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($events as $event): ?>
        <div class="col-xl-3 col-lg-4 col-md-6">
          <div class="card h-100 polaroid lift-hover shadow-sm border-0">
            <div class="position-relative overflow-hidden">
              <img src="<?php echo $event['cover_image'] ? 'uploads/photos/' . htmlspecialchars($event['cover_image']) : 'https://via.placeholder.com/350x220/D4845A/FDF8F3?text=' . urlencode(substr($event['name'], 0, 12)); ?>" 
                   class="card-img-top" style="height: 220px; object-fit: cover;" 
                   alt="<?php echo htmlspecialchars($event['name']); ?>" 
                   onerror="this.src='https://via.placeholder.com/350x220/D4845A/FDF8F3?text=EVENT'">
              <?php if ($event['privacy'] == 'private'): ?>
                <div class="position-absolute top-0 end-0 m-2 badge bg-warning text-dark">Private</div>
              <?php endif; ?>
            </div>
            <div class="card-body d-flex flex-column pb-0">
              <h5 class="card-title fw-bold mt-2 mb-2"><?php echo htmlspecialchars($event['name']); ?></h5>
              <p class="card-text text-muted small flex-grow-1"><?php echo htmlspecialchars(substr($event['description'] ?? '', 0, 80)); ?>...</p>
              <div class="d-flex justify-content-between align-items-end flex-grow-1 mb-3">
                <div>
                  <small class="text-muted"><?php echo $event['category']; ?></small><br>
                  <small class="fw-medium"><?php echo $event['event_date'] ? date('M j, Y', strtotime($event['event_date'])) : 'TBD'; ?></small>
                </div>
                <a href="gallery.php?slug=<?php echo htmlspecialchars($event['slug']); ?>" class="btn btn-sm btn-accent ms-auto">View Gallery</a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>


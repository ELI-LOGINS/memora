<?php 
$page_title = 'Every Moment, Shared.';
include('includes/header.php'); 
?>

<!-- Hero -->
<section class="hero fade-in text-center py-5">
  <div class="container">
    <h1 class="display-3 fw-bold mb-4" style="font-family: 'Playfair Display', serif;">Every Moment, Shared.</h1>
    <p class="lead fs-4 mb-5">Your memories, beautifully preserved.</p>
    <div class="d-flex flex-column flex-md-row gap-3 justify-content-center">
      <a href="discover.php" class="btn btn-lg btn-primary px-5">Browse Events</a>
      <a href="register.php" class="btn btn-lg btn-outline-primary px-5">Create Event</a>
    </div>
  </div>
</section>

<!-- Featured Events -->
<section class="py-5">
  <div class="container">
    <h2 class="mb-5 text-center" style="font-family: 'Playfair Display', serif;">Featured Events</h2>
    <div class="row g-4">
      <?php
      try {
        include('includes/db.php');
        $stmt = $pdo->query("SELECT * FROM events WHERE status = 'approved' ORDER BY created_at DESC LIMIT 6");
        $events = $stmt->fetchAll();
        if (empty($events)) {
          echo '<div class="col-12 text-center py-5"><div class="alert alert-info"><h5>No featured events yet. <a href="discover.php" class="alert-link">Browse all events</a> or <a href="register.php" class="alert-link">be the first organizer</a>!</h5></div></div>';
        } else {
          foreach ($events as $event) {
            $cover = $event['cover_image'] ? 'uploads/photos/' . htmlspecialchars($event['cover_image']) : 'https://via.placeholder.com/400x300/D4845A/FDF8F3?text=' . urlencode(substr($event['name'], 0, 15));
            echo '
            <div class="col-lg-4 col-md-6">
              <div class="card polaroid h-100 lift-hover">
                <img src="' . $cover . '" class="card-img-top" alt="' . htmlspecialchars($event['name']) . '" style="height: 250px; object-fit: cover;" onerror="this.src=\'https://via.placeholder.com/400x300/D4845A/FDF8F3?text=EVENT\'">
                <div class="card-body d-flex flex-column">
                  <h5 class="card-title fw-bold">' . htmlspecialchars($event['name']) . '</h5>
                  <p class="card-text flex-grow-1">' . htmlspecialchars(substr($event['description'] ?? 'No description', 0, 100)) . '...</p>
                  <p class="text-muted small mb-2">' . ($event['event_date'] ? date('M j, Y', strtotime($event['event_date'])) : 'Date TBD') . '</p>
                  <a href="gallery.php?slug=' . htmlspecialchars($event['slug']) . '" class="btn btn-accent w-100 mt-auto">View Gallery</a>
                </div>
              </div>
            </div>';
          }
        }
      } catch (PDOException $e) {
        echo '<div class="col-12"><div class="alert alert-warning">Database connection issue. Run: mysql -u root -p < database/memora.sql</div></div>';
      }
      ?>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="py-5 bg-light">
  <div class="container">
    <h2 class="text-center mb-5" style="font-family: 'Playfair Display', serif;">How It Works</h2>
    <div class="row g-4 text-center">
      <div class="col-md-4">
        <div class="icon-box">
          <div class="mb-3 mx-auto" style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), var(--accent)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white;">1</div>
          <h4 class="fw-bold text-primary mb-3">Create Event</h4>
          <p class="lead">Organizers create events and share unique links with guests.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="icon-box">
          <div class="mb-3 mx-auto" style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), var(--accent)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white;">2</div>
          <h4 class="fw-bold text-primary mb-3">Share Memories</h4>
          <p class="lead">Participants upload photos & videos, like, and comment in real-time.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="icon-box">
          <div class="mb-3 mx-auto" style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), var(--accent)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white;">3</div>
          <h4 class="fw-bold text-primary mb-3">Relive Forever</h4>
          <p class="lead">Download favorites and preserve moments beautifully organized.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include('includes/footer.php'); ?>


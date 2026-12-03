<?php
include 'db.php';
$title = 'About';
include 'includes/header.php';
?>
    <section class="hero container">
      <div class="row align-items-center g-5">
        <div class="col-lg-6">
          <p class="mono label">About us</p>
          <h1 class="big">Pickleball, made easy to join.</h1>
          <p class="fs-5 my-4">RallyUp connects pickleball players with venues in Silang, Cavite. Join a public open play or rent a private court. Venues list their courts, set their hours, and watch the bookings come in.</p>
          <a class="btn-solid" href="venues.php">See venues <span class="arrow">&rarr;</span></a>
        </div>
        <div class="col-lg-6"><div class="halftone"><img src="https://www.selkirk.com/cdn/shop/articles/Paddle_tap_b1b262db-0b36-426d-a32e-93bdee98be7a.png?v=1773786381" alt="Two players tapping paddles"></div></div>
      </div>
    </section>
    <section class="container pb-5"><div class="row g-4">
      <div class="col-md-4"><div class="panel"><p class="stat">1</p><h3>Make an account</h3><p>Sign up as a player or register your venue.</p></div></div>
      <div class="col-md-4"><div class="panel"><p class="stat">2</p><h3>Pick a game or court</h3><p>Filter open plays or search venues by name and location.</p></div></div>
      <div class="col-md-4"><div class="panel"><p class="stat">3</p><h3>Show up and play</h3><p>Bookings and receipts stay in your dashboard.</p></div></div>
    </div></section>
<?php include 'includes/footer.php'; ?>

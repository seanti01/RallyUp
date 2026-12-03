<?php
include 'db.php';
// Numbers for the strip, featured venues, and next open plays
$result = sqlsrv_query($connect, "SELECT COUNT(*) AS N FROM COURTS");
$row = sqlsrv_fetch_array($result);
$courtcount = $row['N'];

$result = sqlsrv_query($connect, "SELECT COUNT(*) AS N FROM OPEN_PLAYS WHERE play_date >= CAST(GETDATE() AS DATE)");
$row = sqlsrv_fetch_array($result);
$playcount = $row['N'];

$result = sqlsrv_query($connect, "SELECT AVG(price) AS A FROM OPEN_PLAYS");
$row = sqlsrv_fetch_array($result);
$average = (int)$row['A'];

$venues = array();
$result = sqlsrv_query($connect, "SELECT TOP 3 COURTS.id AS COURTID, COURTS.price, VENUES.name AS VENUENAME, VENUES.location FROM COURTS INNER JOIN VENUES ON VENUES.id = COURTS.venue_id ORDER BY VENUES.name");
while ($row = sqlsrv_fetch_array($result)) {
    $venues[] = $row;
}

$plays = array();
$result = sqlsrv_query($connect, "SELECT TOP 3 title, play_date, start_time, price FROM OPEN_PLAYS WHERE play_date >= CAST(GETDATE() AS DATE) ORDER BY play_date, start_time");
while ($row = sqlsrv_fetch_array($result)) {
    $plays[] = $row;
}

$title = 'Home';
include 'includes/header.php';
?>
    <section class="hero container">
      <div class="row align-items-center g-5">
        <div class="col-lg-7">
          <p class="mono label">Silang, Cavite pickleball hub</p>
          <h1 class="big">BOOK YOUR SPOT.<br>JOIN <span class="hl">THE RALLY.</span></h1>
          <p class="fs-5 my-4">Find a venue, reserve a court, or claim a slot in an open play game.</p>
          <a class="btn-solid" href="register.php">Register as player <span class="arrow">&rarr;</span></a>
          <a class="btn-line" href="login.php">Login <span class="arrow">&rarr;</span></a>
        </div>
        <div class="col-lg-5"><div class="halftone"><img src="https://media.self.com/photos/648a027d2ce966b1da9a1611/4:3/w_2560%2Cc_limit/pickleball.jpeg" alt="Pickleball paddles and ball on a court"></div></div>
      </div>
    </section>
    <div class="ticker mono"><span>Open play &bull; Court rental &bull; All levels &bull; Silang, Cavite &bull; Pickleball &bull; Book in minutes</span></div>
    <section class="container py-5">
      <div class="row text-center g-4">
        <div class="col-4"><div class="stat"><?= $courtcount ?></div><p class="mono">Courts listed</p></div>
        <div class="col-4"><div class="stat"><?= $playcount ?></div><p class="mono">Upcoming open plays</p></div>
        <div class="col-4"><div class="stat">P<?= $average ?></div><p class="mono">Average per slot</p></div>
      </div>
    </section>
    <section class="container pb-5">
      <h2 class="mid mb-4">Featured venues</h2>
      <div class="row row-cols-1 row-cols-md-3 g-4">
<?php for ($i = 0; $i < count($venues); $i++) { ?>
        <div class="col"><div class="panel"><p class="mono"><?= htmlspecialchars($venues[$i]['location']) ?></p><h3><?= htmlspecialchars($venues[$i]['VENUENAME']) ?></h3><p>Pickleball | P<?= (int)$venues[$i]['price'] ?> per hour</p><a class="btn-solid" href="book.php?court=<?= $venues[$i]['COURTID'] ?>">Book <span class="arrow">&rarr;</span></a></div></div>
<?php } ?>
      </div>
    </section>
    <section class="container pb-5">
      <h2 class="mid mb-4">Next open plays</h2>
<?php for ($i = 0; $i < count($plays); $i++) { ?>
      <div class="row-line d-flex justify-content-between flex-wrap gap-2"><span><strong><?= htmlspecialchars($plays[$i]['title']) ?></strong> | <?= $plays[$i]['play_date']->format('M j') ?>, <?= $plays[$i]['start_time']->format('g:i A') ?></span><span class="price">P<?= (int)$plays[$i]['price'] ?></span><a class="btn-line" href="openplays.php">Join <span class="arrow">&rarr;</span></a></div>
<?php } ?>
<?php if (count($plays) == 0) { ?>
      <p class="mono">No open plays yet.</p>
<?php } ?>
    </section>
<?php include 'includes/footer.php'; ?>

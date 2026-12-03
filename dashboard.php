<?php
include 'db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'player') {
    header('Location: login.php');
    exit;
}
$userid = (int)$_SESSION['user']['id'];

// The logged-in player's own details
$result = sqlsrv_query($connect, "SELECT name, sports, skill, avatar FROM USERS WHERE id = ?", array($userid));
$me = sqlsrv_fetch_array($result);
if (!$me) {
    header('Location: logout.php');
    exit;
}
$parts = explode(' ', trim($me['name']));
$first = $parts[0];

// Court reservations from today onward
$sql = "SELECT B.id, B.play_date, B.start_hour, B.hours, B.total, V.name AS VENUENAME, C.name AS COURTNAME
        FROM BOOKINGS B
        INNER JOIN COURTS C ON C.id = B.court_id
        INNER JOIN VENUES V ON V.id = C.venue_id
        WHERE B.user_id = ? AND B.play_date >= CAST(GETDATE() AS DATE)
        ORDER BY B.play_date, B.start_hour";
$upBookings = sqlsrv_query($connect, $sql, array($userid));

// Open plays joined, from today onward
$sql = "SELECT P.id, P.title, P.play_date, P.start_time, PP.slots
        FROM OPEN_PLAY_PLAYERS PP
        INNER JOIN OPEN_PLAYS P ON P.id = PP.open_play_id
        WHERE PP.user_id = ? AND P.play_date >= CAST(GETDATE() AS DATE)
        ORDER BY P.play_date, P.start_time";
$upPlays = sqlsrv_query($connect, $sql, array($userid));

// Past court reservations
$sql = "SELECT B.id, B.play_date, B.hours, B.total, V.name AS VENUENAME
        FROM BOOKINGS B
        INNER JOIN COURTS C ON C.id = B.court_id
        INNER JOIN VENUES V ON V.id = C.venue_id
        WHERE B.user_id = ? AND B.play_date < CAST(GETDATE() AS DATE)
        ORDER BY B.play_date DESC";
$pastBookings = sqlsrv_query($connect, $sql, array($userid));

// Past open plays
$sql = "SELECT P.id, P.title, P.play_date, P.price, PP.slots
        FROM OPEN_PLAY_PLAYERS PP
        INNER JOIN OPEN_PLAYS P ON P.id = PP.open_play_id
        WHERE PP.user_id = ? AND P.play_date < CAST(GETDATE() AS DATE)
        ORDER BY P.play_date DESC";
$pastPlays = sqlsrv_query($connect, $sql, array($userid));

$title = 'Dashboard';
include 'includes/header.php';
?>
    <section class="container py-5">
      <p class="mono label">My play</p><h1 class="big mb-2">Hello, <?= htmlspecialchars($first) ?>.</h1>
      <p class="mb-4"><?= htmlspecialchars($me['name']) ?> | <?= htmlspecialchars((string)$me['sports']) ?> | <?= htmlspecialchars((string)$me['skill']) ?></p>
      <ul class="nav nav-pills mb-4">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabUp" type="button">Upcoming</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabHist" type="button">Past activity</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabProf" type="button">Edit profile</button></li>
      </ul>
      <div class="tab-content">
        <div class="tab-pane fade show active" id="tabUp">
          <h4>Court reservations</h4>
<?php
$count = 0;
while ($row = sqlsrv_fetch_array($upBookings)) {
    $count = $count + 1;
?>
          <div class="row-line"><?= htmlspecialchars($row['VENUENAME']) ?>, <?= htmlspecialchars($row['COURTNAME']) ?> | <?= $row['play_date']->format('M j') ?> | <?= date('g:i A', strtotime($row['start_hour'] . ':00')) ?> | <?= (int)$row['hours'] ?> hour(s)</div>
<?php } ?>
<?php if ($count == 0) { ?>
          <p class="mono">No court reservations yet. <a href="venues.php">Find a court</a></p>
<?php } ?>
          <h4 class="mt-4">Joined open plays</h4>
<?php
$count = 0;
while ($row = sqlsrv_fetch_array($upPlays)) {
    $count = $count + 1;
?>
          <div class="row-line"><?= htmlspecialchars($row['title']) ?> | <?= $row['play_date']->format('M j') ?> | <?= $row['start_time']->format('g:i A') ?> | <?= (int)$row['slots'] ?> slot(s)</div>
<?php } ?>
<?php if ($count == 0) { ?>
          <p class="mono">No open plays joined yet. <a href="openplays.php">Browse open plays</a></p>
<?php } ?>
        </div>
        <div class="tab-pane fade" id="tabHist">
          <table class="table"><thead><tr><th>Receipt</th><th>Type</th><th>Details</th><th>Date</th><th>Total</th></tr></thead>
          <tbody>
<?php
$count = 0;
while ($row = sqlsrv_fetch_array($pastBookings)) {
    $count = $count + 1;
?>
          <tr><td>RU-<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?></td><td>Court</td><td><?= htmlspecialchars($row['VENUENAME']) ?>, <?= (int)$row['hours'] ?> hour(s)</td><td><?= $row['play_date']->format('Y-m-d') ?></td><td>P<?= (int)$row['total'] ?></td></tr>
<?php } ?>
<?php
while ($row = sqlsrv_fetch_array($pastPlays)) {
    $count = $count + 1;
?>
          <tr><td>OP-<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?></td><td>Open Play</td><td><?= htmlspecialchars($row['title']) ?>, <?= (int)$row['slots'] ?> slot(s)</td><td><?= $row['play_date']->format('Y-m-d') ?></td><td>P<?= (int)$row['price'] * (int)$row['slots'] ?></td></tr>
<?php } ?>
<?php if ($count == 0) { ?>
          <tr><td colspan="5" class="text-muted">No past activity yet.</td></tr>
<?php } ?>
          </tbody></table>
        </div>
        <div class="tab-pane fade" id="tabProf">
          <form action="profile.php" method="post" enctype="multipart/form-data" class="row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= htmlspecialchars($me['name']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Avatar photo</label><input class="form-control" type="file" name="avatar" accept="image/*" onchange="previewAvatar(this)"><img id="avatarPreview" class="mt-2" alt="Avatar preview" <?php if ($me['avatar'] == '') { echo 'hidden'; } else { echo 'src="' . htmlspecialchars((string)$me['avatar']) . '"'; } ?> style="width: 80px; height: 80px; object-fit: cover; border-radius: 50%; border: 1px solid var(--night)"></div>
            <div class="col-md-6"><label class="form-label">Preferred sports</label><input class="form-control" name="sports" value="<?= htmlspecialchars((string)$me['sports']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Skill level</label>
              <select class="form-select" name="skill">
<?php foreach (array('Beginner', 'Intermediate', 'Advanced') as $level) { ?>
                <option<?= $me['skill'] == $level ? ' selected' : '' ?>><?= $level ?></option>
<?php } ?>
              </select></div>
            <div class="col-12"><button type="submit" class="btn-solid">Save profile <span class="arrow">&rarr;</span></button></div>
          </form>
        </div>
      </div>
    </section>
<?php include 'includes/footer.php'; ?>

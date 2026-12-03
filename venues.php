<?php
include 'db.php';

// Read the search boxes
$location = '';
$name = '';
if (isset($_GET['location']))
    $location = str_replace("'", "''", $_GET['location']);
if (isset($_GET['name']))
    $name = str_replace("'", "''", $_GET['name']);

// Find the courts that match the search
$sql = "SELECT COURTS.id AS COURTID, COURTS.name AS COURTNAME, COURTS.price, VENUES.name AS VENUENAME, VENUES.location, VENUES.photo
        FROM COURTS INNER JOIN VENUES ON VENUES.id = COURTS.venue_id
        WHERE VENUES.location LIKE '%$location%' AND (COURTS.name LIKE '%$name%' OR VENUES.name LIKE '%$name%')
        ORDER BY VENUES.name";
$result = sqlsrv_query($connect, $sql);
if ($result === false)
    die(print_r(sqlsrv_errors(), true));

$title = 'Venues';
include 'includes/header.php';
?>
    <section class="container py-5">
      <p class="mono label">Venues</p>
      <h1 class="big mb-4">Find a court.</h1>
      <input class="form-control mb-2" id="venueSearch" onkeyup="searchVenues()" placeholder="Type a venue name or location to filter this page">
      <form action="venues.php" method="get" class="row g-2 mb-5">
        <div class="col-md-5"><input class="form-control" name="location" placeholder="Location" value="<?= htmlspecialchars($location) ?>"></div>
        <div class="col-md-5"><input class="form-control" name="name" placeholder="Court or venue name" value="<?= htmlspecialchars($name) ?>"></div>
        <div class="col-md-2"><button type="submit" class="btn-solid w-100">Search</button></div>
      </form>
      <div class="row row-cols-1 row-cols-md-3 g-4">
<?php
$count = 0;
while ($row = sqlsrv_fetch_array($result)) {
    $count = $count + 1;
    $photo = $row['photo'];
    if ($photo == '')
        $photo = 'https://media.self.com/photos/648a027d2ce966b1da9a1611/4:3/w_2560%2Cc_limit/pickleball.jpeg';
?>
        <div class="col venue-card" data-name="<?= htmlspecialchars($row['VENUENAME'] . ' ' . $row['COURTNAME'] . ' ' . $row['location']) ?>">
          <div class="panel">
            <div class="halftone mb-3"><img src="<?= htmlspecialchars($photo) ?>" alt="<?= htmlspecialchars($row['VENUENAME']) ?>" referrerpolicy="no-referrer"></div>
            <h3><?= htmlspecialchars($row['VENUENAME']) ?></h3>
            <p><?= htmlspecialchars($row['COURTNAME']) ?> | <?= htmlspecialchars($row['location']) ?><br>Pickleball | P<?= (int)$row['price'] ?> per hour</p>
            <a class="btn-solid" href="book.php?court=<?= $row['COURTID'] ?>">Book <span class="arrow">&rarr;</span></a>
          </div>
        </div>
<?php } ?>
      </div>
<?php if ($count == 0) { ?>
      <p class="mono">No courts found. Try a different search.</p>
<?php } ?>
    </section>
<?php include 'includes/footer.php'; ?>

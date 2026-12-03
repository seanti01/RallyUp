<?php
include 'db.php';

// Find the court from the link, for example book.php?court=1
$courtid = 0;
if (isset($_GET['court']))
    $courtid = (int)$_GET['court'];
if (isset($_POST['court']))
    $courtid = (int)$_POST['court'];

$sql = "SELECT COURTS.id, COURTS.name AS COURTNAME, COURTS.price, VENUES.name AS VENUENAME, VENUES.location, VENUES.photo
        FROM COURTS INNER JOIN VENUES ON VENUES.id = COURTS.venue_id
        WHERE COURTS.id = $courtid";
$result = sqlsrv_query($connect, $sql);
$court = sqlsrv_fetch_array($result);
if (!$court) {
    header('Location: venues.php');
    exit;
}
$photo = $court['photo'];
if ($photo == '')
    $photo = 'https://media.self.com/photos/648a027d2ce966b1da9a1611/4:3/w_2560%2Cc_limit/pickleball.jpeg';

// The chosen date. strtotime and date make sure it is a real date.
$date = date('Y-m-d');
$given = '';
if (isset($_GET['date']))
    $given = $_GET['date'];
if (isset($_POST['date']))
    $given = $_POST['date'];
if ($given != '' && strtotime($given))
    $date = date('Y-m-d', strtotime($given));

// Mark every hour from 6 AM to 9 PM as free or busy
$busy = array();
for ($h = 6; $h <= 21; $h++)
    $busy[$h] = false;

// Past dates and past hours are not available
for ($h = 6; $h <= 21; $h++) {
    if ($date < date('Y-m-d'))
        $busy[$h] = true;
    if ($date == date('Y-m-d') && $h <= date('G'))
        $busy[$h] = true;
}

// Hours already booked by other players
$result = sqlsrv_query($connect, "SELECT start_hour, hours FROM BOOKINGS WHERE court_id=$courtid AND play_date='$date'");
while ($row = sqlsrv_fetch_array($result)) {
    for ($h = $row['start_hour']; $h < $row['start_hour'] + $row['hours']; $h++)
        $busy[$h] = true;
}

// Hours blocked by the venue
$result = sqlsrv_query($connect, "SELECT start_hour, end_hour FROM BLOCKED_SLOTS WHERE court_id=$courtid AND block_date='$date'");
while ($row = sqlsrv_fetch_array($result)) {
    for ($h = $row['start_hour']; $h < $row['end_hour']; $h++)
        $busy[$h] = true;
}

// Hours used by an open play on this court
$sql = "SELECT DATEPART(hour, start_time) * 60 + DATEPART(minute, start_time) AS STARTMIN,
               DATEPART(hour, end_time) * 60 + DATEPART(minute, end_time) AS ENDMIN
        FROM OPEN_PLAYS WHERE court_id=$courtid AND play_date='$date'";
$result = sqlsrv_query($connect, $sql);
while ($row = sqlsrv_fetch_array($result)) {
    for ($h = 6; $h <= 21; $h++) {
        if ($row['STARTMIN'] < ($h + 1) * 60 && $row['ENDMIN'] > $h * 60)
            $busy[$h] = true;
    }
}

// Save the booking when the form is sent
$confirmed = false;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'player') {
        $_SESSION['msg'] = array('Log in as a player to book a court.', 'warning');
        header('Location: login.php');
        exit;
    }

    $start = 0;
    if (isset($_POST['start']))
        $start = (int)$_POST['start'];
    $hours = (int)$_POST['hours'];

    if ($start < 6 || $hours < 1 || $hours > 4 || $start + $hours > 22) {
        $_SESSION['msg'] = array('Choose a start time and hours that end by 10:00 PM.', 'danger');
    } else {
        $free = true;
        for ($h = $start; $h < $start + $hours; $h++) {
            if ($busy[$h])
                $free = false;
        }
        if (!$free) {
            $_SESSION['msg'] = array('One of those hours is not available. Pick another time.', 'danger');
        } else {
            $userid = $_SESSION['user']['id'];
            $total = $hours * $court['price'];
            $sql = "INSERT INTO BOOKINGS (user_id, court_id, play_date, start_hour, hours, total, created_at)
                    VALUES ($userid, $courtid, '$date', $start, $hours, $total, GETDATE())";
            $result = sqlsrv_query($connect, $sql);
            if ($result === false)
                die(print_r(sqlsrv_errors(), true));

            $idresult = sqlsrv_query($connect, "SELECT MAX(id) AS BOOKINGID FROM BOOKINGS");
            $idarray = sqlsrv_fetch_array($idresult);
            $bookingid = $idarray['BOOKINGID'];
            $confirmed = true;
        }
    }
}

$title = 'Book';
include 'includes/header.php';
?>
    <section class="container py-5">
      <p class="mono label">Court rental</p>
      <h1 class="big mb-4"><?= htmlspecialchars($court['VENUENAME']) ?></h1>
      <div class="row g-5">
        <div class="col-lg-5">
          <div class="halftone"><img src="<?= htmlspecialchars($photo) ?>" alt="<?= htmlspecialchars($court['VENUENAME']) ?>" referrerpolicy="no-referrer"></div>
          <p class="mt-3"><?= htmlspecialchars($court['COURTNAME']) ?> | <?= htmlspecialchars($court['location']) ?><br>Pickleball | P<?= (int)$court['price'] ?> per hour</p>
        </div>
        <div class="col-lg-7">
<?php if ($confirmed) { ?>
          <div class="panel">
            <p class="mono label">Booking confirmed</p>
            <h2 class="mid">Receipt RU-<?= str_pad($bookingid, 5, '0', STR_PAD_LEFT) ?></h2>
            <p class="mb-1"><?= htmlspecialchars($court['VENUENAME']) ?>, <?= htmlspecialchars($court['COURTNAME']) ?></p>
            <p class="mb-1"><?= $date ?> | <?= date('g:i A', strtotime("$start:00")) ?> to <?= date('g:i A', strtotime(($start + $hours) . ':00')) ?> | <?= $hours ?> hour(s)</p>
            <p class="stat">P<?= (int)$total ?></p>
            <a class="btn-solid" href="dashboard.php">My play <span class="arrow">&rarr;</span></a>
            <a class="btn-line" href="venues.php">More venues <span class="arrow">&rarr;</span></a>
          </div>
<?php } else { ?>
          <form action="book.php" method="get">
            <input type="hidden" name="court" value="<?= $courtid ?>">
            <label class="form-label">Choose a date</label>
            <input class="form-control mb-4" type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= $date ?>" onchange="this.form.submit()">
          </form>
          <form action="book.php" method="post">
            <input type="hidden" name="court" value="<?= $courtid ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <p class="form-label">Pick a start time</p>
            <div class="d-flex flex-wrap gap-2 mb-4">
<?php
for ($h = 6; $h <= 21; $h++) {
    $label = date('g:i A', strtotime("$h:00"));
    if ($busy[$h]) {
?>
              <input type="radio" class="btn-check" name="start" id="t-<?= $h ?>" value="<?= $h ?>" disabled><label class="btn slot disabled" for="t-<?= $h ?>"><?= $label ?> Booked</label>
<?php } else { ?>
              <input type="radio" class="btn-check" name="start" id="t-<?= $h ?>" value="<?= $h ?>" onchange="pickTime('c', '<?= $label ?>')"><label class="btn slot" for="t-<?= $h ?>"><?= $label ?></label>
<?php
    }
}
?>
            </div>
            <label class="form-label">Hours</label>
            <select class="form-select mb-4" name="hours" id="hours-c" data-rate="<?= (int)$court['price'] ?>" onchange="updateTotal('c')"><option>1</option><option>2</option><option>3</option><option>4</option></select>
            <p class="mono mb-1">Start: <strong id="picked-c">not chosen</strong></p>
            <p class="stat" id="total-c">P<?= (int)$court['price'] ?></p>
            <button type="submit" class="btn-solid">Confirm booking <span class="arrow">&rarr;</span></button>
          </form>
<?php } ?>
        </div>
      </div>
    </section>
<?php include 'includes/footer.php'; ?>
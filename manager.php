<?php
include 'db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'manager') {
    header('Location: login.php');
    exit;
}
$userid = (int)$_SESSION['user']['id'];

// The venue owned by this manager
$result = sqlsrv_query($connect, "SELECT id, name, location FROM VENUES WHERE owner_id=$userid");
$venue = sqlsrv_fetch_array($result);
if (!$venue)
    die('No venue is linked to this account.');
$venueid = $venue['id'];

// Save what the manager sent
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $do = $_POST['do'];
    $tab = 'tabPlay';

    // The court must belong to this venue
    $courtid = 0;
    if (isset($_POST['court']))
        $courtid = (int)$_POST['court'];
    $result = sqlsrv_query($connect, "SELECT id FROM COURTS WHERE id=$courtid AND venue_id=$venueid");
    $own = sqlsrv_fetch_array($result);

        if ($do == 'court') {
        $tab = 'tabCourt';
        $id = 0;
        if (isset($_POST['id']))
            $id = (int)$_POST['id'];
        $name = str_replace("'", "''", trim($_POST['name']));
        $price = (float)$_POST['price'];
        if ($name == '' || $price <= 0) {
            $_SESSION['msg'] = array('Enter the court name and a price above zero.', 'danger');
        } else {
            if ($id > 0)
                $sql = "UPDATE COURTS SET name='$name', price=$price WHERE id=$id AND venue_id=$venueid";
            else
                $sql = "INSERT INTO COURTS (venue_id, name, price) VALUES ($venueid, '$name', $price)";
            $result = sqlsrv_query($connect, $sql);
            if ($result === false)
                die(print_r(sqlsrv_errors(), true));
            $_SESSION['msg'] = array('Court saved.', 'success');
        }
    }

    if ($do == 'del_court') {
        $tab = 'tabCourt';
        $id = (int)$_POST['id'];

        // the court must belong to this venue
        $result = sqlsrv_query($connect, "SELECT id FROM COURTS WHERE id=$id AND venue_id=$venueid");
        $found = sqlsrv_fetch_array($result);
        if (!$found) {
            $_SESSION['msg'] = array('Court not found.', 'danger');
        } else {
            // a court with bookings or open plays keeps its history, so it cannot be deleted
            $sql = "SELECT (SELECT COUNT(*) FROM BOOKINGS WHERE court_id=$id) + (SELECT COUNT(*) FROM OPEN_PLAYS WHERE court_id=$id) AS USED";
            $result = sqlsrv_query($connect, $sql);
            $row = sqlsrv_fetch_array($result);
            if ($row['USED'] > 0) {
                $_SESSION['msg'] = array('This court has bookings or open plays, so it cannot be deleted.', 'danger');
            } else {
                sqlsrv_query($connect, "DELETE FROM BLOCKED_SLOTS WHERE court_id=$id");
                sqlsrv_query($connect, "DELETE FROM COURTS WHERE id=$id");
                $_SESSION['msg'] = array('Court deleted.', 'success');
            }
        }
    }

    if ($do == 'play') {
        $id = (int)$_POST['id'];
        $title = str_replace("'", "''", trim($_POST['title']));
        $level = $_POST['level'];
        if (!in_array($level, array('Beginner', 'Intermediate', 'Advanced')))
            $level = 'Beginner';
        $date = '';
        if (strtotime($_POST['date']))
            $date = date('Y-m-d', strtotime($_POST['date']));
        $start = $_POST['start'];
        $hours = (float)$_POST['hours'];
        $slots = (int)$_POST['slots'];
        $price = (float)$_POST['price'];

        if ($title == '' || $date == '' || !strtotime($start) || $hours <= 0 || $slots < 1 || $price < 0 || !$own) {
            $_SESSION['msg'] = array('Fill in every open play field.', 'danger');
        } else {
            $starttime = date('H:i', strtotime($start));
            $endtime = date('H:i', strtotime($start) + $hours * 3600);
            if ($endtime <= $starttime) {
                $_SESSION['msg'] = array('The open play must end on the same day.', 'danger');
            } else {
                if ($id > 0)
                    $sql = "UPDATE OPEN_PLAYS SET court_id=$courtid, title='$title', [level]='$level', play_date='$date', start_time='$starttime', end_time='$endtime', slots_total=$slots, price=$price WHERE id=$id AND venue_id=$venueid";
                else
                    $sql = "INSERT INTO OPEN_PLAYS (venue_id, court_id, title, [level], play_date, start_time, end_time, slots_total, price)
                            VALUES ($venueid, $courtid, '$title', '$level', '$date', '$starttime', '$endtime', $slots, $price)";
                $result = sqlsrv_query($connect, $sql);
                if ($result === false)
                    die(print_r(sqlsrv_errors(), true));
                $_SESSION['msg'] = array('Open play saved.', 'success');
            }
        }
    }

    if ($do == 'del_play') {
        $id = (int)$_POST['id'];
        $result = sqlsrv_query($connect, "SELECT id FROM OPEN_PLAYS WHERE id=$id AND venue_id=$venueid");
        $found = sqlsrv_fetch_array($result);
        if ($found) {
            sqlsrv_query($connect, "DELETE FROM OPEN_PLAY_PLAYERS WHERE open_play_id=$id");
            sqlsrv_query($connect, "DELETE FROM OPEN_PLAYS WHERE id=$id");
            $_SESSION['msg'] = array('Open play deleted.', 'success');
        }
    }

    if ($do == 'block') {
        $tab = 'tabBlock';
        $date = '';
        if (strtotime($_POST['date']))
            $date = date('Y-m-d', strtotime($_POST['date']));
        $from = (int)$_POST['from'];
        $to = (int)$_POST['to'];
        $reason = str_replace("'", "''", trim($_POST['reason']));
        if (!$own || $date == '' || $from >= $to) {
            $_SESSION['msg'] = array('Choose a court, a date, and an end time after the start time.', 'danger');
        } else {
            $result = sqlsrv_query($connect, "INSERT INTO BLOCKED_SLOTS (court_id, block_date, start_hour, end_hour, reason) VALUES ($courtid, '$date', $from, $to, '$reason')");
            if ($result === false)
                die(print_r(sqlsrv_errors(), true));
            $_SESSION['msg'] = array('Hours blocked.', 'success');
        }
    }

    if ($do == 'del_block') {
        $tab = 'tabBlock';
        $id = (int)$_POST['id'];
        sqlsrv_query($connect, "DELETE FROM BLOCKED_SLOTS WHERE id=$id AND court_id IN (SELECT id FROM COURTS WHERE venue_id=$venueid)");
        $_SESSION['msg'] = array('Block removed.', 'success');
    }

    header('Location: manager.php#' . $tab);
    exit;
}

// Courts
$courts = array();
$result = sqlsrv_query($connect, "SELECT id, name, price FROM COURTS WHERE venue_id=$venueid ORDER BY id");
while ($row = sqlsrv_fetch_array($result)) {
    $courts[] = $row;
}

// Open plays
$plays = array();
$result = sqlsrv_query($connect, "SELECT id, title, play_date, start_time, slots_total FROM OPEN_PLAYS WHERE venue_id=$venueid ORDER BY play_date DESC, start_time");
while ($row = sqlsrv_fetch_array($result)) {
    $plays[] = $row;
}

// Blocked hours
$blocks = array();
$result = sqlsrv_query($connect, "SELECT S.id, S.block_date, S.start_hour, S.end_hour, S.reason, C.name AS COURTNAME FROM BLOCKED_SLOTS S INNER JOIN COURTS C ON C.id = S.court_id WHERE C.venue_id=$venueid ORDER BY S.block_date DESC");
while ($row = sqlsrv_fetch_array($result)) {
    $blocks[] = $row;
}

// Upcoming court bookings
$books = array();
$sql = "SELECT B.id, B.play_date, B.start_hour, B.hours, B.total, U.name AS PLAYER, C.name AS COURTNAME
        FROM BOOKINGS B INNER JOIN COURTS C ON C.id = B.court_id INNER JOIN USERS U ON U.id = B.user_id
        WHERE C.venue_id=$venueid AND B.play_date >= CAST(GETDATE() AS DATE) ORDER BY B.play_date, B.start_hour";
$result = sqlsrv_query($connect, $sql);
while ($row = sqlsrv_fetch_array($result)) {
    $books[] = $row;
}

// An open play being edited, or an empty form
$e = array('id' => 0, 'title' => '', 'court_id' => 0, 'level' => 'Beginner', 'date' => '', 'start' => '', 'hours' => 2, 'slots' => 10, 'price' => 200);
if (isset($_GET['edit'])) {
    $editid = (int)$_GET['edit'];
    $result = sqlsrv_query($connect, "SELECT id, title, court_id, [level] AS LEVELNAME, play_date, start_time, end_time, slots_total, price FROM OPEN_PLAYS WHERE id=$editid AND venue_id=$venueid");
    $row = sqlsrv_fetch_array($result);
    if ($row) {
        $e['id'] = $row['id'];
        $e['title'] = $row['title'];
        $e['court_id'] = $row['court_id'];
        $e['level'] = $row['LEVELNAME'];
        $e['date'] = $row['play_date']->format('Y-m-d');
        $e['start'] = $row['start_time']->format('H:i');
        $e['hours'] = (strtotime($row['end_time']->format('H:i')) - strtotime($row['start_time']->format('H:i'))) / 3600;
        $e['slots'] = $row['slots_total'];
        $e['price'] = (int)$row['price'];
    }
}
$ec = array('id' => 0, 'name' => '', 'price' => '');
if (isset($_GET['editcourt'])) {
    $editcourt = (int)$_GET['editcourt'];
    $result = sqlsrv_query($connect, "SELECT id, name, price FROM COURTS WHERE id=$editcourt AND venue_id=$venueid");
    $row = sqlsrv_fetch_array($result);
    if ($row) {
        $ec['id'] = $row['id'];
        $ec['name'] = $row['name'];
        $ec['price'] = (float)$row['price'];
    }
}

$title = 'Admin';
include 'includes/header.php';
?>
    <section class="container py-5">
      <p class="mono label">Venue admin</p><h1 class="big mb-2"><?= htmlspecialchars($venue['name']) ?>.</h1>
      <p class="mb-4"><?= htmlspecialchars($venue['location']) ?></p>
      <ul class="nav nav-pills mb-4">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabPlay" type="button">Open plays</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabCourt" type="button">Courts</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabBlock" type="button">Block hours</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabBook" type="button">Bookings</button></li>
      </ul>
      <div class="tab-content">

        <div class="tab-pane fade show active" id="tabPlay">
          <h4><?= $e['id'] > 0 ? 'Edit open play' : 'Create open play' ?></h4>
          <form action="manager.php" method="post" class="row g-3 mb-4"><input type="hidden" name="do" value="play"><input type="hidden" name="id" value="<?= $e['id'] ?>">
            <div class="col-md-4"><label class="form-label">Title</label><input class="form-control" name="title" value="<?= htmlspecialchars($e['title']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Court</label>
              <select class="form-select" name="court">
<?php for ($i = 0; $i < count($courts); $i++) { ?>
                <option value="<?= $courts[$i]['id'] ?>"<?= $courts[$i]['id'] == $e['court_id'] ? ' selected' : '' ?>><?= htmlspecialchars($courts[$i]['name']) ?></option>
<?php } ?>
              </select></div>
            <div class="col-md-4"><label class="form-label">Level</label>
              <select class="form-select" name="level">
<?php foreach (array('Beginner', 'Intermediate', 'Advanced') as $lv) { ?>
                <option<?= $lv == $e['level'] ? ' selected' : '' ?>><?= $lv ?></option>
<?php } ?>
              </select></div>
            <div class="col-md-3"><label class="form-label">Date</label><input class="form-control" type="date" name="date" value="<?= $e['date'] ?>"></div>
            <div class="col-md-3"><label class="form-label">Start time</label><input class="form-control" type="time" name="start" value="<?= $e['start'] ?>"></div>
            <div class="col-md-2"><label class="form-label">Hours</label><input class="form-control" type="number" step="0.5" name="hours" value="<?= $e['hours'] ?>"></div>
            <div class="col-md-2"><label class="form-label">Total slots</label><input class="form-control" type="number" name="slots" value="<?= $e['slots'] ?>"></div>
            <div class="col-md-2"><label class="form-label">Price per slot</label><input class="form-control" type="number" name="price" value="<?= $e['price'] ?>"></div>
            <div class="col-12"><button type="submit" class="btn-solid">Save open play <span class="arrow">&rarr;</span></button>
<?php if ($e['id'] > 0) { ?>
              <a class="btn-line" href="manager.php">Cancel edit</a>
<?php } ?>
            </div>
          </form>
<?php for ($i = 0; $i < count($plays); $i++) { ?>
          <div class="row-line d-flex justify-content-between flex-wrap gap-2">
            <span><?= htmlspecialchars($plays[$i]['title']) ?> | <?= $plays[$i]['play_date']->format('Y-m-d') ?> | <?= $plays[$i]['start_time']->format('g:i A') ?> | <?= $plays[$i]['slots_total'] ?> slots</span>
            <span>
              <a class="btn-line" href="manager.php?edit=<?= $plays[$i]['id'] ?>">Edit</a>
              <form action="manager.php" method="post" class="d-inline" onsubmit="return confirm('Delete this open play and its registrations?')"><input type="hidden" name="id" value="<?= $plays[$i]['id'] ?>"><button class="btn-line" type="submit" name="do" value="del_play">Delete</button></form>
            </span>
          </div>
<?php } ?>
<?php if (count($plays) == 0) { ?>
          <p class="mono">No open plays yet.</p>
<?php } ?>
        </div>

        

               <div class="tab-pane fade" id="tabCourt">
          <h4><?= $ec['id'] > 0 ? 'Edit court' : 'Add court' ?></h4>
          <form action="manager.php" method="post" class="row g-3 mb-4"><input type="hidden" name="do" value="court"><input type="hidden" name="id" value="<?= $ec['id'] ?>">
            <div class="col-md-6"><label class="form-label">Court name</label><input class="form-control" name="name" placeholder="Court 2" value="<?= htmlspecialchars($ec['name']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Price per hour</label><input class="form-control" type="number" name="price" value="<?= $ec['price'] ?>"></div>
            <div class="col-md-2 d-flex align-items-end"><button type="submit" class="btn-solid w-100"><?= $ec['id'] > 0 ? 'Save court' : 'Add court' ?></button></div>
<?php if ($ec['id'] > 0) { ?>
            <div class="col-12"><a class="btn-line" href="manager.php#tabCourt">Cancel edit</a></div>
<?php } ?>
          </form>
          <table class="table"><thead><tr><th>Court</th><th>Price per hour</th><th></th></tr></thead><tbody>
<?php for ($i = 0; $i < count($courts); $i++) { ?>
            <tr><td><?= htmlspecialchars($courts[$i]['name']) ?></td><td>P<?= (int)$courts[$i]['price'] ?></td>
              <td class="text-end">
                <a class="btn-line" href="manager.php?editcourt=<?= $courts[$i]['id'] ?>#tabCourt">Edit</a>
                <form action="manager.php" method="post" class="d-inline" onsubmit="return confirm('Delete this court?')"><input type="hidden" name="id" value="<?= $courts[$i]['id'] ?>"><button class="btn-line" type="submit" name="do" value="del_court">Delete</button></form>
              </td></tr>
<?php } ?>
          </tbody></table>
        </div>

        <div class="tab-pane fade" id="tabBlock">
          <form action="manager.php" method="post" class="row g-3 mb-4"><input type="hidden" name="do" value="block">
            <div class="col-md-3"><label class="form-label">Court</label>
              <select class="form-select" name="court">
<?php for ($i = 0; $i < count($courts); $i++) { ?>
                <option value="<?= $courts[$i]['id'] ?>"><?= htmlspecialchars($courts[$i]['name']) ?></option>
<?php } ?>
              </select></div>
            <div class="col-md-3"><label class="form-label">Date</label><input class="form-control" type="date" name="date"></div>
            <div class="col-md-2"><label class="form-label">From</label>
              <select class="form-select" name="from"><?php for ($h = 6; $h <= 21; $h++) { ?><option value="<?= $h ?>"><?= date('g:i A', strtotime("$h:00")) ?></option><?php } ?></select></div>
            <div class="col-md-2"><label class="form-label">To</label>
              <select class="form-select" name="to"><?php for ($h = 7; $h <= 22; $h++) { ?><option value="<?= $h ?>"><?= date('g:i A', strtotime("$h:00")) ?></option><?php } ?></select></div>
            <div class="col-md-2"><label class="form-label">Reason</label><input class="form-control" name="reason" placeholder="Maintenance"></div>
            <div class="col-12"><button type="submit" class="btn-solid">Block hours <span class="arrow">&rarr;</span></button></div>
          </form>
          <table class="table"><thead><tr><th>Court</th><th>Date</th><th>From</th><th>To</th><th>Reason</th><th></th></tr></thead><tbody>
<?php for ($i = 0; $i < count($blocks); $i++) { ?>
            <tr><td><?= htmlspecialchars($blocks[$i]['COURTNAME']) ?></td><td><?= $blocks[$i]['block_date']->format('Y-m-d') ?></td><td><?= date('g:i A', strtotime($blocks[$i]['start_hour'] . ':00')) ?></td><td><?= date('g:i A', strtotime($blocks[$i]['end_hour'] . ':00')) ?></td><td><?= htmlspecialchars((string)$blocks[$i]['reason']) ?></td>
            <td><form action="manager.php" method="post"><input type="hidden" name="id" value="<?= $blocks[$i]['id'] ?>"><button class="btn-line" type="submit" name="do" value="del_block">Remove</button></form></td></tr>
<?php } ?>
          </tbody></table>
        </div>

        <div class="tab-pane fade" id="tabBook">
          <table class="table"><thead><tr><th>Receipt</th><th>Player</th><th>Court</th><th>Date</th><th>Time</th><th>Hours</th><th>Total</th></tr></thead><tbody>
<?php for ($i = 0; $i < count($books); $i++) { ?>
            <tr><td>RU-<?= str_pad($books[$i]['id'], 5, '0', STR_PAD_LEFT) ?></td><td><?= htmlspecialchars($books[$i]['PLAYER']) ?></td><td><?= htmlspecialchars($books[$i]['COURTNAME']) ?></td><td><?= $books[$i]['play_date']->format('Y-m-d') ?></td><td><?= date('g:i A', strtotime($books[$i]['start_hour'] . ':00')) ?></td><td><?= $books[$i]['hours'] ?></td><td>P<?= (int)$books[$i]['total'] ?></td></tr>
<?php } ?>
<?php if (count($books) == 0) { ?>
            <tr><td colspan="7" class="text-muted">No upcoming bookings yet.</td></tr>
<?php } ?>
          </tbody></table>
        </div>

      </div>
    </section>
<?php include 'includes/footer.php'; ?>
<?php
include 'db.php';

// Join or leave an open play
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'player') {
        $_SESSION['msg'] = array('Log in as a player to join an open play.', 'warning');
        header('Location: login.php');
        exit;
    }
    $userid = (int)$_SESSION['user']['id'];
    $playid = (int)$_POST['play'];

    if ($_POST['do'] == 'join') {
        $slots = (int)$_POST['slots'];

        $result = sqlsrv_query($connect, "SELECT slots_total FROM OPEN_PLAYS WHERE id=$playid AND play_date >= CAST(GETDATE() AS DATE)");
        $play = sqlsrv_fetch_array($result);

        $left = 0;
        if ($play) {
            $result = sqlsrv_query($connect, "SELECT ISNULL(SUM(slots), 0) AS TAKEN FROM OPEN_PLAY_PLAYERS WHERE open_play_id=$playid");
            $row = sqlsrv_fetch_array($result);
            $left = $play['slots_total'] - $row['TAKEN'];
        }

        $result = sqlsrv_query($connect, "SELECT id FROM OPEN_PLAY_PLAYERS WHERE open_play_id=$playid AND user_id=$userid");
        $already = sqlsrv_fetch_array($result);

        if (!$play) {
            $_SESSION['msg'] = array('This open play is not available.', 'danger');
        } elseif ($already) {
            $_SESSION['msg'] = array('You already joined this open play. Leave first to change your slots.', 'danger');
        } elseif ($slots < 1 || $slots > $left) {
            $_SESSION['msg'] = array('Only ' . $left . ' slots are left.', 'danger');
        } else {
            $sql = "INSERT INTO OPEN_PLAY_PLAYERS (open_play_id, user_id, slots) VALUES ($playid, $userid, $slots)";
            $result = sqlsrv_query($connect, $sql);
            if ($result === false)
                die(print_r(sqlsrv_errors(), true));
            $_SESSION['msg'] = array('You joined the open play with ' . $slots . ' slot(s).', 'success');
        }
    }

    if ($_POST['do'] == 'leave') {
        $result = sqlsrv_query($connect, "DELETE FROM OPEN_PLAY_PLAYERS WHERE open_play_id=$playid AND user_id=$userid");
        if ($result === false)
            die(print_r(sqlsrv_errors(), true));
        $_SESSION['msg'] = array('You left the open play.', 'success');
    }
    header('Location: openplays.php');
    exit;
}

// Optional date filter
$datefilter = '';
$given = '';
if (isset($_GET['date']) && $_GET['date'] != '' && strtotime($_GET['date'])) {
    $given = date('Y-m-d', strtotime($_GET['date']));
    $datefilter = "AND P.play_date = '$given'";
}

// Upcoming open plays with the number of slots already taken
$sql = "SELECT P.id, P.title, P.[level] AS LEVELNAME, P.play_date, P.start_time, P.end_time, P.slots_total, P.price, V.name AS VENUENAME,
        (SELECT ISNULL(SUM(slots), 0) FROM OPEN_PLAY_PLAYERS WHERE open_play_id = P.id) AS TAKEN
        FROM OPEN_PLAYS P INNER JOIN VENUES V ON V.id = P.venue_id
        WHERE P.play_date >= CAST(GETDATE() AS DATE) $datefilter
        ORDER BY P.play_date, P.start_time";
$result = sqlsrv_query($connect, $sql);
if ($result === false)
    die(print_r(sqlsrv_errors(), true));
$plays = array();
while ($row = sqlsrv_fetch_array($result)) {
    $plays[] = $row;
}

$myid = 0;
if (isset($_SESSION['user']))
    $myid = (int)$_SESSION['user']['id'];

$title = 'Open Play';
include 'includes/header.php';
?>
    <section class="container py-5">
      <p class="mono label">Open play</p>
      <h1 class="big mb-4">Claim a slot.</h1>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <button class="chip active" onclick="filterSport('all', this)">All</button>
        <button class="chip" onclick="filterSport('beginner', this)">Beginner</button>
        <button class="chip" onclick="filterSport('intermediate', this)">Intermediate</button>
        <button class="chip" onclick="filterSport('advanced', this)">Advanced</button>
      </div>
      <form action="openplays.php" method="get" class="row g-2 mb-4">
        <div class="col-md-4"><input class="form-control" type="date" name="date" value="<?= $given ?>"></div>
        <div class="col-md-4"><button type="submit" class="btn-solid">Filter by date</button> <a class="btn-line" href="openplays.php">Clear</a></div>
      </form>
      <div class="row row-cols-1 row-cols-md-2 g-4">
<?php
for ($i = 0; $i < count($plays); $i++) {
    $p = $plays[$i];
    $left = $p['slots_total'] - $p['TAKEN'];
    $percent = (int)($p['TAKEN'] / $p['slots_total'] * 100);

    // The players registered for this open play
    $result = sqlsrv_query($connect, "SELECT U.id, U.name, PP.slots FROM OPEN_PLAY_PLAYERS PP INNER JOIN USERS U ON U.id = PP.user_id WHERE PP.open_play_id = " . $p['id'] . " ORDER BY PP.id");
    $roster = array();
    while ($row = sqlsrv_fetch_array($result)) {
        $roster[] = $row;
    }
    $joined = false;
    for ($j = 0; $j < count($roster); $j++) {
        if ($roster[$j]['id'] == $myid)
            $joined = true;
    }
?>
        <div class="col play-card" data-sport="<?= strtolower($p['LEVELNAME']) ?>"><div class="panel">
          <p class="mono"><?= $p['play_date']->format('M j') ?> | Pickleball | <?= htmlspecialchars($p['LEVELNAME']) ?></p>
          <h3><?= htmlspecialchars($p['title']) ?></h3>
          <p class="mb-1"><?= htmlspecialchars($p['VENUENAME']) ?><br><?= $p['start_time']->format('g:i A') ?> to <?= $p['end_time']->format('g:i A') ?> | <span class="price">P<?= (int)$p['price'] ?> per slot</span></p>
          <div class="progress my-2"><div class="progress-bar" style="width: <?= $percent ?>%"></div></div>
          <p class="mb-2"><strong><?= $left ?> of <?= $p['slots_total'] ?> slots available</strong></p>
          <p class="mono mb-1">Registered players</p>
          <ul class="roster">
<?php if (count($roster) == 0) { ?>
            <li class="text-muted">No players yet</li>
<?php } ?>
<?php for ($j = 0; $j < count($roster); $j++) { ?>
            <li><span><?= htmlspecialchars($roster[$j]['name']) ?> (<?= $roster[$j]['slots'] ?> slot<?= $roster[$j]['slots'] == 1 ? '' : 's' ?>)</span></li>
<?php } ?>
          </ul>
<?php if ($joined) { ?>
          <form action="openplays.php" method="post"><input type="hidden" name="play" value="<?= $p['id'] ?>"><button class="btn-line" type="submit" name="do" value="leave">Leave game</button></form>
<?php } elseif ($left <= 0) { ?>
          <button class="btn-solid" disabled>Full</button>
<?php } else { ?>
          <button class="btn-solid" data-bs-toggle="modal" data-bs-target="#joinModal" data-id="<?= $p['id'] ?>" data-title="<?= htmlspecialchars($p['title']) ?>" data-left="<?= $left ?>" onclick="openJoin(this)">Join game <span class="arrow">&rarr;</span></button>
<?php } ?>
        </div></div>
<?php } ?>
      </div>
<?php if (count($plays) == 0) { ?>
      <p class="mono">No open plays found.</p>
<?php } ?>
    </section>
    <div class="modal fade" id="joinModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form action="openplays.php" method="post" class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="joinTitle">Join this open play</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <input type="hidden" name="play" id="joinPlay"><input type="hidden" name="do" value="join">
        <label class="form-label">How many slots?</label><input class="form-control" type="number" name="slots" id="joinSlots" value="1" min="1">
        <p class="mono mt-2 mb-0">You join under your account name.</p>
      </div>
      <div class="modal-footer"><button type="submit" class="btn-solid">Confirm slots <span class="arrow">&rarr;</span></button></div>
    </form></div></div>
<?php include 'includes/footer.php'; ?>

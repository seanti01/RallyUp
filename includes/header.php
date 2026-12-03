<?php
// db.php is already included by the page
$user = null;
if (isset($_SESSION['user']))
    $user = $_SESSION['user'];
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= htmlspecialchars($title) ?> | RallyUp</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="style.css" />
  </head>
  <body>
    <header class="topbar">
      <nav class="navbar navbar-expand-lg container p-0 px-3">
        <a class="logo me-3" href="index.php">RU</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
          <ul class="navbar-nav me-auto mono">
            <li class="nav-item"><a class="nav-link" href="about.php">About us</a></li>
            <li class="nav-item"><a class="nav-link" href="venues.php">Venues</a></li>
            <li class="nav-item"><a class="nav-link" href="openplays.php">Open play</a></li>
          </ul>
          <div class="d-flex gap-2 flex-wrap">
<?php if ($user) { ?>
            <a class="btn-line" href="<?= $user['role'] == 'manager' ? 'manager.php' : 'dashboard.php' ?>"><?= $user['role'] == 'manager' ? 'Venue admin' : 'My play' ?> <span class="arrow">&rarr;</span></a>
            <a class="btn-solid" href="logout.php">Logout <span class="arrow">&rarr;</span></a>
<?php } else { ?>
            <a class="btn-line" href="login.php">Login <span class="arrow">&rarr;</span></a>
            <a class="btn-solid" href="register.php">Register as player <span class="arrow">&rarr;</span></a>
<?php } ?>
          </div>
        </div>
      </nav>
    </header>
    <?php if (isset($_SESSION['msg'])) { ?>
      <div class="container mt-3"><div class="alert alert-<?= $_SESSION['msg'][1] ?> mb-0"><?= htmlspecialchars($_SESSION['msg'][0]) ?></div></div>
    <?php unset($_SESSION['msg']); } ?>
<?php
include 'db.php';
$title = 'Venue Registration';
include 'includes/header.php';
?>
    <section class="container py-5" style="max-width: 640px">
      <p class="mono label">Venue registration</p><h1 class="big mb-4">List your courts.</h1>
      <form action="register.php" method="post" class="row g-3"><input type="hidden" name="role" value="manager">
        <div class="col-md-6"><label class="form-label">Manager name</label><input class="form-control" name="name"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email"></div>
        <div class="col-md-6"><label class="form-label">Password</label><input class="form-control" type="password" name="password"></div>
        <div class="col-md-6"><label class="form-label">Venue name</label><input class="form-control" name="venue"></div>
        <div class="col-12"><label class="form-label">Venue location</label><input class="form-control" name="location"></div>
        <div class="col-12"><button type="submit" class="btn-solid">Register venue <span class="arrow">&rarr;</span></button></div>
      </form>
    </section>
<?php include 'includes/footer.php'; ?>

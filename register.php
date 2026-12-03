<?php
include 'db.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = $_POST['role'];
    if ($role != 'manager')
        $role = 'player';
    if ($role == 'manager')
        $back = 'register-venue.php';
    else
        $back = 'register.php';

    $name = str_replace("'", "''", $_POST['name']);
    $email = str_replace("'", "''", $_POST['email']);
    $password = $_POST['password'];

    if ($name == '' || $email == '' || strlen($password) < 6) {
        $_SESSION['msg'] = array('Fill in all fields. The password needs 6 characters or more.', 'danger');
        header("Location: $back");
        exit;
    }

    $check = sqlsrv_query($connect, "SELECT id FROM USERS WHERE email='$email'");
    $exists = sqlsrv_fetch_array($check);
    if ($exists) {
        $_SESSION['msg'] = array('That email is already registered.', 'danger');
        header("Location: $back");
        exit;
    }

    // Save the avatar photo, like the ID card upload in class
    $avatar = '';
    if ($role == 'player' && $_FILES['avatar']['name'] != '') {
        $destination = 'uploads/avatars/';
        $filename = basename($_FILES['avatar']['name']);
        $targetfilepath = $destination . time() . '_' . $filename;
        $allowfile = array('jpg', 'jpeg', 'png', 'gif');
        $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);
        if (in_array(strtolower($filetype), $allowfile)) {
            move_uploaded_file($_FILES['avatar']['tmp_name'], $targetfilepath);
            $avatar = str_replace("'", "''", $targetfilepath);
        } else {
            $_SESSION['msg'] = array('The avatar must be a jpg, jpeg, png, or gif image.', 'danger');
            header("Location: $back");
            exit;
        }
    }

    $hash = str_replace("'", "''", $password);

    if ($role == 'player') {
        $sports = str_replace("'", "''", $_POST['sports']);
        $skill = str_replace("'", "''", $_POST['skill']);
        $sql = "INSERT INTO USERS (name, email, password, role, avatar, sports, skill)
                VALUES ('$name', '$email', '$hash', 'player', '$avatar', '$sports', '$skill')";
        $result = sqlsrv_query($connect, $sql);
        if ($result === false)
            die(print_r(sqlsrv_errors(), true));
    } else {
        $venue = str_replace("'", "''", $_POST['venue']);
        $location = str_replace("'", "''", $_POST['location']);
        $sql = "INSERT INTO USERS (name, email, password, role, avatar, sports, skill) VALUES ('$name', '$email', '$hash', 'manager', '', '', '')";
        $result = sqlsrv_query($connect, $sql);
        if ($result === false)
            die(print_r(sqlsrv_errors(), true));

        $idresult = sqlsrv_query($connect, "SELECT MAX(id) AS USERID FROM USERS");
        $idarray = sqlsrv_fetch_array($idresult);
        $userid = $idarray['USERID'];

        $sql2 = "INSERT INTO VENUES (owner_id, name, location) VALUES ($userid, '$venue', '$location')";
        $result2 = sqlsrv_query($connect, $sql2);
        if ($result2 === false)
            die(print_r(sqlsrv_errors(), true));
    }

    $_SESSION['msg'] = array('Account created. Please log in.', 'success');
    header('Location: login.php');
    exit;
}
$title = 'Register';
include 'includes/header.php';
?>
    <section class="container py-5" style="max-width: 640px">
      <p class="mono label">Register as player</p><h1 class="big mb-4">Join the game.</h1>
      <form action="register.php" method="post" enctype="multipart/form-data" class="row g-3"><input type="hidden" name="role" value="player">
        <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email"></div>
        <div class="col-md-6"><label class="form-label">Password</label><input class="form-control" type="password" name="password"></div>
        <div class="col-md-6"><label class="form-label">Avatar photo</label><input class="form-control" type="file" name="avatar" accept="image/*" onchange="previewAvatar(this)"><img id="avatarPreview" class="mt-2" alt="Avatar preview" hidden style="width: 80px; height: 80px; object-fit: cover; border-radius: 50%; border: 1px solid var(--night)"></div>
        <div class="col-md-6"><label class="form-label">Preferred sports</label><input class="form-control" name="sports" value="Pickleball"></div>
        <div class="col-md-6"><label class="form-label">Skill level</label><select class="form-select" name="skill"><option>Beginner</option><option>Intermediate</option><option>Advanced</option></select></div>
        <div class="col-12"><button type="submit" class="btn-solid">Create account <span class="arrow">&rarr;</span></button> <a class="btn-line" href="register-venue.php">Venue registration <span class="arrow">&rarr;</span></a></div>
      </form>
    </section>
<?php include 'includes/footer.php'; ?>

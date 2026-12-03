<?php
include 'db.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = str_replace("'", "''", $_POST['email']);
    $result = sqlsrv_query($connect, "SELECT * FROM USERS WHERE email='$email'");
    $found = sqlsrv_fetch_array($result);

   if ($found && $_POST['password'] == $found['password']) {
        $_SESSION['user'] = array(
            'id' => $found['id'],
            'name' => $found['name'],
            'role' => $found['role'],
            'avatar' => $found['avatar']
        );
        if ($found['role'] == 'manager')
            header('Location: manager.php');
        else
            header('Location: dashboard.php');
        exit;
    }
    $_SESSION['msg'] = array('Wrong email or password.', 'danger');
}
$title = 'Login';
include 'includes/header.php';
?>
    <section class="container py-5" style="max-width: 560px">
      <p class="mono label">Login</p><h1 class="big mb-4">Welcome back.</h1>
      <form action="login.php" method="post">
        <label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email">
        <label class="form-label">Password</label><input class="form-control mb-4" type="password" name="password">
        <button type="submit" class="btn-solid">Login <span class="arrow">&rarr;</span></button>
        <a class="btn-line" href="register.php">Register as player <span class="arrow">&rarr;</span></a>
      </form>
    </section>
<?php include 'includes/footer.php'; ?>

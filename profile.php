<?php
include 'db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'player' || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: dashboard.php');
    exit;
}
$userid = (int)$_SESSION['user']['id'];

$name = trim($_POST['name']);
$sports = trim($_POST['sports']);
$skill = $_POST['skill'];
if (!in_array($skill, array('Beginner', 'Intermediate', 'Advanced')))
    $skill = 'Beginner';

if ($name == '') {
    $_SESSION['msg'] = array('Your name cannot be empty.', 'danger');
    header('Location: dashboard.php');
    exit;
}

// Save a new avatar photo only when one was chosen
$avatar = '';
if (isset($_FILES['avatar']) && $_FILES['avatar']['name'] != '') {
    $destination = 'uploads/avatars/';
    $filename = basename($_FILES['avatar']['name']);
    $targetfilepath = $destination . time() . '_' . $filename;
    $allowfile = array('jpg', 'jpeg', 'png', 'gif');
    $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);
    if (in_array(strtolower($filetype), $allowfile)) {
        move_uploaded_file($_FILES['avatar']['tmp_name'], $targetfilepath);
        $avatar = $targetfilepath;
    } else {
        $_SESSION['msg'] = array('The avatar must be a jpg, jpeg, png, or gif image.', 'danger');
        header('Location: dashboard.php');
        exit;
    }
}

if ($avatar != '') {
    $sql = "UPDATE USERS SET name = ?, sports = ?, skill = ?, avatar = ? WHERE id = ?";
    $result = sqlsrv_query($connect, $sql, array($name, $sports, $skill, $avatar, $userid));
    $_SESSION['user']['avatar'] = $avatar;
} else {
    $sql = "UPDATE USERS SET name = ?, sports = ?, skill = ? WHERE id = ?";
    $result = sqlsrv_query($connect, $sql, array($name, $sports, $skill, $userid));
}
if ($result === false)
    die(print_r(sqlsrv_errors(), true));

$_SESSION['user']['name'] = $name;
$_SESSION['msg'] = array('Profile saved.', 'success');
header('Location: dashboard.php');
exit;
?>

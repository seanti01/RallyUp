<?php
// Run this file once in the browser to add sample venues, courts, and open plays.
include 'db.php';

$check = sqlsrv_query($connect, "SELECT id FROM VENUES");
$exists = sqlsrv_fetch_array($check);
if ($exists)
    die('The sample data is already added.');

// name, email, location, photo, price per hour
$venues = array(
    array('Pickle RSV', 'rsv@rallyup.com', 'Silang, Cavite', 'https://lh3.googleusercontent.com/gps-cs-s/ANWiy9TBKy0aTmAAQ6Z_4UExOFtcK7QSZ_vxS6D1T4Afrt0XM9nx1snNME8EFoheiDUVenHpdWzEG7ggFq7pytqJMVTf_PI55tTL527Jr7UREYPDyIsM8_RKx7A_5h9MicMFbVgjHvXBbzIBICWX=s1360-w1360-h1020-rw', 500),
    array('Caishen Skydeck Pickleball', 'caishen@rallyup.com', 'Silang, Cavite', 'https://lh3.googleusercontent.com/gps-cs-s/ANWiy9R1Q6g2XTglHaNKpjnuwbwmAhRiVi6Bvfuzs86LhLVVcOnF_qfXsTyOApqK8Hw88CEVH4qgHGAiWsm3hVGYcyl3FrcHwbF_T-_4TNCMlOX8cMxmXgG_ApbF0wp5ZC7ZkViKwfyP08Zh0mbr=s1360-w1360-h1020-rw', 450),
    array('Pickle Project', 'project@rallyup.com', 'Silang, Cavite', 'https://media.self.com/photos/648a027d2ce966b1da9a1611/4:3/w_2560%2Cc_limit/pickleball.jpeg', 400)
);
$password = password_hash('manager123', PASSWORD_DEFAULT);
$venueid = array();
$courtid = array();

for ($i = 0; $i < count($venues); $i++) {
    $v = $venues[$i];

    $sql = "INSERT INTO USERS (name, email, password, role, avatar, sports, skill) VALUES ('$v[0] Manager', '$v[1]', '$password', 'manager', '', '', '')";
    $result = sqlsrv_query($connect, $sql);
    if ($result === false)
        die(print_r(sqlsrv_errors(), true));
    $idresult = sqlsrv_query($connect, "SELECT MAX(id) AS NEWID FROM USERS");
    $idarray = sqlsrv_fetch_array($idresult);
    $owner = $idarray['NEWID'];

    $sql = "INSERT INTO VENUES (owner_id, name, location, photo) VALUES ($owner, '$v[0]', '$v[2]', '$v[3]')";
    $result = sqlsrv_query($connect, $sql);
    if ($result === false)
        die(print_r(sqlsrv_errors(), true));
    $idresult = sqlsrv_query($connect, "SELECT MAX(id) AS NEWID FROM VENUES");
    $idarray = sqlsrv_fetch_array($idresult);
    $venueid[$i] = $idarray['NEWID'];

    $sql = "INSERT INTO COURTS (venue_id, name, price) VALUES ($venueid[$i], 'Court 1', $v[4])";
    $result = sqlsrv_query($connect, $sql);
    if ($result === false)
        die(print_r(sqlsrv_errors(), true));
    $idresult = sqlsrv_query($connect, "SELECT MAX(id) AS NEWID FROM COURTS");
    $idarray = sqlsrv_fetch_array($idresult);
    $courtid[$i] = $idarray['NEWID'];
}

// venue number, title, level, days from today, start, end, slots, price
$plays = array(
    array(0, 'Morning Dink Session', 'Beginner', 1, '08:00', '10:30', 10, 200),
    array(1, 'Sunset Rally', 'Intermediate', 1, '17:00', '19:00', 10, 150),
    array(1, 'Skydeck Night Play', 'Advanced', 2, '20:00', '22:00', 8, 180),
    array(2, 'Weekend Warriors', 'Intermediate', 2, '07:00', '12:00', 12, 250)
);
for ($i = 0; $i < count($plays); $i++) {
    $p = $plays[$i];
    $date = date('Y-m-d', strtotime("+$p[3] day"));
    $vid = $venueid[$p[0]];
    $cid = $courtid[$p[0]];
    $sql = "INSERT INTO OPEN_PLAYS (venue_id, court_id, title, [level], play_date, start_time, end_time, slots_total, price)
            VALUES ($vid, $cid, '$p[1]', '$p[2]', '$date', '$p[4]', '$p[5]', $p[6], $p[7])";
    $result = sqlsrv_query($connect, $sql);
    if ($result === false)
        die(print_r(sqlsrv_errors(), true));
}
echo 'Sample data added. Manager logins: rsv@rallyup.com, caishen@rallyup.com, project@rallyup.com. Password: manager123';
?>

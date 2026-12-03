<?php
// Connection to SQL Server. Change the server name to match your computer.
session_start();

$serverName = 'MSI\SQLEXPRESS';
$connectionOptions = [
    "Database" => "RALLYUP",
    "Uid" => "",
    "PWD" => ""
];

$connect = sqlsrv_connect($serverName, $connectionOptions);
if ($connect == false)
    die(print_r(sqlsrv_errors(), true));
?>

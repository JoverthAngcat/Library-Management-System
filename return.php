<?php
session_start();
include("db.php");

date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user']) || $_SESSION['role'] != "student") {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];

$getUser = mysqli_query($conn, "
    SELECT id 
    FROM students 
    WHERE tc_no='$user'
");

$u = mysqli_fetch_assoc($getUser);
$student_id = $u['id'];

if (!isset($_GET['borrow_id'])) {
    header("Location: student_dashboard.php?tab=mybooks");
    exit();
}

$borrow_id = intval($_GET['borrow_id']);

$getBorrow = mysqli_query($conn,"
    SELECT accession_no, status
    FROM borrow
    WHERE id=$borrow_id
    AND student_id=$student_id
");

if(mysqli_num_rows($getBorrow) > 0){

    $b = mysqli_fetch_assoc($getBorrow);

    if($b['status'] == "Approved"){

        mysqli_query($conn,"
            UPDATE borrow
            SET 
                status='Return Pending',
                lib_seen=0,
                notif_type='Return'
            WHERE id=$borrow_id
            AND student_id=$student_id
        ");
    }
}

header("Location: student_dashboard.php?tab=mybooks");
exit();
?>
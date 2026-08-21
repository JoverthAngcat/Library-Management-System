<?php
session_start();
include("db.php");

date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user']) || $_SESSION['role'] != "student") {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];

$getUser = mysqli_query($conn, "SELECT id FROM students WHERE tc_no='$user'");
$u = mysqli_fetch_assoc($getUser);
$student_id = $u['id'];

$isbn = $_GET['isbn'] ?? '';

if ($isbn == '') {
    header("Location: student_dashboard.php?tab=borrow");
    exit();
}

$copyQuery = mysqli_query($conn, "
    SELECT accession_no 
    FROM book_copies 
    WHERE isbn='$isbn' 
    AND status='Available'
    ORDER BY accession_no ASC
    LIMIT 1
");

if (mysqli_num_rows($copyQuery) > 0) {

    $copy = mysqli_fetch_assoc($copyQuery);
    $accession_no = $copy['accession_no'];

    mysqli_query($conn, "
        INSERT INTO borrow(student_id, accession_no, status, date_borrowed)
        VALUES('$student_id', '$accession_no', 'Pending', NOW())
    ");

}

header("Location: student_dashboard.php?tab=borrow");
exit();
?>
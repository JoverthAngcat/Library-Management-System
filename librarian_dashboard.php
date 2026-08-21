<?php
session_start();
include("db.php");

date_default_timezone_set('Asia/Manila');
function generateAccessionNo($conn) {

    $year = date("Y");
    $prefix = "BK-" . $year . "-";

    $sql = "SELECT accession_no 
            FROM book_copies 
            WHERE accession_no LIKE '$prefix%' 
            ORDER BY accession_no DESC 
            LIMIT 1";

    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) > 0){
        $row = mysqli_fetch_assoc($result);

        $lastNumber = (int) substr($row['accession_no'], -4);
        $newNumber = str_pad($lastNumber + 1, 4, "0", STR_PAD_LEFT);

    } else {
        $newNumber = "0001";
    }

    return $prefix . $newNumber;
}

if (!isset($_SESSION['lib_notif_last_seen'])) {
    $_SESSION['lib_notif_last_seen'] = date("Y-m-d H:i:s");
}

if (!isset($_SESSION['librarian_id'])) {
    header("Location: index.php");
    exit();
}

$librarian_id = $_SESSION['librarian_id'];

$getLib = mysqli_query($conn, "
    SELECT username 
    FROM librarians 
    WHERE id='$librarian_id'
");

$lib = mysqli_fetch_assoc($getLib);
$librarian_name = strtoupper($lib['username']);

if(isset($_POST['add_book'])){

    $isbn = trim($_POST['add_isbn']);
    $title = trim($_POST['add_title']);
    $author = trim($_POST['add_author']);
    $total = intval($_POST['add_total']);

    if($isbn == '' || $title == '' || $author == '' || $total <= 0){
        echo "<script>alert('Please complete all fields');</script>";
    } else {

        mysqli_query($conn,"
            INSERT INTO books(isbn, title, author, total_copies)
            VALUES('$isbn','$title','$author','$total')
        ");

        for($i = 0; $i < $total; $i++){

            $accession_no = generateAccessionNo($conn);

            mysqli_query($conn,"
                INSERT INTO book_copies(accession_no, isbn, status)
                VALUES('$accession_no', '$isbn', 'Available')
            ");
        }
    }
}

if(isset($_POST['update_book'])){

    $isbn = $_POST['book_id'];
    $title = $_POST['title'];
    $author = $_POST['author'];
    $new_total = intval($_POST['total']);

    mysqli_query($conn,"
        UPDATE books 
        SET title='$title', author='$author'
        WHERE isbn='$isbn'
    ");

    $res = mysqli_query($conn,"
        SELECT COUNT(*) as cnt 
        FROM book_copies 
        WHERE isbn='$isbn'
    ");
    $row = mysqli_fetch_assoc($res);
    $current = $row['cnt'];

    if($new_total > $current){
        $add = $new_total - $current;

        for($i=0; $i<$add; $i++){

            $accession_no = generateAccessionNo($conn);

            mysqli_query($conn,"
                INSERT INTO book_copies(accession_no, isbn, status)
                VALUES('$accession_no', '$isbn', 'Available')
            ");
        }
    }

    if($new_total < $current){
        $remove = $current - $new_total;

        mysqli_query($conn,"
            DELETE FROM book_copies 
            WHERE isbn='$isbn' AND status='Available'
            LIMIT $remove
        ");
    }
}

if(isset($_GET['delete_book'])){
    $isbn = $_GET['delete_book'];

    mysqli_query($conn,"DELETE FROM books WHERE isbn='$isbn'");

    header("Location: librarian_dashboard.php?tab=edit");
    exit();
}

if(isset($_GET['approve_group'])){

    $accession_no = $_GET['accession_no'];
    $student_id = intval($_GET['student_id']);

    mysqli_query($conn,"
        UPDATE borrow 
        SET status='Approved', 
            date_approved=NOW(),
            student_seen = 0
        WHERE accession_no='$accession_no' 
        AND student_id=$student_id 
        AND status='Pending'
    ");

    mysqli_query($conn,"
        UPDATE book_copies 
        SET status='Borrowed'
        WHERE accession_no='$accession_no'
    ");

    header("Location: librarian_dashboard.php?tab=records");
    exit();
}

if(isset($_GET['decline_group'])){

    $accession_no = $_GET['accession_no'];
    $student_id = intval($_GET['student_id']);

    mysqli_query($conn,"
        UPDATE book_copies 
        SET status='Available'
        WHERE accession_no='$accession_no'
    ");

    mysqli_query($conn,"
        UPDATE borrow 
        SET status='Rejected', 
            date_approved=NOW(),
            student_seen = 0
        WHERE accession_no='$accession_no' 
        AND student_id=$student_id 
        AND status='Pending'
    ");

    header("Location: librarian_dashboard.php?tab=records");
    exit();
}

if(isset($_GET['confirm_return'])){

    $accession_no = $_GET['accession_no'];
    $student_id = intval($_GET['student_id']);

    mysqli_query($conn,"
        UPDATE borrow
        SET 
            status='Returned',
            date_returned=NOW(),
            student_seen=0
        WHERE accession_no='$accession_no'
        AND student_id=$student_id
        AND status='Return Pending'
    ");

    mysqli_query($conn,"
        UPDATE book_copies
        SET status='Available'
        WHERE accession_no='$accession_no'
    ");

    header("Location: librarian_dashboard.php?tab=records");
    exit();
}

if(isset($_GET['delete_group'])){

    $accession_no = $_GET['accession_no'];
    $student_id = intval($_GET['student_id']);

    mysqli_query($conn,"
        DELETE FROM borrow 
        WHERE accession_no='$accession_no' 
        AND student_id=$student_id 
        AND status='Rejected'
    ");

    header("Location: librarian_dashboard.php?tab=records");
    exit();
}

$notif_query = mysqli_query($conn,"
SELECT COUNT(*) as total
FROM borrow
WHERE lib_seen = 0
AND status IN ('Pending','Return Pending')
");

$data = mysqli_fetch_assoc($notif_query);
$notif_count = $data['total'];

$tab = isset($_GET['tab']) ? $_GET['tab'] : "home";

if ($tab == "Notifications") {
    mysqli_query($conn,"
        UPDATE borrow 
        SET lib_seen = 1 
        WHERE lib_seen = 0
        AND status IN ('Pending','Approved','Return Pending')
    ");
}

$last_seen = isset($_SESSION['lib_notif_last_seen']) 
    ? $_SESSION['lib_notif_last_seen'] 
    : '1970-01-01 00:00:00';

$search_name = isset($_GET['search_name']) ? $_GET['search_name'] : "";
?>

<!DOCTYPE html>
<html>
<head>
<title>Librarian Dashboard</title>

<style>
body { margin:0; font-family: Arial; }

.header {
    background:#4CAF50;
    color:white;
    text-align:center;
    padding:15px;
}

.sidebar {
    width:200px;
    height:500vh;
    background:#333;
    float:left;
    padding-top:20px;
}

.sidebar a {
    display:block;
    color:white;
    padding:12px;
    text-decoration:none;
    position:relative;
}

.sidebar a:hover { background:#575757; }

.notif-icon {
    position:relative;
    display:inline-block;
}

.badge {
    position:absolute;top:-6px;
    left:18px;
    background:red;
    color:white;
    font-size:12px;
    font-weight:bold;
    padding:2px 4px;
    border-radius:4px;
    min-width:10px;
    text-align:center;
    line-height:16px;
}

.content {
    margin-left:220px;
    padding:20px;
}

.box {
    background:#f2f2f2;
    padding:20px;
    border-radius:10px;
    margin-bottom:15px;
}

.section { display:none; }
.section.active { display:block; }

table {
    width:100%;
    margin-left:-17px;
    margin-right:5x;
    border-collapse:collapse;
    background:white;
}

th {
    border:1px solid #ddd;
    padding:8px;
    text-align:center;
}

td {
    border:1px solid #ddd;
    padding:8px;
}

.left-text { text-align:left; }

.manage-input {
    width:18%;
    padding:8px;
    margin:5px;          
    border-radius:5px;
    display:inline-block;
}

.manage-input.short {
    width:8%;           
}

.manage-input[name="add_quantity"] { width:8%; }

.edit-input {
    padding:8px;
    margin:-3px;
    border-radius:5px;
}

.edit-input[name="title"],
.edit-input[name="author"] { width:95%; }

.edit-input[name="quantity"] { width:60px; }

.approved { color:green; font-weight:bold; }
.declined { color:red; font-weight:bold; }

.trash {
    margin-left:5px;
    color:black;
    text-decoration:none;
    font-weight:bold;
}

button {
    padding:8px 20px;
    background:green;
    color:white;
    border:none;
    border-radius:6px;
}

.record-btn{
    display:inline-block;
    width:95px;
    text-align:center;
    padding:8px 0;
    border-radius:5px;
    text-decoration:none;
    color:white;
    box-sizing:border-box;
    margin:2px;
}

.record-approve{
    background:green;
}

.record-decline{
    background:red;
}

.return-btn{
    display:inline-block;
    width:140px;
    text-align:center;
    padding:8px 10px;
    border-radius:5px;
    text-decoration:none;
    color:white;
    background:green;
    box-sizing:border-box;
    margin:2px;
}

.action-buttons{
    display:flex;
    justify-content:center;
    align-items:center;
    gap:5px;
    flex-wrap:wrap;
}

.manage-action{
    text-align:center;
    white-space:nowrap;
}

.manage-btn{
    display:inline-block;
    width:80px;
    text-align:center;
    padding:8px 0;
    border:none;
    border-radius:5px;
    color:white;
    text-decoration:none;
    cursor:pointer;
    box-sizing:border-box;
}

.update-btn{
    background:green;
}

.delete-btn{
    background:red;
}

.search-box {
    margin:10px 0 20px 40px;
}

.search-box input {
    padding:10px;
    width:250px;
    border:1px solid #ccc;
    border-radius:6px;
}

.search-box button {
    padding:10px 15px;
    margin-left:5px;
    background:green;
    color:white;
    border:none;
    border-radius:6px;
    cursor:pointer;
}

.icon{
    display:inline-block;
    filter: hue-rotate(190deg) saturate(5);
}

</style>
</head>

<body>

<?php if($tab=="home"){ ?>
<div class="header">
    <h2>WELCOME, <?php echo $librarian_name; ?>!</h2>
</div>
<?php } ?>

<div class="sidebar">
    <a href="?tab=home"><span class="icon">🏠</span> Home</a>
    <a href="?tab=Notifications">
        <span class="notif-icon">
            <span class="icon">🔔</span>
            <?php if($notif_count > 0){ ?>
            <span class="badge"><?php echo $notif_count; ?></span>
            <?php } ?>
        </span>
        Notifications
    </a>
    <a href="?tab=edit"><span class="icon">📖</span> Manage Books</a>
    <a href="?tab=books"><span class="icon">📚</span> List of Books</a>
    <a href="?tab=records"><span class="icon">📄</span> Records</a>
    <a href="?tab=borrowing_history"><span class="icon">📜</span> Borrowing History</a>
    <a href="logout.php"><span class="icon">⏻</span> Logout</a>
</div>

<div class="content">

<div class="section <?php if($tab=='home') echo 'active'; ?>">
<div class="box">
<h2>Dashboard</h2>
Manage all library activities here.
</div>
</div>

<div class="section <?php if($tab=='home') echo 'active'; ?>">
<div class="box">
<h2>System Overview</h2>
Manage books, approve borrowing requests, and monitor all library records and transactions.
</div>
</div>

<div class="section <?php if($tab=='Notifications') echo 'active'; ?>">
<h2 style="text-align:center;">Notifications</h2>

<table>
<tr>
<th>Date & Time</th>
<th>Message</th>
</tr>

<?php
$notif_list = mysqli_query($conn,"
SELECT 
    CONCAT(s.first_name, ' ', s.middle_name, ' ', s.last_name) AS fullname,
    bk.title,
    b.status,
    b.date_borrowed,
    b.date_approved,
    b.date_returned
FROM borrow b
JOIN students s ON b.student_id = s.id
JOIN book_copies bc ON b.accession_no = bc.accession_no
JOIN books bk ON bc.isbn = bk.isbn
WHERE b.status IN ('Pending','Approved','Return Pending','Returned')
ORDER BY b.id DESC
LIMIT 30
");

while($n = mysqli_fetch_assoc($notif_list)) {

    $date = ""; $msg = ""; $color = "";

    if ($n['status'] == "Pending") {
        $date = $n['date_borrowed'];
        $msg = $n['fullname'] . " would like to borrow the book (" . $n['title'] . ").";
        $color = "green";
    }

    elseif ($n['status'] == "Approved") {
        $date = $n['date_approved'] ? $n['date_approved'] : $n['date_borrowed'];
        $msg = $n['fullname'] . " has borrowed the book (" . $n['title'] . ").";
        $color = "green";
    }

    elseif ($n['status'] == "Return Pending") {
    $date = $n['date_borrowed'];
    $msg = $n['fullname'] . " wants to return the book (" . $n['title'] . ").";
    $color = "orange";
}

    elseif ($n['status'] == "Returned") {
        $date = $n['date_returned'];
        $msg = $n['fullname'] . " has returned the book (" . $n['title'] . ").";
        $color = "blue";
    }
?>
<tr>
    <td>
        <?php echo ($date) ? date("M-d-Y / h:i:s A", strtotime($date)) : "No Date"; ?>
    </td>
    <td style="color:<?php echo $color; ?>; font-weight:light;">
        <?php echo $msg; ?>
    </td>
</tr>
<?php } ?>
</table>
</div>

<div class="section <?php if($tab=='edit') echo 'active'; ?>">
<h2 style="text-align:center;">Manage Books</h2>

<form method="POST">
<input class="manage-input" type="text" name="add_isbn" placeholder="ISBN" required>
<input class="manage-input" type="text" name="add_title" placeholder="Book Title" required>
<input class="manage-input" type="text" name="add_author" placeholder="Author" required>
<input class="manage-input short" type="number" name="add_total" placeholder="Total" required>
<button name="add_book">Add Book</button>
</form>

<br>

<table>
<tr>
<th>Title</th>
<th>Author</th>
<th>Available Copies</th>
<th>Total Copies</th>
<th>Action</th>
</tr>

<?php
$books_manage = mysqli_query($conn,"
SELECT 
    bk.isbn,
    bk.title,
    bk.author,
    COUNT(bc.accession_no) AS total_copies,
    SUM(CASE WHEN bc.status='Available' THEN 1 ELSE 0 END) AS available_copies
FROM books bk
LEFT JOIN book_copies bc ON bc.isbn = bk.isbn
GROUP BY bk.isbn, bk.title, bk.author
");

while($b = mysqli_fetch_assoc($books_manage)){
?>
<tr>

<form method="POST">

<td>
<input class="edit-input" type="text" name="title"
value="<?php echo $b['title']; ?>" required>
</td>

<td>
<input class="edit-input" type="text" name="author"
value="<?php echo $b['author']; ?>" required>
</td>

<td>
<input type="number"
       name="available"
       value="<?php echo $b['available_copies']; ?>"
       style="width:60px; border-radius:5px; padding:5px;"
       disabled>
</td>

<td>
<input type="number"
       name="total"
       value="<?php echo $b['total_copies']; ?>"
       style="width:60px; border-radius:5px; padding:5px;">
</td>

<td class="manage-action">

<input type="hidden" name="book_id" value="<?php echo $b['isbn']; ?>">

<div class="action-buttons">

<button class="manage-btn update-btn" name="update_book">Update</button>

<a class="manage-btn delete-btn"
href="?tab=edit&delete_book=<?php echo $b['isbn']; ?>">Delete</a>

</div>
</td>

</form>
</tr>
<?php } ?>
</table>
</div>

<div class="section <?php if($tab=='books') echo 'active'; ?>">
<h2 style="text-align:center;">List of Books</h2>

<table>
<tr>
<th>Title</th>
<th>Author</th>
<th>Availability</th>
</tr>

<?php
$books_list = mysqli_query($conn,"
SELECT 
    bk.title,
    bk.author,
    COUNT(bc.accession_no) AS total_copies,
    SUM(CASE WHEN bc.status='Available' THEN 1 ELSE 0 END) AS available_copies
FROM books bk
LEFT JOIN book_copies bc ON bk.isbn = bc.isbn
GROUP BY bk.title, bk.author
");

while($b = mysqli_fetch_assoc($books_list)){
?>
<tr>
<td class="left-text"><?php echo $b['title']; ?></td>
<td class="left-text"><?php echo $b['author']; ?></td>
<td>
<?php echo $b['available_copies']; ?> / <?php echo $b['total_copies']; ?></td>
</tr>
<?php } ?>

</table>
</div>

<div class="section <?php if($tab=='records') echo 'active'; ?>">
<h2 style="text-align:center;">Records</h2>

<table>
<tr>
<th>Name</th>
<th>TC No.</th>
<th>Book</th>
<th>Quantity</th>
<th>Date Borrowed</th>
<th>Return Date</th>
<th>Action</th>
</tr>

<?php

$records_list = mysqli_query($conn,"
SELECT
    MIN(b.id) AS record_id,
    s.id AS student_id,
    MAX(bc.accession_no) AS accession_no,
    CONCAT(s.first_name,' ',s.middle_name,' ',s.last_name) AS fullname,
    s.tc_no,
    bk.isbn,
    bk.title,
    COUNT(b.id) AS quantity,
    MIN(b.date_borrowed) AS date_borrowed,
    MAX(b.date_returned) AS date_returned,
    MAX(b.status='Pending') AS pending_count,
    MAX(b.status='Approved') AS approved_count,
    MAX(b.status='Rejected') AS rejected_count,
    MAX(b.status='Return Pending') AS return_pending_count
FROM borrow b
JOIN students s ON b.student_id = s.id
JOIN book_copies bc ON b.accession_no = bc.accession_no
JOIN books bk ON bc.isbn = bk.isbn
WHERE b.status IN ('Pending','Approved','Rejected','Return Pending')
GROUP BY b.student_id, bk.isbn,
    DATE_FORMAT(b.date_borrowed, 'Y-m-d H:i:s'),
    DATE_FORMAT(
        IFNULL(b.date_returned,b.date_borrowed), 'Y-m-d H:i:s'),
    b.status
ORDER BY MIN(b.date_borrowed) DESC
");

while($r = mysqli_fetch_assoc($records_list)){
$return = "-";

if(
    $r['approved_count'] > 0 &&
    $r['date_borrowed']
){
    $return = date(
        "F d, Y",
        strtotime($r['date_borrowed']." +7 days")
    );
}
?>

<tr>
<td>
<?php echo htmlspecialchars($r['fullname']); ?>
</td>

<td>
<?php echo htmlspecialchars($r['tc_no']); ?>
</td>

<td class="left-text">
<?php echo htmlspecialchars($r['title']); ?>
</td>

<td class="center">
<?php echo $r['quantity']; ?>
</td>

<td class="center">
<?php echo ($r['date_borrowed'])
? date("F d, Y / h:i A", strtotime($r['date_borrowed'])): "-";?></td>

<td class="center">
<?php echo $return; ?>
</td>

<td class="manage-action">
<div class="action-buttons">

<?php if($r['pending_count'] > 0){ ?>

<a class="record-btn record-approve"
href="?tab=records&approve_group=1&accession_no=<?php echo urlencode($r['accession_no']); 
?>&student_id=<?php echo $r['student_id']; 
?>">Approve</a>

<a class="record-btn record-decline"
href="?tab=records&decline_group=1&accession_no=<?php echo urlencode($r['accession_no']); 
?>&student_id=<?php echo $r['student_id']; 
?>">Decline</a>

<?php } elseif($r['rejected_count'] > 0){ ?>
<span class="declined">Declined</span>

<a class="trash"
href="?tab=records&delete_group=1&accession_no=<?php echo urlencode($r['accession_no']); 
?>&student_id=<?php echo $r['student_id']; 
?>">🗑</a>

<?php } elseif($r['return_pending_count'] > 0){ ?>

<a class="return-btn"
href="?tab=records&confirm_return=1&accession_no=<?php echo urlencode($r['accession_no']); 
?>&student_id=<?php echo $r['student_id']; 
?>">Confirm Return</a>

<?php } elseif($r['approved_count'] > 0){ ?>

<span class="approved">Approved</span>

<?php } else { ?>
<span>-</span>
<?php } ?>
</div>
</td>
</tr>

<?php } ?>
</table>

</div>
<div class="section <?php if($tab=='borrowing_history') echo 'active'; ?>">
<h2 style="text-align:center;">Borrowing History</h2>

<form method="GET" class="search-box">
<input type="hidden" name="tab" value="borrowing_history">
<input type="text" name="search_name" placeholder="Search Student's Name" value="<?php echo $search_name; ?>">
<button type="submit">Search</button>
</form>

<table>
<tr>
<th>Name</th>
<th>TC No</th>
<th>Book Title</th>
<th>Quantity</th>
<th>Date Borrowed</th>
<th>Date Returned</th>
</tr>

<?php
$where = "";
if($search_name != ""){
    $s = mysqli_real_escape_string($conn,$search_name);
    $where = "WHERE CONCAT(s.first_name, ' ', s.middle_name, ' ', s.last_name) LIKE '%$s%'";
}

$history = mysqli_query($conn,"
SELECT 
    CONCAT(s.first_name, ' ', s.middle_name, ' ', s.last_name) AS fullname,
    s.tc_no,
    bk.title,
    COUNT(b.id) AS quantity,
    MIN(b.date_borrowed) AS date_borrowed,
    MAX(b.date_returned) AS date_returned
FROM borrow b
JOIN students s ON b.student_id = s.id
JOIN book_copies bc ON b.accession_no = bc.accession_no
JOIN books bk ON bc.isbn = bk.isbn
$where
GROUP BY b.student_id, bk.isbn, DATE(b.date_borrowed),
    DATE(
        CASE 
            WHEN b.date_returned IS NULL 
            THEN b.date_borrowed
            ELSE b.date_returned
        END
    )
ORDER BY MIN(b.date_borrowed) DESC
");

while($h = mysqli_fetch_assoc($history)){
?>
<tr>
<td><?php echo $h['fullname']; ?></td>
<td><?php echo $h['tc_no']; ?></td>
<td><?php echo $h['title']; ?></td>
<td><?php echo $h['quantity']; ?></td>
<td>
<?php 
echo ($h['date_borrowed']) 
? date("F d, Y / h:i A", strtotime($h['date_borrowed'])): "-";?></td>
<td>
<?php 
echo ($h['date_returned']) 
? date("F d, Y / h:i A", strtotime($h['date_returned'])) : "Not Returned";?></td>
</tr>
<?php } ?>
</table>
</div>
</div>
</body>
</html>
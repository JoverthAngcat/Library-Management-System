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
SELECT * FROM students WHERE tc_no='$user'
");

if (!$getUser || mysqli_num_rows($getUser) == 0) {
    session_destroy();
    header("Location: index.php");
    exit();
}

$u = mysqli_fetch_assoc($getUser);
$student_id = $u['id'];

$tab = isset($_GET['tab']) ? $_GET['tab'] : "home";

if ($tab == "Notifications") {
    mysqli_query($conn,"
        UPDATE borrow 
        SET student_seen = 1 
        WHERE student_id = $student_id
        AND status IN ('Approved','Rejected','Returned')
    ");
}

$last_seen = isset($_SESSION['notif_last_seen']) 
    ? $_SESSION['notif_last_seen'] 
    : '1970-01-01 00:00:00';

$notif_count_query = mysqli_query($conn,"
SELECT COUNT(*) as total
FROM borrow
WHERE student_id = $student_id
AND student_seen = 0
AND status IN ('Approved','Rejected','Returned')
");

$notif_data = mysqli_fetch_assoc($notif_count_query);
$notif_count = $notif_data['total'];

$fullname = $u['first_name'] . " " . $u['middle_name'] . " " . $u['last_name'];

$tab = isset($_GET['tab']) ? $_GET['tab'] : "home";
?>

<!DOCTYPE html>
<html>
<head>
<title>Student Dashboard</title>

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
    height:100vh;
    background:#333;
    float:left;
    padding-top:20px;
}

.sidebar a {
    display:block;
    color:white;
    padding:12px;
    text-decoration:none;
}

.sidebar a:hover { background:#575757; }

.content {
    margin-left:200px;
    padding:20px;
}

.section { display:none; }
.section.active { display:block; }

.box {
    background:#f2f2f2;
    padding:20px;
    border-radius:10px;
    margin-bottom:15px;
}

table {
    width:100%;
    border-collapse:collapse;
    background:white;
}

th, td {
    border:1px solid #ddd;
    padding:10px;
}

.center { text-align:center; }

.btn {
    background:green;
    color:white;
    padding:5px 10px;
    text-decoration:none;
    border-radius:5px;
}

.search-box {
    margin-bottom: 10px;
    position: relative;
}

.search-box input {
    width: 30%;
    border-radius: 10px;
    padding: 10px;
}

.suggestions {
    position: absolute;
    background: white;
    border: 1px solid #ccc;
    width: 100%;
    max-height: 150px;
    overflow-y: auto;
    display: none;
    z-index: 10;
}

.suggestions div {
    padding: 8px;
    cursor: pointer;
}

.suggestions div:hover {
    background: #f0f0f0;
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
    <h2>WELCOME, <?php echo strtoupper($fullname); ?>!</h2>
</div>
<?php } ?>

<div class="sidebar">

<a href="?tab=home">
    <span class="icon">🏠</span> Home
</a>

<a href="?tab=Notifications" style="position:relative; display:inline-block;">
    <span class="icon">🔔</span> Notifications

    <?php if($notif_count > 0){ ?>
        <span style="
            position:absolute;
            top:3px;
            left:20px;
            background:red;
            color:white;
            font-size:12px;
            font-weight:bold;
            padding:2px 1px;
            border-radius:3px;
            min-width:18px;
            text-align:center;
        ">
            <?php echo $notif_count; ?>
        </span>
    <?php } ?>
</a>

<a href="?tab=borrow">
    <span class="icon">📚</span> Borrow Books</a>
<a href="?tab=mybooks">
    <span class="icon">📖</span> My Books</a>
<a href="?tab=History">
    <span class="icon">📜</span> Borrowing History</a>
<a href="logout.php">
    <span class="icon">⏻</span> Logout</a>
</div>

<div class="content">

<div class="section <?php if($tab=='home') echo 'active'; ?>">
<div class="box">
<h2>Dashboard</h2>
You can borrow and return books here.
</div>

<div class="box">
<h2>Quick Info</h2>
View available books and manage your borrowed items.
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
    b.status,
    b.date_borrowed,
    b.date_approved,
    b.date_returned,
    bk.title
FROM borrow b
JOIN book_copies bc ON b.accession_no = bc.accession_no
JOIN books bk ON bc.isbn = bk.isbn
WHERE b.student_id = $student_id
AND b.status IN ('Approved','Rejected','Returned')
ORDER BY b.id DESC
LIMIT 20
");

while($n = mysqli_fetch_assoc($notif_list)){

    $date = ""; $msg = ""; $color = "";

    if($n['status'] == "Approved"){
        $date = $n['date_approved'] ? $n['date_approved'] : $n['date_borrowed'];
        $msg = "Your borrow request for book (".$n['title'].") was approved by the librarian.";
        $color = "green";
    }

    elseif($n['status'] == "Rejected"){
        $date = $n['date_approved'] ? $n['date_approved'] : $n['date_borrowed'];
        $msg = "Your borrow request for book (".$n['title'].") has been rejected by the librarian.";
        $color = "red";
    }

    elseif($n['status'] == "Returned"){
        $date = $n['date_returned'];
        $msg = "You returned the book (".$n['title'].") successfully.";
        $color = "blue";
    }
?>
<tr>
    <td>
        <?php echo ($date) ? date("M-d-Y / h:i:s A", strtotime($date)) : "No Date"; ?>
    </td>
    <td style="color:<?php echo $color; ?>;">
        <?php echo $msg; ?>
    </td>
</tr>
<?php
}
?>

</table>
</div>

<div class="section <?php if($tab=='borrow') echo 'active'; ?>">
<h2 style="text-align:center;">Borrow Books</h2>

<div class="search-box">
    <input type="text" id="searchInput" placeholder="Search book title...">
    <div id="suggestions" class="suggestions"></div>
</div>

<table id="bookTable">
<tr>
<th>Title</th>
<th>Author</th>
<th class="center">Available Copies</th>
<th class="center">Status</th>
<th class="center">Action</th>
</tr>

<?php
$books = mysqli_query($conn,"
SELECT 
    bk.isbn,
    bk.title,
    bk.author,
    COUNT(bc.accession_no) AS total_copies,
    SUM(CASE WHEN bc.status='Available' THEN 1 ELSE 0 END) AS available
FROM books bk
LEFT JOIN book_copies bc ON bk.isbn = bc.isbn
GROUP BY bk.isbn, bk.title, bk.author
");

while($b = mysqli_fetch_assoc($books)){
?>
<tr>
<td class="title"><?php echo htmlspecialchars($b['title']); ?></td>
<td><?php echo htmlspecialchars($b['author']); ?></td>
<td class="center"><?php echo $b['available']; ?></td>
<td class="center">
<?php echo ($b['available'] > 0) ? "Available" : "Unavailable"; ?>
</td>

<td class="center">
<?php if($b['available'] > 0){ ?>
<a class="btn" href="borrow.php?isbn=<?php echo $b['isbn']; ?>&tab=borrow">Borrow</a>
<?php } else { echo "Not Available"; } ?>
</td>

</tr>
<?php } ?>
</table>
</div>

<div id="mybooks" class="section <?php if($tab=='mybooks') echo 'active'; ?>">
<h2 style="text-align:center;">My Books</h2>

<table>
<tr>
<th>Title</th>
<th>Author</th>
<th class="center">Quantity</th>
<th class="center">Status</th>
<th class="center">Date Borrowed</th>
<th class="center">Return Date</th>
<th class="center">Action</th>
</tr>

<?php
$my = mysqli_query($conn,"
SELECT 
    bk.isbn,
    bk.title,
    bk.author,
    COUNT(b.id) AS quantity,
    MAX(b.id) AS borrow_id,
    MAX(b.date_borrowed) AS date_borrowed,
    MAX(b.date_returned) AS date_returned,
    b.status
FROM borrow b
JOIN book_copies bc ON b.accession_no = bc.accession_no
JOIN books bk ON bc.isbn = bk.isbn
WHERE b.student_id = $student_id
AND b.status IN ('Pending','Approved','Rejected','Return Pending')
GROUP BY bk.isbn, bk.title, bk.author, b.status
ORDER BY MAX(b.date_borrowed) DESC
");

if(mysqli_num_rows($my) > 0){
while($m = mysqli_fetch_assoc($my)){

$borrow = $m['date_borrowed'];
$return = "-";

if($m['status'] == "Approved" && $m['date_borrowed']){
    $return = date("F d, Y", strtotime($m['date_borrowed'] . " +7 days"));
}

if($m['status'] == "Returned" && $m['date_returned']){
    $return = date("F d, Y", strtotime($m['date_returned']));
}
?>
<tr>

<td><?php echo htmlspecialchars($m['title']); ?></td>
<td><?php echo htmlspecialchars($m['author']); ?></td>

<td class="center"><?php echo $m['quantity']; ?></td>

<td class="center">
<?php
if($m['status']=="Pending"){
    echo "<span style='color:orange;font-weight:bold;'>Pending</span>";
}elseif($m['status']=="Approved"){
    echo "<span style='color:green;font-weight:bold;'>Approved</span>";
}elseif($m['status']=="Rejected"){
    echo "<span style='color:red;font-weight:bold;'>Rejected</span>";
}elseif($m['status']=="Return Pending"){
    echo "<span style='color:orange;font-weight:bold;'>Return Pending</span>";
}elseif($m['status']=="Returned"){
    echo "<span style='color:blue;font-weight:bold;'>Returned</span>";
}
?>
</td>

<td class="center">
    <?php echo ($borrow) 
        ? date("M d, Y h:i A", strtotime($borrow)) 
        : "-"; ?>
</td>

<td class="center">
    <?php echo ($return) ? $return : "-"; ?>
</td>

<td class="center">

<?php if($m['status']=="Approved"){ ?>
    <a class="btn" href="return.php?borrow_id=<?php echo $m['borrow_id']; ?>&tab=mybooks">
        Return
    </a>

<?php } elseif($m['status']=="Return Pending"){ ?>
    <span style="color:orange;font-size:12px;font-weight:light;">
        Waiting for librarian confirmation
    </span>

<?php } elseif($m['status']=="Rejected"){ ?>
    <span style="color:red;font-size:12px;">
        Declined
    </span>

<?php } elseif($m['status']=="Returned"){ ?>
    <span style="color:blue;font-size:12px;">
        Returned
    </span>

<?php } else { ?>
    <span style="font-size:12px;color:#888;">Waiting...</span>

<?php } ?>
</td>
</tr>

<?php
}
} else {
echo "<tr><td colspan='7' class='center'>No records found</td></tr>";
}
?>

</table>
</div>

<div class="section <?php if($tab=='History') echo 'active'; ?>">
<h2 style="text-align:center;">Borrowing History</h2>

<table>
<tr>
<th>Book Title</th>
<th>Quantity</th>
<th>Date Borrowed</th>
<th>Date Returned</th>
</tr>

<?php
$history = mysqli_query($conn,"
SELECT 
    bk.title,
    COUNT(b.id) AS quantity,
    MIN(b.date_borrowed) AS date_borrowed,
    MAX(b.date_returned) AS date_returned
FROM borrow b
JOIN book_copies bc ON b.accession_no = bc.accession_no
JOIN books bk ON bc.isbn = bk.isbn
WHERE b.student_id = $student_id
AND b.status IN ('Approved','Returned')

GROUP BY 
    bk.title, DATE(b.date_borrowed), DATE(b.date_returned)

ORDER BY MAX(b.date_borrowed) DESC
");

if(mysqli_num_rows($history) > 0){

while($h = mysqli_fetch_assoc($history)){
?>
<tr>

<td>
<?php echo htmlspecialchars($h['title']); ?>
</td>

<td class="center">
<?php echo $h['quantity']; ?>
</td>

<td class="center">
<?php 
echo ($h['date_borrowed']) 
? date("F d, Y h:i A", strtotime($h['date_borrowed'])) : "-";?></td>

<td class="center">
<?php 
echo ($h['date_returned']) 
? date("F d, Y h:i A", strtotime($h['date_returned'])) : "Not Returned";?></td>
</tr>

<?php
}

} else {
    echo "<tr><td colspan='4' class='center'>No borrowing history</td></tr>";
}
?>

</table>
</div>
</div>

<script>
const searchInput = document.getElementById("searchInput");
const table = document.getElementById("bookTable");
const suggestions = document.getElementById("suggestions");

searchInput.addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = table.getElementsByTagName("tr");
    let titles = [];

    suggestions.innerHTML = "";
    suggestions.style.display = "none";

    for (let i = 1; i < rows.length; i++) {
        let title = rows[i].getElementsByClassName("title")[0].innerText.toLowerCase();

        if (title.includes(filter)) {
            rows[i].style.display = "";

            if(filter !== "" && !titles.includes(title)){
                titles.push(title);

                let div = document.createElement("div");
                div.innerText = rows[i].getElementsByClassName("title")[0].innerText;

                div.onclick = function(){
                    searchInput.value = this.innerText;
                    suggestions.style.display = "none";
                    filterTable();
                }

                suggestions.appendChild(div);
                suggestions.style.display = "block";
            }

        } else {
            rows[i].style.display = "none";
        }
    }
});

function filterTable(){
    let filter = searchInput.value.toLowerCase();
    let rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {
        let title = rows[i].getElementsByClassName("title")[0].innerText.toLowerCase();
        rows[i].style.display = title.includes(filter) ? "" : "none";
    }
}
</script>

</body>
</html>
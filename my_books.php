<div id="mybooks" class="section <?php if($tab=='mybooks') echo 'active'; ?>">

<h3>My Books</h3>

<table>
<tr>
    <th>Title</th>
    <th>Author</th>
    <th>Accession No</th>
    <th>Status</th>
    <th>Date Borrowed</th>
    <th>Return Date</th>
    <th>Action</th>
</tr>

<?php
$my = mysqli_query($conn,"
    SELECT 
        b.id as borrow_id,
        bk.title,
        bk.author,
        b.status,
        b.date_borrowed,
        b.date_returned
    FROM borrow b
    JOIN book_copies bc ON b.accession_no = bc.accession_no
    JOIN books bk ON bc.isbn = bk.isbn
    WHERE b.student_id = $student_id
    AND b.status IN ('Pending','Approved')
    ORDER BY b.date_borrowed DESC
");

if(mysqli_num_rows($my) > 0){
    while($m = mysqli_fetch_assoc($my)){

        $borrow = $m['date_borrowed'];
        $return = ($borrow) ? date('Y-m-d', strtotime($borrow . ' +7 days')) : "-";
?>

<tr>
    <td><?php echo $m['title']; ?></td>
    <td><?php echo $m['author']; ?></td>
    <td class="center"><?php echo $m['accession_no']; ?></td>

    <td class="center">
        <?php
        if ($m['status'] == "Pending") {
            echo "<span style='color:orange;font-weight:bold;'>Pending</span>";
        } elseif ($m['status'] == "Approved") {
            echo "<span style='color:green;font-weight:bold;'>Approved</span>";
        }
        ?>
    </td>

    <td class="center">
        <?php echo ($m['status'] == "Approved") ? $borrow : "-"; ?>
    </td>

    <td class="center">
        <?php echo ($m['status'] == "Approved") ? $return : "-"; ?>
    </td>

    <td class="center">
        <?php if($m['status'] == "Approved"){ ?>
            <a style="background:#007bff;color:white;padding:5px 10px;border-radius:5px;text-decoration:none;"
               href="return.php?borrow_id=<?php echo $m['borrow_id']; ?>">
               Return
            </a>
        <?php } else { ?>
            <span style="font-size:12px;color:#888;">Waiting...</span>
        <?php } ?>
    </td>

</tr>

<?php
    }
} else {
    echo "<tr><td colspan='7' class='center' style='padding:20px;'>No active borrowed books.</td></tr>";
}
?>

</table>

</div>
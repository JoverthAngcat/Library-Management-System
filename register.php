<?php
include("db.php");

$msg = "";

if(isset($_POST['register'])){

    $firstname = mysqli_real_escape_string($conn, $_POST['firstname']);
    $middlename = mysqli_real_escape_string($conn, $_POST['middlename']);
    $lastname = mysqli_real_escape_string($conn, $_POST['lastname']);
    $tc_no = mysqli_real_escape_string($conn, $_POST['tc_no']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $check = mysqli_query($conn, "
        SELECT * FROM students 
        WHERE tc_no='$tc_no'
    ");

    if(mysqli_num_rows($check) > 0){
        $msg = "Account already exists!";
    } else {

        mysqli_query($conn, "
            INSERT INTO students (first_name, middle_name, last_name, tc_no, password)
            VALUES ('$firstname','$middlename','$lastname','$tc_no','$password')
        ");

        $msg = "Registered successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Student Registration</title>

<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background: #ffffff;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

.box {
    width: 320px;
    background: #fff;
    padding: 30px;
    border-radius: 10px;
    border: 1px solid #ddd;
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
    text-align: center;
}

h2 {
    margin-bottom: 20px;
}

.field {
    position: relative;
    margin-top: 12px;
}

.input-group {
    display: flex;
    gap: 18px;
}

.input-group .field {
    flex: 1;
    min-width: 0;
}

.field input {
    width: 100%;
    padding: 12px 10px;
    border: 1px solid #ccc;
    border-radius: 6px;
    outline: none;
    font-size: 14px;
    box-sizing: border-box;
}

.field label {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #888;
    font-size: 14px;
    transition: 0.25s;
    pointer-events: none;
    background: white;
    padding: 0 6px;
}

.field input:focus + label,
.field input:not(:placeholder-shown) + label {
    top: 0;
    font-size: 12px;
    color: #000;
}

.password-box {
    position: relative;
}

.eye {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.eye svg {
    width: 100%;
    height: 100%;
    stroke: black;
    fill: none;
    stroke-width: 1.5;
}

button {
    width: 40%;
    padding: 12px;
    border-radius: 6px;
    background: green;
    color: white;
    border: none;
    margin-top: 10px;
    font-weight: bold;
    cursor: pointer;
}

.msg {
    margin-bottom: 15px;
    font-size: 14px;
}

a {
    color: blue;
    text-decoration: none;
}
</style>

</head>

<body>

<div class="box">

<h2>Registration Form</h2>

<div class="msg" style="color: <?php echo ($msg == 'Registered successfully!') ? 'green' : 'red'; ?>;">
    <?php echo $msg; ?>
</div>

<form method="POST">

<div class="input-group">

    <div class="field">
        <input type="text" name="firstname" placeholder=" " required>
        <label>First Name</label>
    </div>

    <div class="field">
        <input type="text" name="middlename" placeholder=" " required>
        <label>Middle Name</label>
    </div>

</div>

<div class="field">
    <input type="text" name="lastname" placeholder=" " required>
    <label>Last Name</label>
</div>

<div class="field">
    <input type="text" name="tc_no" placeholder=" " required>
    <label>TC No.</label>
</div>

<div class="field password-box">
    <input type="password" id="password" name="password" placeholder=" " required>
    <label>Password</label>

    <div class="eye" onclick="togglePassword()">
        <svg viewBox="0 0 24 24">
            <path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6-10-6-10-6z"/>
            <circle cx="12" cy="12" r="3"/>
            <line id="eye-slash" x1="4" y1="20" x2="20" y2="4" style="display:block;" />
        </svg>
    </div>
</div>

<button name="register">Register</button>

</form>

<p>
Already have an account? 
<a href="student_login.php">Login</a>
</p>

</div>

<script>
function togglePassword(){
    let input = document.getElementById("password");
    let slash = document.getElementById("eye-slash");

    if(input.type === "password"){
        input.type = "text";
        slash.style.display = "none";
    } else {
        input.type = "password";
        slash.style.display = "block";
    }
}
</script>

</body>
</html>
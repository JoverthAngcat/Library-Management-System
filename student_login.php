<?php
session_start();
include("db.php");

$error = "";

if (isset($_POST['login'])) {

    $tc_no = trim($_POST['tc_no']);
    $password = trim($_POST['password']);

    $sql = "SELECT * FROM students 
            WHERE tc_no='$tc_no'
            AND password='$password'
            LIMIT 1";

    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) == 1) {

        $row = mysqli_fetch_assoc($result);

        $_SESSION['student_id'] = $row['id'];

        $_SESSION['student_name'] = 
            $row['first_name'] . " " . 
            $row['middle_name'] . " " . 
            $row['last_name'];

        $_SESSION['user'] = $row['tc_no'];
        $_SESSION['role'] = "student"; 

        header("Location: student_dashboard.php");
        exit();

    } else {
        $error = "Invalid TC no or Password!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Student Login</title>

<style>
body {
    margin: 50;
    font-family: Arial;
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #f2f2f2;
}

.box {
    background: white;
    width: 300px;
    padding: 40px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    text-align: center;
}

.field {
    position: relative;
    margin-top: 15px;
}

.field input {
    width: 95%;
    padding: 14px 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
    outline: none;
    font-size: 14px;
}

.field label {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #888;
    font-size: 14px;
    transition: 0.3s;
    pointer-events: none;
    background: white;
    padding: 0 5px;
}

.field input:focus + label,
.field input:not(:placeholder-shown) + label {
    top: 0;
    font-size: 12px;
    color: #000;
}

.name-row {
    display: flex;
    gap: 30px;
}

.name-row .field {
    flex: 1;
}

.password-box {
    position: relative;
}

.eye {
    position: absolute;
    right: 1px;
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
    stroke-width: 1;
}

button {
    width: 35%;
    padding: 10px;
    margin-top: 15px;
    background: #1689ee;
    border: none;
    color: white;
    border-radius: 8px;
    cursor: pointer;
}

.error {
    color: red;
    margin-top: 10px;
}

a {
    color: #2196f3;
    text-decoration: none;
}
</style>

</head>

<body>

<div class="box">

<h2>Student Login</h2>

<?php if($error != "") echo "<div class='error'>$error</div>"; ?>

<form method="POST">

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

<button type="submit" name="login">LOGIN</button>

</form>

<p>
Don't have an account?
<a href="register.php">Sign Up</a>
</p>

<p>
<a href="index.php">Back</a>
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
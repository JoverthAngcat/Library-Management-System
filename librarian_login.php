<?php
session_start();
include("db.php");

$error = "";

if(isset($_POST['login'])){

    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];

    $query = mysqli_query($conn,"
        SELECT * FROM librarians 
        WHERE username='$username'
        LIMIT 1
    ");

    if($query && mysqli_num_rows($query) > 0){

        $row = mysqli_fetch_assoc($query);

        if($password == $row['password']){
            
            $_SESSION['librarian_id'] = $row['id'];
            $_SESSION['librarian_username'] = $row['username'];

            header("Location: librarian_dashboard.php");
            exit();

        } else {
            $error = "Invalid username or password!";
        }

    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Librarian Login</title>

<style>
body{
    font-family: Arial;
    background:#f4f6f9;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}

.box{
    width:300px;
    background:white;
    padding:25px;
    border-radius:10px;
    box-shadow:0 0 10px gray;
    text-align:center;
}

.input-group{
    display:flex;
    gap:10px; 
}

.field{
    position:relative;
    margin:12px 0;
}

.field.half{
    flex:1;
}

.field input{
    width:100%;
    padding:12px 10px;
    border-radius:10px;
    border:1px solid #ccc;
    outline:none;
    font-size:14px;
    box-sizing:border-box;
}

.field label{
    position:absolute;
    left:10px;
    top:50%;
    transform:translateY(-50%);
    color:#888;
    font-size:14px;
    transition:0.3s;
    pointer-events:none;
    background:white;
    padding:0 5px;
}

.field input:focus + label,
.field input:not(:placeholder-shown) + label{
    top:0;
    font-size:12px;
    color:#000;
}

.password-box{
    position:relative;
}

.eye {
    position: absolute;
    right: 15px;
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

button{
    width:50%;
    padding:10px;
    background:#1689ee;
    color:white;
    border:none;
    border-radius:10px;
    margin-top:10px;
}

.signup{
    margin-top:10px;
}

.signup a{
    color:blue;
    text-decoration:none;
}

.back{
    margin-top:10px;
    text-align:left;
}

.back a{
    text-decoration:underline;
    color:black;
    padding-left:5px;
}

.error{
    color:red;
}
</style>
</head>

<body>

<div class="box">

<h2>Librarian Login</h2>

<?php if($error) echo "<p class='error'>$error</p>"; ?>

<form method="POST">

<div class="field">
    <input type="text" name="username" placeholder=" " required>
    <label>Username</label>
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

<button name="login">Login</button>

</form>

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
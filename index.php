<!DOCTYPE html>
<html>
<head>
<title>Library Management System</title>

<style>
body {
    margin: 0;
    font-family: Arial;
    background: #f4f6f9;
}

.wrapper {
    height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.card {
    width: 320px;
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 0 15px rgba(0,0,0,0.2);
    text-align: center;
}

.card img {
    width: 60px;
    height: 60px;
    object-fit: contain;
}

.title {
    font-size: 20px;
    font-weight: bold;
    margin: 10px 0 75px 0; 
}

.select {
    font-size: 16px;
    font-weight: normal;
    text-align: center;
    margin-bottom: 10px;
}

.btn {
    display: block;
    padding: 12px;
    margin: 10px 0;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    color: white;
    font-size: 16px;
}

.student {
    background: #007bff;
}

.librarian {
    background: #28a745;
}

.btn:hover {
    opacity: 0.85;
}
</style>

</head>

<body>

<div class="wrapper">

    <div class="card">

        <img src="./jrmsu_logo.png" alt="JRMSU Logo">

        <div class="title">
            LIBRARY MANAGEMENT SYSTEM
        </div>

        <div class="select">
        <h3>Select User</h3>
        </div>

        <a href="student_login.php" class="btn student">
            STUDENT
        </a>

        <a href="librarian_login.php" class="btn librarian">
            LIBRARIAN
        </a>

    </div>

</div>

</body>
</html>
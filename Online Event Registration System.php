CREATE DATABASE event_db;
USE event_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100),
    password VARCHAR(100),
    role ENUM('user','admin') DEFAULT 'user'
);

CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100),
    event_date DATE,
    limit_count INT
);

CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    event_id INT,
    status VARCHAR(20) DEFAULT 'Pending'
);

INSERT INTO users(name,email,password,role)
VALUES('Admin','admin@gmail.com','admin','admin');

<?php
session_start();
$con = mysqli_connect("localhost","root","","event_db");

/* LOGIN */
if(isset($_POST['login'])){
    $email=$_POST['email'];
    $pass=$_POST['password'];
    $res=mysqli_query($con,"SELECT * FROM users WHERE email='$email' AND password='$pass'");
    if(mysqli_num_rows($res)>0){
        $row=mysqli_fetch_assoc($res);
        $_SESSION['uid']=$row['id'];
        $_SESSION['role']=$row['role'];
    }
}

/* REGISTER */
if(isset($_POST['register'])){
    mysqli_query($con,"INSERT INTO users(name,email,password) VALUES('$_POST[name]','$_POST[email]','$_POST[password]')");
}

/* LOGOUT */
if(isset($_GET['logout'])){
    session_destroy();
    header("Location:index.php");
}

/* ADD EVENT (ADMIN) */
if(isset($_POST['add_event'])){
    mysqli_query($con,"INSERT INTO events(title,event_date,limit_count)
    VALUES('$_POST[title]','$_POST[date]','$_POST[limit]')");
}

/* REGISTER EVENT (USER) */
if(isset($_GET['register_event'])){
    mysqli_query($con,"INSERT INTO registrations(user_id,event_id)
    VALUES($_SESSION[uid],$_GET[register_event])");
}

/* APPROVE / REJECT */
if(isset($_GET['approve'])){
    mysqli_query($con,"UPDATE registrations SET status='Approved' WHERE id=$_GET[approve]");
}
if(isset($_GET['reject'])){
    mysqli_query($con,"UPDATE registrations SET status='Rejected' WHERE id=$_GET[reject]");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Online Event Registration</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css">
</head>
<body class="container mt-4">

<h2 class="text-center">Online Event Registration System</h2>

<?php if(!isset($_SESSION['uid'])){ ?>

<!-- LOGIN -->
<form method="post">
<input class="form-control" name="email" placeholder="Email"><br>
<input class="form-control" name="password" placeholder="Password"><br>
<button class="btn btn-primary" name="login">Login</button>
</form>

<hr>

<!-- REGISTER -->
<form method="post">
<input class="form-control" name="name" placeholder="Name"><br>
<input class="form-control" name="email" placeholder="Email"><br>
<input class="form-control" name="password" placeholder="Password"><br>
<button class="btn btn-success" name="register">Register</button>
</form>

<?php } else { ?>

<a href="?logout=1" class="btn btn-danger float-right">Logout</a>

<?php if($_SESSION['role']=='admin'){ ?>

<!-- ADMIN PANEL -->
<h4>Admin Panel</h4>

<form method="post">
<input class="form-control" name="title" placeholder="Event Title"><br>
<input class="form-control" type="date" name="date"><br>
<input class="form-control" name="limit" placeholder="Participant Limit"><br>
<button class="btn btn-dark" name="add_event">Add Event</button>
</form>

<h5 class="mt-4">Registrations</h5>
<?php
$q=mysqli_query($con,"SELECT r.id,u.name,e.title,r.status
FROM registrations r
JOIN users u ON r.user_id=u.id
JOIN events e ON r.event_id=e.id");

while($row=mysqli_fetch_assoc($q)){
echo "<p>
$row[name] - $row[title] - $row[status]
<a href='?approve=$row[id]' class='btn btn-sm btn-success'>Approve</a>
<a href='?reject=$row[id]' class='btn btn-sm btn-danger'>Reject</a>
</p>";
}
?>

<?php } else { ?>

<!-- USER PANEL -->
<h4>Available Events</h4>
<?php
$e=mysqli_query($con,"SELECT * FROM events");
while($row=mysqli_fetch_assoc($e)){
echo "<div class='border p-2 mb-2'>
$row[title] | Date: $row[event_date]
<a href='?register_event=$row[id]' class='btn btn-sm btn-info'>Register</a>
</div>";
}
?>

<h4>Your Registrations</h4>
<?php
$r=mysqli_query($con,"SELECT e.title,r.status
FROM registrations r
JOIN events e ON r.event_id=e.id
WHERE r.user_id=$_SESSION[uid]");
while($row=mysqli_fetch_assoc($r)){
echo "<p>$row[title] - $row[status]</p>";
}
?>

<?php } } ?>

</body>
</html>

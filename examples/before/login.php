<?php include "db.php";
if ($_POST) {
    $user = $_POST['user'];
    $pass = md5($_POST['password']);
    $row = $conn->query("SELECT * FROM users WHERE name = '$user' AND password = '$pass'")->fetch();
    if ($row) { $_SESSION['user'] = $row['name']; header("Location: admin.php"); exit; }
}
include "header.php"; ?>
<form method="post">User <input name="user"> Password <input type="password" name="password"> <input type="submit" value="Login"></form>
<?php include "footer.php"; ?>

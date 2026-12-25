<?php include "db.php"; include "header.php";
if ($_POST) {
    $conn->exec("INSERT INTO messages (name, email, message) VALUES ('$_POST[name]', '$_POST[email]', '$_POST[message]')");
    echo "<p>Thank you " . $_POST['name'] . "</p>";
} else { ?>
<form method="post">
Name <input name="name"><br>Email <input name="email"><br><textarea name="message"></textarea><br>
<input type="submit" value="Send"></form>
<?php } include "footer.php"; ?>

<?php include "db.php";
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }
include "header.php";
echo "<h1>Messages</h1>";
foreach ($conn->query("SELECT * FROM messages") as $row) { echo "<p>" . $row['name'] . ": " . $row['message'] . "</p>"; }
include "footer.php";

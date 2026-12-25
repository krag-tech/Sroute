<?php
include "db.php";
$id = $_GET['id'];
$result = $conn->query("SELECT * FROM products WHERE id = $id");
$row = $result->fetch();
include "header.php";
?>
<h1><?php echo $row['name']; ?></h1>
<p><?php echo $row['about']; ?></p>
<b>Rs <?php echo $row['price']; ?></b>
<?php include "footer.php"; ?>

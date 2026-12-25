<?php include "db.php"; include "header.php"; ?>
<h1>Welcome to my shop</h1>
<table border="1">
<?php
$result = $conn->query("SELECT * FROM products ORDER BY name");
while ($row = $result->fetch()) {
    echo "<tr><td><a href='product.php?id=" . $row['id'] . "'>" . $row['name'] . "</a></td><td>Rs " . $row['price'] . "</td></tr>";
}
?>
</table>
<?php include "footer.php"; ?>

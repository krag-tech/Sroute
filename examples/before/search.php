<?php include "db.php"; include "header.php"; ?>
<form><input name="q" value="<?php echo $_GET['q']; ?>"><input type="submit" value="Search"></form>
<?php
if (isset($_GET['q'])) {
    $q = $_GET['q'];
    echo "<p>Results for " . $q . "</p>";
    $sql = "SELECT * FROM products WHERE name LIKE '%" . $q . "%'";
    foreach ($conn->query($sql) as $row) {
        echo "<p><a href='product.php?id=" . $row['id'] . "'>" . $row['name'] . "</a></p>";
    }
}
include "footer.php"; ?>

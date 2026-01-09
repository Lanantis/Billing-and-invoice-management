<?php
require 'config.php';
include 'header.php';

$id = (int)($_GET['id'] ?? 0);
$name = $price = '';

if ($id) {
    $p = $conn->query("SELECT * FROM products WHERE id=$id")->fetch_assoc();
    if ($p) {
        $name  = $p['name'];
        $price = $p['cost_price'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = $conn->real_escape_string($_POST['name']);
    $price = (float)$_POST['cost_price'];

    if ($id) {
        $conn->query("
            UPDATE products 
            SET name='$name', cost_price=$price 
            WHERE id=$id
        ");
    } else {
        $conn->query("
            INSERT INTO products (name, cost_price)
            VALUES ('$name', $price)
        ");
    }
    header('Location: products_list.php');
    exit;
}
?>

<div class="tp-panel">
<h3><?= $id ? 'Edit Product' : 'Add Product' ?></h3>

<form method="post">
  <div class="form-row">
    <label>Product Name</label>
    <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" required>
  </div>

  <div class="form-row">
    <label>Cost Price</label>
    <input type="number" step="0.01" name="cost_price" value="<?= $price ?>" required>
  </div>

  <button class="btn">Save</button>
  <a href="products_list.php" class="btn btn-secondary">Cancel</a>
</form>
</div>

<?php include 'footer.php'; ?>

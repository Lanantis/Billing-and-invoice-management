<?php
require 'config.php';
include 'header.php';

$message = '';
$edit_id = (int)($_GET['edit'] ?? 0);
$edit_name = '';
$edit_price = '';

/* FETCH PRODUCT FOR EDIT */
if ($edit_id) {
    $stmt = $conn->prepare("SELECT name, cost_price FROM products WHERE id=?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $stmt->bind_result($edit_name, $edit_price);
    $stmt->fetch();
    $stmt->close();
}

/* DELETE PRODUCT */
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];

    // ERP SAFETY: prevent delete if used in sales
    $chk = $conn->query(
        "SELECT COUNT(*) c FROM sale_items WHERE product_id=$delete_id"
    )->fetch_assoc()['c'];

    if ($chk > 0) {
        $message = 'Cannot delete product. It is used in sales.';
    } else {
        $conn->query("DELETE FROM products WHERE id=$delete_id");
        header("Location: product_form.php");
        exit;
    }
}

/* ADD / UPDATE PRODUCT */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);
    $cost_price = (float)$_POST['cost_price'];
    $id = (int)($_POST['id'] ?? 0);

    if ($name === '') {
        $message = 'Product name is required';
    } else {
        if ($id) {
            $stmt = $conn->prepare(
                "UPDATE products SET name=?, cost_price=? WHERE id=?"
            );
            $stmt->bind_param("sdi", $name, $cost_price, $id);
            $stmt->execute();
            $message = 'Product updated successfully';
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO products (name, cost_price) VALUES (?, ?)"
            );
            $stmt->bind_param("sd", $name, $cost_price);
            $stmt->execute();
            $message = 'Product added successfully';
        }
    }
}
?>

<div class="tp-panel">
  <h3>Product Master</h3>

  <?php if ($message): ?>
    <p style="color:green;"><?= htmlspecialchars($message) ?></p>
  <?php endif; ?>

  <!-- PRODUCT FORM -->
  <form method="post">
    <input type="hidden" name="id" value="<?= $edit_id ?>">

    <div class="form-row">
      <label>Product Name</label>
      <input type="text" name="name"
             value="<?= htmlspecialchars($edit_name) ?>" required>
    </div>

    <div class="form-row">
      <label>Rate / Cost Price</label>
      <input type="number" name="cost_price" step="0.01"
             value="<?= htmlspecialchars($edit_price) ?>" required>
    </div>

    <button class="btn" type="submit">
        <?= $edit_id ? 'Update Product' : 'Save Product' ?>
    </button>

    <?php if ($edit_id): ?>
      <a href="product_form.php" class="btn btn-secondary">Cancel</a>
    <?php endif; ?>
  </form>

  <hr>

  <!-- PRODUCT LIST -->
  <h4>Product List</h4>
  <table class="table">
    <tr>
      <th>ID</th>
      <th>Name</th>
      <th>Rate</th>
      <th>Actions</th>
    </tr>

    <?php
    $res = $conn->query("SELECT * FROM products ORDER BY id DESC");
    while ($p = $res->fetch_assoc()):
    ?>
    <tr>
      <td><?= $p['id'] ?></td>
      <td><?= htmlspecialchars($p['name']) ?></td>
      <td>₹<?= number_format($p['cost_price'], 2) ?></td>
      <td>
        <a class="btn btn-secondary"
           href="product_form.php?edit=<?= $p['id'] ?>">Edit</a>

        <a class="btn btn-secondary"
           style="background:#b91c1c"
           href="product_form.php?delete=<?= $p['id'] ?>"
           onclick="return confirm('Delete this product?');">
           Delete
        </a>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php include 'footer.php'; ?>

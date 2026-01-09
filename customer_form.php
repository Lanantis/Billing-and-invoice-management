<?php include 'header.php'; ?>

<?php
$msg = '';
$editCustomer = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $r = $conn->query("SELECT * FROM customers WHERE id=".$editId)->fetch_assoc();
    if ($r) { $editCustomer = $r; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $name    = $_POST['name'];
    $area    = $_POST['area'];
    $address = $_POST['address'];
    $gst_no  = $_POST['gst_no'];
    $phone   = $_POST['phone_no'];

    if ($id > 0) {
        $stmt = $conn->prepare(
          "UPDATE customers SET name=?, area=?, address=?, gst_no=?, phone_no=? WHERE id=?"
        );
        $stmt->bind_param("sssssi", $name,$area,$address,$gst_no,$phone,$id);
        $msg = "Customer updated successfully";
    } else {
        $stmt = $conn->prepare(
          "INSERT INTO customers (name,area,address,gst_no,phone_no) VALUES (?,?,?,?,?)"
        );
        $stmt->bind_param("sssss", $name,$area,$address,$gst_no,$phone);
        $msg = "Customer added successfully";
    }
    $stmt->execute();
    $editCustomer = null;
}

$res = $conn->query("SELECT * FROM customers ORDER BY id DESC");
?>

<div class="tp-panel">
  <h3>Customer Master</h3>
  <?php if ($msg): ?><p style="color:green;"><?= $msg ?></p><?php endif; ?>

  <form method="post">
    <input type="hidden" name="id"
           value="<?= $editCustomer ? $editCustomer['id'] : '' ?>">

    <div class="form-row">
      <label>Name</label>
      <input name="name" required
             value="<?= $editCustomer ? htmlspecialchars($editCustomer['name']) : '' ?>">
    </div>
    <div class="form-row">
      <label>Area</label>
      <input name="area" required
             value="<?= $editCustomer ? htmlspecialchars($editCustomer['area']) : '' ?>">
    </div>
    <div class="form-row">
      <label>Address</label>
      <input name="address"
             value="<?= $editCustomer ? htmlspecialchars($editCustomer['address']) : '' ?>">
    </div>
    <div class="form-row">
      <label>GST No</label>
      <input name="gst_no"
             value="<?= $editCustomer ? htmlspecialchars($editCustomer['gst_no']) : '' ?>">
    </div>
    <div class="form-row">
      <label>Phone</label>
      <input name="phone_no"
             value="<?= $editCustomer ? htmlspecialchars($editCustomer['phone_no']) : '' ?>">
    </div>

    <button class="btn" type="submit">
      <?= $editCustomer ? 'Update' : 'Save' ?>
    </button>
  </form>

  <table class="table">
    <tr>
      <th>ID</th><th>Name</th><th>Area</th><th>Phone</th><th>Actions</th>
    </tr>
    <?php while($c = $res->fetch_assoc()): ?>
      <tr>
        <td><?= $c['id'] ?></td>
        <td><?= htmlspecialchars($c['name']) ?></td>
        <td><?= htmlspecialchars($c['area']) ?></td>
        <td><?= htmlspecialchars($c['phone_no']) ?></td>
        <td>
          <a class="btn btn-secondary" href="customer_form.php?edit=<?= $c['id'] ?>">Edit</a>
          <a class="btn btn-secondary" style="background:#b91c1c"
             href="delete_customer.php?id=<?= $c['id'] ?>"
             onclick="return confirm('Delete this customer?');">Delete</a>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php include 'footer.php'; ?>

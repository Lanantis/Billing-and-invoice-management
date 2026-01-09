<?php
require 'config.php';
include 'header.php';

if ($_POST) {
    $stmt = $conn->prepare("
        INSERT INTO companies
        (name,address,city,state,state_code,gstin,phone,email)
        VALUES (?,?,?,?,?,?,?,?)
    ");
    $stmt->bind_param(
        "ssssssss",
        $_POST['name'], $_POST['address'], $_POST['city'],
        $_POST['state'], $_POST['state_code'],
        $_POST['gstin'], $_POST['phone'], $_POST['email']
    );
    $stmt->execute();
}
?>

<div class="tp-panel company-panel">
  <h3>Company Master</h3>

  <form method="post" class="company-form">

    <div class="grid-2">
      <div class="form-row">
        <label>Company Name</label>
        <input type="text" name="name" required>
      </div>

      <div class="form-row">
        <label>GSTIN</label>
        <input type="text" name="gstin">
      </div>
    </div>

    <div class="grid-2">
      <div class="form-row">
        <label>State</label>
        <input type="text" name="state">
      </div>

      <div class="form-row">
        <label>State Code</label>
        <input type="text" name="state_code">
      </div>
    </div>

    <div class="form-row">
      <label>Address</label>
      <textarea name="address" rows="3"></textarea>
    </div>

    <div class="grid-2">
      <div class="form-row">
        <label>Phone</label>
        <input type="text" name="phone">
      </div>

      <div class="form-row">
        <label>Email</label>
        <input type="email" name="email">
      </div>
    </div>

    <div class="form-actions">
      <button class="btn">Save Company</button>
    </div>

  </form>
</div>


<?php include 'footer.php'; ?>

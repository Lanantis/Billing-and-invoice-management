<?php
require 'config.php';
include 'header.php';

$id = (int)($_GET['id'] ?? 0);

/* ================= FETCH SALES ================= */
$row = null;
if ($id > 0) {
    $res = $conn->query("SELECT * FROM sales WHERE id = $id");
    if ($res) {
        $row = $res->fetch_assoc();
    }
}

if (!$row) {
    die("Sales invoice not found");
}

/* ================= SAFE DEFAULTS ================= */
$row['quantity'] = $row['quantity'] ?? 0;
$row['rate']     = $row['rate'] ?? 0;
$row['gst_type'] = $row['gst_type'] ?? 'NONE';
$row['gst_rate'] = $row['gst_rate'] ?? 0;
$row['date']     = $row['date'] ?? date('Y-m-d');

/* ================= UPDATE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $qty      = (float)($_POST['quantity'] ?? 0);
    $rate     = (float)($_POST['rate'] ?? 0);
    $gst_type = $_POST['gst_type'] ?? 'NONE';
    $gst_rate = (float)($_POST['gst_rate'] ?? 0);
    $date     = $_POST['date'] ?? date('Y-m-d');

    $base_total = $qty * $rate;

    $cgst = $sgst = $igst = 0;

    if ($gst_type === 'CGST+SGST') {
        $cgst = $base_total * ($gst_rate / 2) / 100;
        $sgst = $base_total * ($gst_rate / 2) / 100;
    } elseif ($gst_type === 'IGST') {
        $igst = $base_total * $gst_rate / 100;
    }

    $grand_total = $base_total + $cgst + $sgst + $igst;

    $gst_type_q = $conn->real_escape_string($gst_type);
    $date_q     = $conn->real_escape_string($date);

    /* ⚠️ IMPORTANT: DO NOT CHANGE COLUMN NAMES HERE */
    $sql = "
        UPDATE sales SET
            quantity = $qty,
            rate     = $rate,
            total    = $grand_total,
            gst_type = '$gst_type_q',
            gst_rate = $gst_rate,
            cgst     = $cgst,
            sgst     = $sgst,
            igst     = $igst,
            date     = '$date_q'
        WHERE id = $id
    ";

    if (!$conn->query($sql)) {
        die('Update error: ' . $conn->error);
    }

    header("Location: sales_list.php");
    exit;
}
?>

<!-- ================= FORM ================= -->

<div class="tp-panel">
  <h3>Edit Sales Invoice</h3>

  <form method="post">

    <div class="form-row">
      <label>Invoice No</label>
      <input type="text" value="<?= htmlspecialchars($row['invoice_no'] ?? '') ?>" readonly>
    </div>

    <div class="form-row">
      <label>Quantity</label>
      <input type="number" step="0.01" name="quantity" value="<?= $row['quantity'] ?>" required>
    </div>

    <div class="form-row">
      <label>Rate</label>
      <input type="number" step="0.01" name="rate" value="<?= $row['rate'] ?>" required>
    </div>

    <div class="form-row">
      <label>GST Type</label>
      <select name="gst_type">
        <option value="NONE" <?= $row['gst_type']=='NONE'?'selected':'' ?>>No GST</option>
        <option value="CGST+SGST" <?= $row['gst_type']=='CGST+SGST'?'selected':'' ?>>CGST + SGST</option>
        <option value="IGST" <?= $row['gst_type']=='IGST'?'selected':'' ?>>IGST</option>
      </select>
    </div>

    <div class="form-row">
      <label>GST Rate %</label>
      <select name="gst_rate">
        <?php foreach ([0,5,12,18,28] as $r): ?>
          <option value="<?= $r ?>" <?= ($row['gst_rate']==$r)?'selected':'' ?>>
            <?= $r ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-row">
      <label>Date</label>
      <input type="date" name="date" value="<?= $row['date'] ?>" required>
    </div>

    <button class="btn" type="submit">Update</button>

  </form>
</div>

<?php include 'footer.php'; ?>

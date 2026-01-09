<?php include 'header.php'; ?>

<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$row = null;
if ($id > 0) {
    $res = $conn->query("SELECT * FROM purchase WHERE id = ".$id);
    $row = $res->fetch_assoc();
}
if (!$row) {
    die("Purchase invoice not found");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty      = (int)$_POST['quantity'];
    $rate     = (int)$_POST['rate'];
    $gst_type = $_POST['gst_type'];
    $gst_rate = (float)$_POST['gst_rate'];
    $date     = $_POST['date'];

    $base_total = $qty * $rate;
    $cgst = $sgst = $igst = 0;

    if ($gst_type === 'CGST+SGST') {
        $cgst = $base_total * ($gst_rate/2) / 100;
        $sgst = $base_total * ($gst_rate/2) / 100;
    } elseif ($gst_type === 'IGST') {
        $igst = $base_total * $gst_rate / 100;
    }
    $grand_total = $base_total + $cgst + $sgst + $igst;

    $gst_type_q = $conn->real_escape_string($gst_type);
    $date_q     = $conn->real_escape_string($date);

    $sql = "UPDATE purchase SET
              quantity   = {$qty},
              rate       = {$rate},
              total      = {$grand_total},
              gst_type   = '{$gst_type_q}',
              gst_rate   = {$gst_rate},
              cgst       = {$cgst},
              sgst       = {$sgst},
              igst       = {$igst},
              date       = '{$date_q}'
            WHERE id = {$id}";

    if (!$conn->query($sql)) {
        die('Update error: '.$conn->error);
    }

    header("Location: purchase_list.php");
    exit;
}
?>

<div class="tp-panel">
  <h3>Edit Purchase Invoice</h3>

  <form method="post">
    <div class="form-row">
      <label>Invoice No</label>
      <input type="text" value="<?= htmlspecialchars($row['invoice_no']) ?>" readonly>
    </div>

    <div class="form-row">
      <label>Quantity</label>
      <input type="number" name="quantity" value="<?= $row['quantity'] ?>">
    </div>

    <div class="form-row">
      <label>Rate</label>
      <input type="number" name="rate" value="<?= $row['rate'] ?>">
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
        <?php
          foreach ([0,5,12,18,28] as $r) {
            $sel = ((float)$row['gst_rate'] == $r) ? 'selected' : '';
            echo "<option value="$r" $sel>$r</option>";
          }
        ?>
      </select>
    </div>

    <div class="form-row">
      <label>Date</label>
      <input type="date" name="date" value="<?= $row['date'] ?>">
    </div>

    <button class="btn" type="submit">Update</button>
  </form>
</div>

<?php include 'footer.php'; ?>
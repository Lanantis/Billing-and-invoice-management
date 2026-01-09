<?php
require 'config.php';
include 'header.php';

$message = '';
$purchase_id = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $company_id = (int)$_POST['company_id'];


    $supplier_id = (int)$_POST['supplier_id'];
    $date        = $_POST['date'];

    // Generate invoice no (simple)
    $invoice_no = 'PUR-' . time();
    $invoice_no_q = $conn->real_escape_string($invoice_no);
    $date_q = $conn->real_escape_string($date);

    // Insert purchase header
    $conn->query("
        INSERT INTO purchase (invoice_no, company_id, supplier_id, date, total_amount)
VALUES ('$invoice_no_q', $company_id, $supplier_id, '$date_q', 0)

    ");

    $purchase_id = $conn->insert_id;
    $grand_total = 0;

    // Items
    $product_ids = $_POST['product_id'];
    $qtys        = $_POST['quantity'];
    $rates       = $_POST['rate'];
    $gst_types   = $_POST['gst_type'];
    $gst_rates   = $_POST['gst_rate'];

    for ($i = 0; $i < count($product_ids); $i++) {

    if (
        empty($product_ids[$i]) ||
        !isset($qtys[$i], $rates[$i], $gst_types[$i], $gst_rates[$i])
    ) {
        continue;
    }

    $pid = (int)$product_ids[$i];
    $qty = (float)$qtys[$i];
    $rate = (float)$rates[$i];
    $gst_type = $gst_types[$i];
    $gst_rate = (float)$gst_rates[$i];

    $base = $qty * $rate;
    $gst_amount = 0;

    if ($gst_type !== 'NONE') {
        $gst_amount = $base * $gst_rate / 100;
    }

    $line_total = $base + $gst_amount;
    $grand_total += $line_total;

    $gst_type_q = $conn->real_escape_string($gst_type);

    $conn->query("
        INSERT INTO purchase_items
        (purchase_id, product_id,quantity, rate, amount, gst_type, gst_rate, gst_amount)
        VALUES
        ($purchase_id, $pid, $qty, $rate, $base,
         '$gst_type_q', $gst_rate, $gst_amount)
    ");
}

    // Update purchase total
    $conn->query("
        UPDATE purchase SET total_amount = $grand_total WHERE id = $purchase_id
    ");

    $message = "Purchase saved successfully. Invoice No: $invoice_no";
}
?>

<div class="tp-panel">
  <h3>Purchase Voucher</h3>

  <?php if ($message): ?>
    <p style="color:green;">
      <?= htmlspecialchars($message) ?>
      <a class="btn" href="purchase_pdf.php?id=<?= $purchase_id ?>">Download Invoice</a>
    </p>
  <?php endif; ?>

  <form method="post">

    <div class="form-row">
      <label>Invoice No</label>
      <input type="text" readonly value="Auto generated after save">
    </div>

    <div class="form-row">
      <label>Supplier</label>
      <select name="supplier_id" id="supplier_id" style="width:100%" required></select>
    </div>

    <hr>

    <div id="items">

      <div class="item-row">
      <div class="form-row">
  <label>Company</label>
  <select name="company_id" required>
    <?php
    $res = $conn->query("SELECT id, name FROM companies");
    while ($c = $res->fetch_assoc()) {
        echo "<option value='{$c['id']}'>{$c['name']}</option>";
    }
    ?>
  </select>
</div>


        <div class="form-row">
          <label>Product</label>
          <select name="product_id[]" class="product" style="width:100%" required></select>
        </div>

        <div class="form-row">
          <label>Quantity</label>
          <input type="number" name="quantity[]" value="1" required>
        </div>

        <div class="form-row">
          <label>Rate</label>
          <input type="number" name="rate[]" class="rate" required>
        </div>

        <div class="form-row">
          <label>GST Type</label>
          <select name="gst_type[]">
            <option value="NONE">No GST</option>
            <option value="CGST+SGST">CGST + SGST</option>
            <option value="IGST">IGST</option>
          </select>
        </div>

        <div class="form-row">
          <label>GST %</label>
          <select name="gst_rate[]">
            <option value="0">0</option>
            <option value="5">5</option>
            <option value="12">12</option>
            <option value="18">18</option>
            <option value="28">28</option>
          </select>
        </div>

        <button type="button" class="btn remove">Remove</button>
        <hr>

      </div>
    </div>

    <button type="button" class="btn" id="addRow">Add Product</button>

    <div class="form-row">
      <label>Date</label>
      <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
    </div>

    <button class="btn" type="submit">Save</button>
  </form>
</div>

<!-- REQUIRED SCRIPTS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {

  // Supplier dropdown
  $('#supplier_id').select2({
    placeholder: 'Select supplier',
    ajax: {
      url: 'search_supplier.php',
      dataType: 'json',
      delay: 250,
      data: params => ({ q: params.term }),
      processResults: data => ({ results: data }),
      cache: true
    }
  });

  function initProductSelect(el) {
    el.select2({
      placeholder: 'Select product',
      ajax: {
        url: 'search_product.php',
        dataType: 'json',
        delay: 250,
        data: params => ({ q: params.term }),
        processResults: data => ({ results: data }),
        cache: true
      }
    });
  }

  // Init first product
  initProductSelect($('.product'));

  // Auto-fill rate
  $('#items').on('change', '.product', function () {
    let rateInput = $(this).closest('.item-row').find('.rate');
    $.getJSON('product_info.php', { id: $(this).val() }, function (res) {
      rateInput.val(res.cost_price);
    });
  });

  // Add row
  $('#addRow').on('click', function () {
    let row = $('.item-row:first').clone();
    row.find('input').val('');
    row.find('select').val(null).trigger('change');
    $('#items').append(row);
    initProductSelect(row.find('.product'));
  });

  // Remove row
  $('#items').on('click', '.remove', function () {
    if ($('.item-row').length > 1)
      $(this).closest('.item-row').remove();
  });

});
</script>

<?php include 'footer.php'; ?>

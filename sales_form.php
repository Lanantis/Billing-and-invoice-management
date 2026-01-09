<?php
require 'config.php';
include 'header.php';

$message = '';
$sale_id = 0;
function getFinancialYear() {
    $y = date('Y');
    $m = date('m');
    return ($m >= 4)
        ? $y . '-' . substr($y + 1, 2)
        : ($y - 1) . '-' . substr($y, 2);
}

function generateSaleInvoiceNo($conn) {
    $prefix = 'MBE/SAL/';
    $fy = getFinancialYear();

    $sql = "
        SELECT invoice_no
        FROM sales
        WHERE invoice_no LIKE '{$prefix}{$fy}/%'
        ORDER BY id DESC
        LIMIT 1
    ";

    $res = $conn->query($sql);

    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $last = (int)substr($row['invoice_no'], -3);
        $next = $last + 1;
    } else {
        $next = 1;
    }

    return $prefix . $fy . '/' . str_pad($next, 3, '0', STR_PAD_LEFT);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $company_id  = (int)$_POST['company_id'];
    $customer_id = (int)$_POST['customer_id'];
    $date        = $_POST['date'];

    

    // Insert sales header
    $invoice_no = generateSaleInvoiceNo($conn);
    $conn->query("
        INSERT INTO sales
        (invoice_no, company_id, customer_id, date, total_amount)
        VALUES
        ('$invoice_no', $company_id, $customer_id, '$date', 0)
    ");

    $sale_id = $conn->insert_id;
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
            INSERT INTO sale_items
            (sale_id, product_id, quantity, rate, amount, gst_type, gst_rate, gst_amount)
            VALUES
            ($sale_id, $pid, $qty, $rate, $base,
             '$gst_type_q', $gst_rate, $gst_amount)
        ");
    }

    // Update sales total
    $conn->query("
        UPDATE sales SET total_amount = $grand_total WHERE id = $sale_id
    ");

    $message = "Sales saved successfully. Invoice No: $invoice_no";
}
?>

<div class="tp-panel">
<h3>Sales Voucher</h3>

<?php if ($message): ?>
<p style="color:green;">
    <?= htmlspecialchars($message) ?>
    <a class="btn" href="sales_pdf.php?id=<?= $sale_id ?>">Download Invoice</a>
</p>
<?php endif; ?>

<form method="post">

<div class="form-row">
<label>Invoice No</label>
<input type="text" readonly value="Auto generated after save">
</div>

<div class="form-row">
<label>Customer</label>
<select name="customer_id" id="customer_id" style="width:100%" required></select>
</div>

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

<hr>

<div id="items">

<div class="item-row">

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
<input type="number" name="rate[]" class="rate" step="0.01" required>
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

  // Customer dropdown
  $('#customer_id').select2({
    placeholder: 'Select customer',
    ajax: {
      url: 'search_customer.php',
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

  initProductSelect($('.product'));

  // Auto-fill selling price
  $('#items').on('change', '.product', function () {
    let rateInput = $(this).closest('.item-row').find('.rate');
    $.getJSON('product_info.php', { id: $(this).val() }, function (res) {
      rateInput.val(res.selling_price ?? res.cost_price);
    });
  });

  $('#addRow').on('click', function () {
    let row = $('.item-row:first').clone();
    row.find('input').val('');
    row.find('select').val(null).trigger('change');
    $('#items').append(row);
    initProductSelect(row.find('.product'));
  });

  $('#items').on('click', '.remove', function () {
    if ($('.item-row').length > 1)
      $(this).closest('.item-row').remove();
  });

});
</script>

<?php include 'footer.php'; ?>

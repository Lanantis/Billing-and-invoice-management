<?php
require 'config.php';
include 'header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sale_id = (int)$_POST['sale_id'];
    $paid    = (float)$_POST['paid_amount'];

    $conn->query("
        INSERT INTO sales_payment (sale_id, paid_amount)
        VALUES ($sale_id, $paid)
    ");
}
?>

<div class="tp-panel">
<h3>Sales Payment</h3>

<form method="post">

<div class="form-row">
<label>Invoice</label>
<select name="sale_id" id="sale_id" style="width:100%" required></select>
</div>

<div class="form-row">
<label>Total Amount</label>
<input type="text" id="total" readonly>
</div>

<div class="form-row">
<label>Paid Till Now</label>
<input type="text" id="paid" readonly>
</div>

<div class="form-row">
<label>Due Amount</label>
<input type="text" id="due" readonly>
</div>

<div class="form-row">
<label>Payment Amount</label>
<input type="number" name="paid_amount" required>
</div>

<button class="btn">Save Payment</button>
</form>
</div>

<script>
$('#sale_id').select2({
  placeholder:'Select Invoice',
  ajax:{
    url:'search_sales_invoice.php',
    dataType:'json',
    data:p=>({q:p.term}),
    processResults:d=>({results:d})
  }
});

$('#sale_id').on('change',function(){
  $.getJSON('sale_due.php',{id:this.value},res=>{
    $('#total').val(res.total);
    $('#paid').val(res.paid);
    $('#due').val(res.due);
  });
});
</script>

<?php include 'footer.php'; ?>

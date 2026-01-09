<?php 
require 'config.php';
include 'header.php'; 
?>

<div class="tp-panel">
  <h3>Ledger Summary</h3>

  <!-- FILTERS + SORTING -->
  <form method="get">
    <div class="form-row">
      <label>Month</label>
      <select name="month">
        <option value="">All</option>
        <?php
        for ($m=1; $m<=12; $m++) {
            $v = sprintf('%02d', $m);
            $sel = (isset($_GET['month']) && $_GET['month']===$v) ? 'selected' : '';
            echo "<option value='$v' $sel>$v</option>";
        }
        ?>
      </select>
    </div>

    <div class="form-row">
      <label>Financial Year</label>
      <select name="fy">
        <option value="">All</option>
        <?php
        $cur = date('Y');
        for ($y=$cur-2; $y<=$cur+1; $y++) {
            $fy = $y.'-'.($y+1);
            $sel = (isset($_GET['fy']) && $_GET['fy']===$fy) ? 'selected' : '';
            echo "<option value='$fy' $sel>$fy</option>";
        }
        ?>
      </select>
    </div>

    <div class="form-row">
      <label>Sort by</label>
      <select name="sort">
        <option value="date">Date</option>
        <option value="revenue">Revenue</option>
        <option value="profit">Profit</option>
        <option value="credit_due">Credit Due</option>
        <option value="debt_due">Debt Due</option>
      </select>
    </div>

    <button class="btn" type="submit">Filter & Sort</button>
  </form>

<?php
/* ---------------- FILTER CONDITIONS ---------------- */
$where = [];

if (!empty($_GET['month'])) {
    $where[] = "MONTH(s.date)=".(int)$_GET['month'];
}

if (!empty($_GET['fy'])) {
    [$y1, $y2] = explode('-', $_GET['fy']);
    $start = $y1.'-04-01';
    $end   = $y2.'-03-31';
    $where[] = "s.date BETWEEN '$start' AND '$end'";
}

/* ---------------- SALES TOTALS ---------------- */
$sales_sql = "
SELECT 
    SUM(s.total_amount) AS revenue,
    SUM(s.total_amount - IFNULL(paid,0)) AS credit_due
FROM (
    SELECT 
        s.id,
        s.date,
        s.total_amount,
        (SELECT SUM(paid_amount) 
         FROM sales_payment 
         WHERE sale_id = s.id) AS paid
    FROM sales s
) s
".($where ? "WHERE ".implode(' AND ', $where) : "");

$sales = $conn->query($sales_sql)->fetch_assoc();

/* ---------------- SALES COST (rate × quantity) ---------------- */
$sale_cost_sql = "
SELECT 
    SUM(i.rate * i.quantity) AS total_cost
FROM sale_items i
JOIN sales s ON s.id = i.sale_id
".($where ? "WHERE ".implode(' AND ', $where) : "");

$sale_cost = $conn->query($sale_cost_sql)->fetch_assoc();

/* ---------------- PURCHASE TOTALS ---------------- */
$purchase_sql = "
SELECT 
    SUM(p.total_amount) AS purchase_total,
    SUM(p.total_amount - IFNULL(paid,0)) AS debt_due
FROM (
    SELECT 
        p.id,
        p.date,
        p.total_amount,
        (SELECT SUM(paid_amount) 
         FROM purchase_payment 
         WHERE purchase_id = p.id) AS paid
    FROM purchase p
) p
".($where ? "WHERE ".implode(' AND ', $where) : "");

$purchase = $conn->query($purchase_sql)->fetch_assoc();

/* ---------------- FINAL VALUES ---------------- */
$revenue        = $sales['revenue'] ?? 0;
$credit_due     = $sales['credit_due'] ?? 0;
$purchase_total = $purchase['purchase_total'] ?? 0;
$debt_due       = $purchase['debt_due'] ?? 0;

$total_cost = $sale_cost['total_cost'] ?? 0;
$profit     = $revenue - $total_cost;
?>

<table class="table">
  <tr>
    <th>Metric</th>
    <th>Amount</th>
  </tr>
  <tr>
    <td>Total Revenue (Sales)</td>
    <td>₹<?= number_format($revenue, 2) ?></td>
  </tr>
  <tr>
    <td>Total Profit</td>
    <td>₹<?= number_format($profit, 2) ?></td>
  </tr>
  <tr>
    <td>Credit Due (Customers)</td>
    <td>₹<?= number_format($credit_due, 2) ?></td>
  </tr>
  <tr>
    <td>Debt Due (Suppliers)</td>
    <td>₹<?= number_format($debt_due, 2) ?></td>
  </tr>
</table>

</div>

<?php include 'footer.php'; ?>
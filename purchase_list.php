<?php 
require 'config.php';
include 'header.php'; 
?>

<div class="tp-panel">
  <h3>Purchase Register</h3>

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
        <option value="date" <?= (!isset($_GET['sort']) || $_GET['sort']=='date') ? 'selected' : '' ?>>Date</option>
        <option value="supplier_name" <?= (isset($_GET['sort']) && $_GET['sort']=='supplier_name') ? 'selected' : '' ?>>Supplier Name</option>
        <option value="total" <?= (isset($_GET['sort']) && $_GET['sort']=='total') ? 'selected' : '' ?>>Total</option>
        <option value="paid" <?= (isset($_GET['sort']) && $_GET['sort']=='paid') ? 'selected' : '' ?>>Paid</option>
        <option value="dues" <?= (isset($_GET['sort']) && $_GET['sort']=='dues') ? 'selected' : '' ?>>Dues</option>
      </select>
    </div>

    <button class="btn" type="submit">Filter & Sort</button>
  </form>

<?php
$where = [];

if (!empty($_GET['month'])) {
    $where[] = "MONTH(p.date)=".(int)$_GET['month'];
}
if (!empty($_GET['fy'])) {
    [$y1, $y2] = explode('-', $_GET['fy']);
    $start = $y1.'-04-01';
    $end   = $y2.'-03-31';
    $where[] = "p.date BETWEEN '$start' AND '$end'";
}

$sort = $_GET['sort'] ?? 'date';
$orderMap = [
    'date' => 'p.date',
    'supplier_name' => 'supplier_name',
    'total' => 'total_amount',
    'paid' => 'paid_amount',
    'dues' => 'dues'
];
$orderBy = $orderMap[$sort] ?? 'p.date';

$sql = "
SELECT 
    p.id,
    p.date,
    p.invoice_no,
    s.name AS supplier_name,
    p.total_amount,
    IFNULL(SUM(pp.paid_amount),0) AS paid_amount,
    (p.total_amount - IFNULL(SUM(pp.paid_amount),0)) AS dues
FROM purchase p
JOIN suppliers s ON s.id = p.supplier_id
LEFT JOIN purchase_payment pp ON pp.purchase_id = p.id
";

if ($where) {
    $sql .= " WHERE ".implode(' AND ', $where);
}

$sql .= "
GROUP BY p.id
ORDER BY $orderBy DESC
";

$res = $conn->query($sql);
if (!$res) {
    die('Query error: '.$conn->error);
}

/* Totals */
$total_sql = "
SELECT 
    SUM(total_amount) AS total_purchase,
    SUM(paid_amount) AS total_paid,
    SUM(dues) AS total_dues
FROM (
    SELECT 
        p.total_amount,
        IFNULL(SUM(pp.paid_amount),0) AS paid_amount,
        (p.total_amount - IFNULL(SUM(pp.paid_amount),0)) AS dues
    FROM purchase p
    LEFT JOIN purchase_payment pp ON pp.purchase_id = p.id
    ".($where ? "WHERE ".implode(' AND ', $where) : "")."
    GROUP BY p.id
) x
";

$total_res = $conn->query($total_sql);
$totals = $total_res->fetch_assoc();
?>

<table class="table">
  <tr>
    <th>Date</th>
    <th>Invoice</th>
    <th>Supplier</th>
    <th>Total</th>
    <th>Paid</th>
    <th>Dues</th>
    <th>Actions</th>
  </tr>

  <?php if ($res->num_rows > 0): ?>
    <?php while($r = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($r['date']) ?></td>
      <td><?= htmlspecialchars($r['invoice_no']) ?></td>
      <td><?= htmlspecialchars($r['supplier_name']) ?></td>
      <td>₹<?= number_format($r['total_amount'], 2) ?></td>
      <td>₹<?= number_format($r['paid_amount'], 2) ?></td>
      <td>₹<?= number_format($r['dues'], 2) ?></td>
      <td>
        <a class="btn btn-secondary" href="purchase_pdf.php?id=<?= $r['id'] ?>">View PDF</a>
        <a class="btn btn-secondary" href="purchase_edit.php?id=<?= $r['id'] ?>">Edit</a>
        <a class="btn btn-secondary" style="background:#b91c1c"
           href="purchase_delete.php?id=<?= $r['id'] ?>"
           onclick="return confirm('Delete this purchase invoice?');">Delete</a>
      </td>
    </tr>
    <?php endwhile; ?>
  <?php else: ?>
    <tr><td colspan="7" style="text-align:center;">No purchases found</td></tr>
  <?php endif; ?>
</table>

<?php if ($totals && $totals['total_purchase'] > 0): ?>
<div style="margin-top: 15px; padding: 10px; background: #e9ecef; font-weight: bold;">
  Total Purchase: ₹<?= number_format($totals['total_purchase'], 2) ?> 
  | Total Paid: ₹<?= number_format($totals['total_paid'], 2) ?> 
  | Total Dues: ₹<?= number_format($totals['total_dues'], 2) ?>
</div>
<?php endif; ?>

</div>

<?php include 'footer.php'; ?>

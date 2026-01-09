<?php
require 'config.php';   // your DB connection

// ----- SAVE (add/update) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $name     = trim($_POST['name'] ?? '');
    $area     = trim($_POST['area'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $gst_no   = trim($_POST['gst_no'] ?? '');
    $phone_no = trim($_POST['phone_no'] ?? '');

    if ($id > 0) {
        // update
        $stmt = $conn->prepare(
            "UPDATE suppliers
             SET name=?, area=?, address=?, gst_no=?, phone_no=?
             WHERE id=?"
        );
        $stmt->bind_param('sssssi',
            $name, $area, $address, $gst_no, $phone_no, $id
        );
        $msg = 'Supplier updated successfully.';
    } else {
        // insert
        $stmt = $conn->prepare(
            "INSERT INTO suppliers (name, area, address, gst_no, phone_no)
             VALUES (?,?,?,?,?)"
        );
        $stmt->bind_param('sssss',
            $name, $area, $address, $gst_no, $phone_no
        );
        $msg = 'Supplier added successfully.';
    }

    $stmt->execute();
    $stmt->close();
    $edit = null;
}

// ----- LOAD DATA FOR EDIT -----
if (isset($_GET['edit'])) {
    $id   = (int)$_GET['edit'];
    $resE = $conn->query("SELECT * FROM suppliers WHERE id = {$id} LIMIT 1");
    $edit = $resE->fetch_assoc();
} else {
    $edit = null;
}

// ----- DELETE -----
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM suppliers WHERE id = {$id} LIMIT 1");
    header('Location: supplier_form.php');
    exit;
}

// ----- LIST -----
$res = $conn->query("SELECT * FROM suppliers ORDER BY id DESC");
?>
<?php include 'header.php'; ?>

<div class="tp-panel">
    <h3>Supplier Master</h3>

    <?php if (!empty($msg)): ?>
        <p style="color:green;"><?= htmlspecialchars($msg) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="id"
               value="<?= $edit ? htmlspecialchars($edit['id']) : '' ?>">

        <div class="form-row">
            <label>Name</label>
            <input name="name" required
                   value="<?= $edit ? htmlspecialchars($edit['name']) : '' ?>">
        </div>

        <div class="form-row">
            <label>Area</label>
            <input name="area" required
                   value="<?= $edit ? htmlspecialchars($edit['area']) : '' ?>">
        </div>

        <div class="form-row">
            <label>Address</label>
            <input name="address"
                   value="<?= $edit ? htmlspecialchars($edit['address']) : '' ?>">
        </div>

        <div class="form-row">
            <label>GST No</label>
            <input name="gst_no"
                   value="<?= $edit ? htmlspecialchars($edit['gst_no']) : '' ?>">
        </div>

        <div class="form-row">
            <label>Phone</label>
            <input name="phone_no"
                   value="<?= $edit ? htmlspecialchars($edit['phone_no']) : '' ?>">
        </div>

        <button class="btn" type="submit">
            <?= $edit ? 'Update' : 'Save' ?>
        </button>
    </form>

    <table class="table">
        <tr>
            <th>Id</th>
            <th>Name</th>
            <th>Area</th>
            <th>Phone</th>
            <th>Actions</th>
        </tr>
        <?php while ($s = $res->fetch_assoc()): ?>
            <tr>
                <td><?= $s['id'] ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= htmlspecialchars($s['area']) ?></td>
                <td><?= htmlspecialchars($s['phone_no']) ?></td>
                <td>
                    <a class="btn btn-secondary"
                       href="supplier_form.php?edit=<?= $s['id'] ?>">Edit</a>

                    <a class="btn btn-secondary" style="background:#b91c1c"
                       href="supplier_form.php?delete=<?= $s['id'] ?>"
                       onclick="return confirm('Delete this supplier?');">
                       Delete
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>

<?php include 'footer.php'; ?>
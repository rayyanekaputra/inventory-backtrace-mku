<?php
$conn = new mysqli("localhost", "root", "", "rebag");
$selected_doc = isset($_GET['doc']) ? $_GET['doc'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Internal Rebag Trace Tool</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        body { background:#f8f9fa; padding:20px; }
        .trace-card { border-left:5px solid #0d6efd; margin-bottom:20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .qty-in { color:green; font-weight:bold; }
        .qty-out { color:red; font-weight:bold; }
        #loader-overlay { position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(255,255,255,0.9);z-index:9999;display:flex;align-items:center;justify-content:center; }
    </style>
</head>
<body>

<div id="loader-overlay"><div class="text-center"><div class="spinner-border text-primary" style="width:3rem;height:3rem;"></div><p class="mt-3">Connecting to 2023 Database...</p></div></div>

<div class="container-fluid">
    <h2 class="mb-4">📦 Inventory Backtrace Tool</h2>

    <?php if ($selected_doc): 
        // Summary Calculation
        $stmt_sum = $conn->prepare("SELECT SUM(qty_in) as t_in, SUM(qty_out) as t_out FROM rebag WHERE no_doc = ?");
        $stmt_sum->bind_param("s", $selected_doc);
        $stmt_sum->execute();
        $sums = $stmt_sum->get_result()->fetch_assoc();
    ?>
    <div class="card trace-card">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <strong>Tracing Batch: <?php echo htmlspecialchars($selected_doc); ?></strong>
            <a href="/cross_check_rebag" class="btn btn-sm btn-light">Close</a>
        </div>
        
        <div class="card-body">
            <div class="alert alert-secondary py-2 mb-3">
                <b>Summary:</b> In: <?php echo number_format($sums['t_in'],2); ?> | Out: <?php echo number_format($sums['t_out'],2); ?> | 
                <b>Shrinkage:</b> <span class="text-danger"><?php echo number_format($sums['t_out'] - $sums['t_in'], 2); ?></span>
            </div>
            <table class="table table-sm table-bordered">
                <thead class="table-light">
                    <tr><th>Item Code</th><th>Item Name</th><th>Qty In</th><th>Qty Out</th><th>UOM</th><th>Staff</th></tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $conn->prepare("SELECT * FROM rebag WHERE no_doc = ? ORDER BY qty_in DESC");
                    $stmt->bind_param("s", $selected_doc);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    while($item = $res->fetch_assoc()): ?>
                    <tr>
                        <td><code><?php echo $item['kode_item']; ?></code></td>
                        <td><?php echo $item['nama_item']; ?></td>
                        <td class="qty-in"><?php echo $item['qty_in'] > 0 ? "+".$item['qty_in'] : "-"; ?></td>
                        <td class="qty-out"><?php echo $item['qty_out'] > 0 ? "-".$item['qty_out'] : "-"; ?></td>
                        <td><?php echo $item['uom']; ?></td>
                        <td><span class="badge bg-secondary"><?php echo $item['oleh']; ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <table id="mainTable" class="table table-hover w-100">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Doc Code</th>
                        <th>Item Name</th>
                        <th>Remark</th>
                        <th>Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function(){
    var table = $('#mainTable').DataTable({
        "processing": true,
        "serverSide": true,
        "ajax": "fetch_data.php",
        "order": [[0, "desc"]],
        "pageLength": 10,
        "search": {"search": "<?php echo $search_query; ?>"}, // Keeps your search active after tracing
        "columns": [
            { "data": "tanggal" },
            { "data": "no_doc" },
            { "data": "nama_item" },
            { "data": "keterangan" },
            { "data": "action", "orderable": false }
        ],
        "language": {
    "search": "Quick Search (Remark/Doc/Item):",
    "zeroRecords": "No matching records found - try a different remark"
},
        "initComplete": function() {
            $('#loader-overlay').fadeOut();
        }
    });
});
</script>
</body>
</html>
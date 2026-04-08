<?php
// 1. Connection
$conn = new mysqli("localhost", "root", "", "rebag");
if ($conn->connect_error) die(json_encode(['error' => 'Conn Failed']));

// 2. Parameters from DataTables
$draw   = isset($_GET['draw']) ? intval($_GET['draw']) : 0;
$start  = isset($_GET['start']) ? intval($_GET['start']) : 0;
$limit  = isset($_GET['length']) ? intval($_GET['length']) : 10;
$search = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';

// 3. IMPROVED SEARCH LOGIC
$where = " WHERE 1=1 ";
if (!empty($search)) {
    $s = $conn->real_escape_string($search);
    // This looks at Doc Number, Item Name, Item Code, AND the Remark (keterangan)
    $where .= " AND (
        no_doc LIKE '%$s%' 
        OR nama_item LIKE '%$s%' 
        OR kode_item LIKE '%$s%' 
        OR keterangan LIKE '%$s%'
    ) ";
}

// 4. Count Totals (Optimized for speed)
$totalData = $conn->query("SELECT COUNT(*) FROM rebag")->fetch_row()[0];
$totalFiltered = $conn->query("SELECT COUNT(*) FROM rebag $where")->fetch_row()[0];

// 5. Fetch Page Data
// We use a LEFT JOIN just in case some items in the rebag table don't exist in data_item
$sql = "SELECT * FROM rebag $where ORDER BY tanggal DESC LIMIT $start, $limit";
$result = $conn->query($sql);

$data = [];
while($row = $result->fetch_assoc()) {
    // If remark is empty, show a placeholder so the table doesn't look broken
    $remark = !empty($row['keterangan']) ? htmlspecialchars($row['keterangan']) : '<i class="text-muted">No Remark</i>';
    
    $data[] = [
        "tanggal"    => $row['tanggal'],
        "no_doc"     => "<strong>" . $row['no_doc'] . "</strong>",
        "nama_item"  => $row['nama_item'],
        "keterangan" => "<small>" . $remark . "</small>",
        "action"     => '<a href="?doc='.$row['no_doc'].'&search='.urlencode($search).'" class="btn btn-sm btn-outline-primary">Trace Batch</a>'
    ];
}

// 6. Output JSON
echo json_encode([
    "draw"            => $draw,
    "recordsTotal"    => intval($totalData),
    "recordsFiltered" => intval($totalFiltered),
    "data"            => $data
]);
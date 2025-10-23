<?php
// File: api.php
header('Content-Type: application/json');
require_once 'db_koneksi.php'; // Asumsi file ini berisi koneksi database ($conn)

// Menerima parameter filter dari AJAX
$gender = $_GET['gender'] ?? 'Semua';
$agama = $_GET['agama'] ?? 'Semua';
$pekerjaan = $_GET['pekerjaan'] ?? 'Semua';
// !!! Ditambahkan: Menerima parameter kecamatan
$kecamatan = $_GET['kecamatan'] ?? 'Semua';

$whereClauses = [];
$params = [];
$types = '';

// 1. Filter Jenis Kelamin
if ($gender !== 'Semua') {
    $whereClauses[] = "jenis_kelamin = ?";
    $params[] = $gender;
    $types .= 's';
}

// 2. Filter Agama
if ($agama !== 'Semua') {
    $whereClauses[] = "agama = ?";
    $params[] = $agama;
    $types .= 's';
}

// 3. Filter Pekerjaan
if ($pekerjaan !== 'Semua') {
    $whereClauses[] = "pekerjaan = ?";
    $params[] = $pekerjaan;
    $types .= 's';
}

// 4. Filter Kecamatan
if ($kecamatan !== 'Semua') {
    $whereClauses[] = "kecamatan = ?";
    $params[] = $kecamatan;
    $types .= 's';
}


// Bangun kueri SQL
$sql = "SELECT * FROM data_penduduk";
if (!empty($whereClauses)) {
    $sql .= " WHERE " . implode(" AND ", $whereClauses);
}
$sql .= " ORDER BY nama ASC"; 

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die(json_encode(["error" => "Error prepare: " . $conn->error, "query" => $sql]));
}

// Bind parameter jika ada
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();


// ----------------------------------------------------
// 2. Penghitungan Statistik (Untuk Charts dan Cards)
// ----------------------------------------------------

$genderStats = [];
$agamaStats = [];
$pekerjaanStats = [];
$statusStats = [];

foreach ($data as $row) {
    // Stat Jenis Kelamin
    $jk = trim($row['jenis_kelamin']) ?: 'Tidak Diketahui';
    $genderStats[$jk] = ($genderStats[$jk] ?? 0) + 1;
    
    // Stat Agama
    $ag = trim($row['agama']) ?: 'Tidak Diketahui';
    $agamaStats[$ag] = ($agamaStats[$ag] ?? 0) + 1;
    
    // Stat Pekerjaan
    $pk = trim($row['pekerjaan']) ?: 'Tidak Diketahui';
    $pekerjaanStats[$pk] = ($pekerjaanStats[$pk] ?? 0) + 1;
    
    // Stat Status Kawin
    $sk = trim($row['status_kawin']) ?: 'Tidak Diketahui';
    $statusStats[$sk] = ($statusStats[$sk] ?? 0) + 1;
}


// ----------------------------------------------------
// 3. Output JSON
// ----------------------------------------------------

$response = [
    "totalData" => count($data),
    "data" => $data,
    "genderStats" => $genderStats,
    "agamaStats" => $agamaStats,
    "pekerjaanStats" => $pekerjaanStats,
    "statusStats" => $statusStats,
    "genderCategoryCount" => count($genderStats),
    "agamaCategoryCount" => count($agamaStats),
    "pekerjaanCategoryCount" => count($pekerjaanStats),
];

echo json_encode($response);

$conn->close();
?>
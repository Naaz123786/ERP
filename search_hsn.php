<?php
/**
 * search_hsn.php — powers the "Search HSN" autocomplete box on the Add/Edit
 * Item screen. Searches a local reference file (data/hsn_codes.json).
 */

header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$q = trim($_GET['q'] ?? '');
if ($q === '' || mb_strlen($q) < 2) {
    echo json_encode(['success' => true, 'results' => []]);
    exit();
}

$jsonPath = __DIR__ . '/data/hsn_codes.json';
if (!file_exists($jsonPath)) {
    $jsonPath = __DIR__ . '/hsn_codes.json';
}
if (!file_exists($jsonPath)) {
    echo json_encode(['success' => false, 'error' => 'HSN reference file missing.']);
    exit();
}

$all = json_decode(file_get_contents($jsonPath), true);
if (!is_array($all)) {
    echo json_encode(['success' => false, 'error' => 'HSN reference file is corrupted']);
    exit();
}

$qLower = mb_strtolower($q);
$results = [];

foreach ($all as $row) {
    $code = trim($row['code'] ?? '');
    $desc = $row['desc'] ?? '';
    
    // 🚀 THE FIX: Automatically pad any short HSN codes to 6 digits!
    if (strlen($code) > 0 && strlen($code) < 6) {
        $code = str_pad($code, 6, "0", STR_PAD_RIGHT);
    }

    $codeMatch = strpos($code, $q) === 0;
    $descMatch = strpos(mb_strtolower($desc), $qLower) !== false;
    
    if ($codeMatch || $descMatch) {
        $results[] = ['code' => $code, 'desc' => $desc];
    }
    
    if (count($results) >= 20) break; 
}

echo json_encode(['success' => true, 'results' => $results]);
<?php
session_start();
include("config.php");
$userData = null;
if (isset($_SESSION['username'])) {
    $username = $_SESSION['username'];
    $sql = "SELECT * FROM user WHERE user_nama = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $userData = $result->fetch_assoc();
    }
    $stmt->close();
}
$searchQuery = "";
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $searchQuery = trim($_GET['search']);
}
if (empty($searchQuery)) {
    $sqlLatest = "SELECT * FROM komik ORDER BY created_at DESC LIMIT 10";
    $stmtLatest = $conn->prepare($sqlLatest);
    $stmtLatest->execute();
    $resultLatest = $stmtLatest->get_result();
    $latestKomik = [];
    if ($resultLatest->num_rows > 0) {
        while ($row = $resultLatest->fetch_assoc()) {
            $latestKomik[] = $row;
        }
    }
    $stmtLatest->close();
} else {
    $latestKomik = []; 
}
$limit = 18;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$offset = ($page - 1) * $limit;
$totalKomik = 0;
if (!empty($searchQuery)) {
    $countSql = "SELECT COUNT(DISTINCT k.id) as total FROM komik k 
                 LEFT JOIN komik_genre kg ON k.id = kg.komik_id 
                 LEFT JOIN genre g ON kg.genre_id = g.id 
                 WHERE k.judul LIKE ? OR k.pengarang LIKE ? OR g.nama LIKE ?";
    $stmtCount = $conn->prepare($countSql);
    $searchTerm = "%" . $searchQuery . "%";
    $stmtCount->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
    $stmtCount->execute();
    $resultCount = $stmtCount->get_result();
    if ($row = $resultCount->fetch_assoc()) {
         $totalKomik = (int)$row['total'];
    }
    $stmtCount->close();
} else {
    $countSql = "SELECT COUNT(*) as total FROM komik";
    $resultCount = $conn->query($countSql);
    if ($resultCount) {
        $row = $resultCount->fetch_assoc();
        $totalKomik = (int)$row['total'];
    }
}
$totalPages = ceil($totalKomik / $limit);
if (!empty($searchQuery)) {
    $sql = "SELECT DISTINCT k.* FROM komik k 
            LEFT JOIN komik_genre kg ON k.id = kg.komik_id 
            LEFT JOIN genre g ON kg.genre_id = g.id 
            WHERE k.judul LIKE ? OR k.pengarang LIKE ? OR g.nama LIKE ? 
            ORDER BY k.created_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $searchTerm = "%" . $searchQuery . "%";
    $stmt->bind_param("sssii", $searchTerm, $searchTerm, $searchTerm, $limit, $offset);
} else {
    $sql = "SELECT * FROM komik ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();
$komikData = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $komikData[] = $row;
    }
}
$stmt->close();
$conn->close();
?>

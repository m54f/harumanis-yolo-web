<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../index.php?page=samples');
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id) {
    // Penghapusan dibatasi jika sudah memiliki data terkait karena foreign key.
    $stmt = $pdo->prepare("DELETE FROM mango_samples WHERE id = ?");
    try { $stmt->execute([$id]); } catch (PDOException $e) {
        $_SESSION['flash_error'] = 'Sampel tidak dapat dihapus karena sudah memiliki data terkait.';
    }
}
redirect('../index.php?page=samples');

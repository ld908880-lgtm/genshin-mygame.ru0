<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$dict_id = (int)($_GET['dict_id'] ?? 0);
$item_id = (int)($_GET['item_id'] ?? 0);

try {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("SELECT table_name FROM dictionaries WHERE id = ?");
    $stmt->execute([$dict_id]);
    $dict = $stmt->fetch();
    
    if (!$dict) {
        throw new Exception('Справочник не найден');
    }
    
    $pdo->prepare("DELETE FROM `{$dict['table_name']}` WHERE id = ?")->execute([$item_id]);
    setFlash('success', 'Запись удалена.');
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('dictionaries/view.php?id=' . $dict_id));
exit;
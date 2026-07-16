<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . adminUrl('pages/'));
    exit;
}

try {
    $pdo = getDB();
    
    $id             = $_POST['id'] ?? null;
    $template_id    = (int)$_POST['template_id'];
    $title          = trim($_POST['title']);
    $slug           = trim(strtolower($_POST['slug']));
    $content        = trim($_POST['content']); // Сохраняем как есть (админ доверенное лицо)
    $meta_title     = trim($_POST['meta_title']);
    $meta_desc      = trim($_POST['meta_description']);
    $sort_order     = (int)($_POST['sort_order'] ?? 0);
    $is_published   = isset($_POST['is_published']) ? 1 : 0;

    // Валидация slug
    if ($slug === '' || !preg_match('/^[a-z0-9\-]+$/', $slug)) {
        throw new Exception('URL-адрес (slug) может содержать только латинские буквы, цифры и дефисы.');
    }

    // Проверка уникальности slug
    $stmt = $pdo->prepare("SELECT id FROM pages WHERE slug = ? AND id != ?");
    $stmt->execute([$slug, $id ?? 0]);
    if ($stmt->fetch()) {
        throw new Exception('Страница с таким URL-адресом уже существует.');
    }

    if ($id) {
        // UPDATE
        $sql = "UPDATE pages SET template_id=?, title=?, slug=?, content=?, meta_title=?, meta_description=?, sort_order=?, is_published=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$template_id, $title, $slug, $content, $meta_title, $meta_desc, $sort_order, $is_published, $id]);
        setFlash('success', 'Страница успешно обновлена!');
    } else {
        // INSERT
        $sql = "INSERT INTO pages (template_id, title, slug, content, meta_title, meta_description, sort_order, is_published) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$template_id, $title, $slug, $content, $meta_title, $meta_desc, $sort_order, $is_published]);
        setFlash('success', 'Страница успешно создана!');
    }

} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('pages/'));
exit;
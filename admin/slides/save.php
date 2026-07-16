<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . adminUrl('slides/'));
    exit;
}

try {
    $pdo = getDB();

    $id = $_POST['id'] ?? null;
    $title = trim($_POST['title']);
    $subtitle = trim($_POST['subtitle']);
    $link_url = trim($_POST['link_url']);
    $sort_order = (int) ($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    $image_path = null;

    // Обработка загрузки изображения для десктопа
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../images/slider/';  // ← исправлено
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileTmp = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($fileExt, ['jpg', 'jpeg', 'png'])) {
            throw new Exception('Разрешены только файлы JPG и PNG.');
        }

        $newFileName = 'slide_' . ($id ?? 'new') . '_' . time() . '.' . $fileExt;
        $destination = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmp, $destination)) {
            $image_path = 'images/slider/' . $newFileName;  // ← исправлено

            if ($id) {
                $oldStmt = $pdo->prepare("SELECT image_path FROM slides WHERE id = ?");
                $oldStmt->execute([$id]);
                $oldRow = $oldStmt->fetch();
                if ($oldRow && $oldRow['image_path']) {
                    $oldFile = __DIR__ . '/../../' . $oldRow['image_path'];
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }
            }
        } else {
            throw new Exception('Не удалось сохранить загруженный файл.');
        }
    }

    // Обработка загрузки изображения для мобильных
    $image_mobile_path = null;
    if (isset($_FILES['image_mobile']) && $_FILES['image_mobile']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../images/slider/';  // ← исправлено

        $fileTmp = $_FILES['image_mobile']['tmp_name'];
        $fileName = $_FILES['image_mobile']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($fileExt, ['jpg', 'jpeg', 'png'])) {
            throw new Exception('Разрешены только файлы JPG и PNG.');
        }

        $newFileName = 'slide_mobile_' . ($id ?? 'new') . '_' . time() . '.' . $fileExt;
        $destination = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmp, $destination)) {
            $image_mobile_path = 'images/slider/' . $newFileName;  // ← исправлено

            if ($id) {
                $oldStmt = $pdo->prepare("SELECT image_mobile_path FROM slides WHERE id = ?");
                $oldStmt->execute([$id]);
                $oldRow = $oldStmt->fetch();
                if ($oldRow && $oldRow['image_mobile_path']) {
                    $oldFile = __DIR__ . '/../../' . $oldRow['image_mobile_path'];
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }
            }
        } else {
            throw new Exception('Не удалось сохранить мобильное изображение.');
        }
    }

    if ($id) {
        // UPDATE
        if ($image_path && $image_mobile_path) {
            $sql = "UPDATE slides SET title=?, subtitle=?, image_path=?, image_mobile_path=?, link_url=?, sort_order=?, is_active=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $subtitle, $image_path, $image_mobile_path, $link_url, $sort_order, $is_active, $id]);
        } elseif ($image_path) {
            $sql = "UPDATE slides SET title=?, subtitle=?, image_path=?, link_url=?, sort_order=?, is_active=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $subtitle, $image_path, $link_url, $sort_order, $is_active, $id]);
        } elseif ($image_mobile_path) {
            $sql = "UPDATE slides SET title=?, subtitle=?, image_mobile_path=?, link_url=?, sort_order=?, is_active=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $subtitle, $image_mobile_path, $link_url, $sort_order, $is_active, $id]);
        } else {
            $sql = "UPDATE slides SET title=?, subtitle=?, link_url=?, sort_order=?, is_active=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $subtitle, $link_url, $sort_order, $is_active, $id]);
        }
        setFlash('success', 'Слайд успешно обновлён!');
    } else {
        // INSERT
        if (!$image_path) {
            throw new Exception('Необходимо загрузить изображение для нового слайда.');
        }
        $sql = "INSERT INTO slides (title, subtitle, image_path, image_mobile_path, link_url, sort_order, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $subtitle, $image_path, $image_mobile_path, $link_url, $sort_order, $is_active]);
        setFlash('success', 'Слайд успешно добавлен!');
    }

} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('slides/'));
exit;
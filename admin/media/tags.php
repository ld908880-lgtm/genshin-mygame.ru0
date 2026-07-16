<?php
require_once __DIR__ . '/../config.php';
requireAuth();
$pageTitle = 'Управление тегами';

try {
    $pdo = getDB();
    // Обработка действий
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $code = trim(strtolower($_POST['code'] ?? ''));

            if ($name && $code) {
                $stmt = $pdo->prepare("INSERT INTO media_tags (name, code) VALUES (?, ?)");
                $stmt->execute([$name, $code]);
                setFlash('success', "Тег «{$name}» создан!");
            } else {
                setFlash('danger', 'Заполните все поля');
            }
        } elseif ($action === 'delete') {
            $tagId = (int) ($_POST['tag_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM media_tags WHERE id = ?");
            $stmt->execute([$tagId]);
            setFlash('success', 'Тег удалён');
        }

        header('Location: ' . adminUrl('media/tags.php'));
        exit;
    }

    // Получаем все теги с количеством файлов
    $tags = $pdo->query("
    SELECT t.*, COUNT(mtr.media_id) as file_count
    FROM media_tags t
    LEFT JOIN media_tag_relations mtr ON t.id = mtr.tag_id
    GROUP BY t.id
    ORDER BY t.name ASC
")->fetchAll();
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
    $tags = [];
}
include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780">
                        <i class="fas fa-tags"></i> Управление тегами
                    </h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('media/') ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> К медиа-библиотеке
                    </a>
                </div>
            </div>
        </div>
    </div>
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Добавление тега -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Добавить тег</h3>
                        </div>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="add">
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Название *</label>
                                    <input type="text" name="name" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label>Код (латиница) *</label>
                                    <input type="text" name="code" class="form-control" required pattern="[a-z0-9_]+">
                                    <small class="text-muted">Используется в URL</small>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-success btn-block">
                                    <i class="fas fa-plus"></i> Создать тег
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Список тегов -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Все теги</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($tags)): ?>
                                <p class="text-muted text-center">Теги не созданы</p>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($tags as $tag): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="border rounded p-3" style="background: rgba(56,166,194,0.1);">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h5 class="mb-1">
                                                            <i class="fas fa-tag text-info"></i>
                                                            <?= e($tag['name']) ?>
                                                        </h5>
                                                        <small class="text-muted">
                                                            <code><?= e($tag['code']) ?></code>
                                                        </small>
                                                    </div>
                                                    <div class="text-right">
                                                        <span class="badge badge-info"><?= $tag['file_count'] ?> файлов</span>
                                                        <br>
                                                        <a href="<?= adminUrl('media/?tag=' . urlencode($tag['code'])) ?>"
                                                            class="btn btn-sm btn-info mt-2" title="Просмотреть файлы">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                                <form method="POST" action="" class="d-inline"
                                                    onsubmit="return confirm('Удалить тег? Файлы потеряют этот тег.');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="tag_id" value="<?= $tag['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger float-right ml-2">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
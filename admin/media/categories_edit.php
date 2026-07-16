<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$id = (int)($_GET['id'] ?? 0);

try {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("SELECT * FROM media_categories WHERE id = ?");
    $stmt->execute([$id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        setFlash('danger', 'Категория не найдена');
        header('Location: ' . adminUrl('media/categories.php'));
        exit;
    }
    
    // Получаем все корневые категории для выбора родителя
    $parentCategories = $pdo->query("
        SELECT id, name FROM media_categories 
        WHERE parent_id IS NULL AND id != {$id}
        ORDER BY sort_order ASC
    ")->fetchAll();
    
    $pageTitle = 'Редактирование категории: ' . $category['name'];
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
    header('Location: ' . adminUrl('media/categories.php'));
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0" style="color:#FFD780">
                <i class="fas fa-edit"></i> Редактирование категории
            </h1>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="<?= adminUrl('media/categories_save.php') ?>" method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= $category['id'] ?>">
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Основные параметры</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Название категории *</label>
                                    <input type="text" name="name" class="form-control" 
                                           value="<?= e($category['name']) ?>" required>
                                </div>

                                <div class="form-group">
                                    <label>Код (латиница) *</label>
                                    <input type="text" name="code" class="form-control" 
                                           value="<?= e($category['code']) ?>" required 
                                           pattern="[a-z0-9_]+" 
                                           <?= $category['parent_id'] ? '' : 'readonly' ?>>
                                    <small class="text-muted">
                                        <?= $category['parent_id'] ? 'Код подкатегории можно изменить' : 'Код корневой категории изменять не рекомендуется' ?>
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label>Имя папки *</label>
                                    <input type="text" name="folder_name" class="form-control" 
                                           value="<?= e($category['folder_name']) ?>" required>
                                    <small class="text-muted">Папка в директории images/</small>
                                </div>

                                <div class="form-group">
                                    <label>Описание</label>
                                    <textarea name="description" class="form-control" rows="3"><?= e($category['description']) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Дополнительно</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Иконка (FontAwesome)</label>
                                    <input type="text" name="icon" class="form-control" 
                                           value="<?= e($category['icon']) ?>" 
                                           placeholder="fas fa-folder">
                                    <small class="text-muted">
                                        <a href="https://fontawesome.com/icons" target="_blank">Выбрать иконку</a>
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label>Родительская категория</label>
                                    <select name="parent_id" class="form-control">
                                        <option value="0">— Корневая категория —</option>
                                        <?php foreach ($parentCategories as $parent): ?>
                                            <option value="<?= $parent['id'] ?>" 
                                                    <?= $category['parent_id'] == $parent['id'] ? 'selected' : '' ?>>
                                                <?= e($parent['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Порядок сортировки</label>
                                    <input type="number" name="sort_order" class="form-control" 
                                           value="<?= $category['sort_order'] ?>">
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" 
                                               id="is_active" name="is_active" value="1" 
                                               <?= $category['is_active'] ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="is_active">
                                            Активна
                                        </label>
                                    </div>
                                    <small class="text-muted">Неактивные категории не отображаются в списках</small>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-success btn-block btn-lg">
                                    <i class="fas fa-save"></i> Сохранить изменения
                                </button>
                                <a href="<?= adminUrl('media/categories.php') ?>" class="btn btn-secondary btn-block">
                                    <i class="fas fa-times"></i> Отмена
                                </a>
                            </div>
                        </div>

                        <?php if ($category['parent_id'] === null): ?>
                            <div class="card card-warning">
                                <div class="card-header">
                                    <h3 class="card-title">Статистика</h3>
                                </div>
                                <div class="card-body">
                                    <?php
                                   $stmt = $pdo->prepare("
                                        SELECT COUNT(*) 
                                        FROM media 
                                        WHERE category_id = ? 
                                        OR category_id IN (
                                            SELECT id FROM media_categories 
                                            WHERE parent_id = ?
                                        )
                                    ");
                                    $stmt->execute([$category['id'], $category['id']]);
                                    $fileCount = $stmt->fetchColumn();
                                    
                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM media_categories WHERE parent_id = ?");
                                    $stmt->execute([$category['id']]);
                                    $subcatCount = $stmt->fetchColumn();
                                    ?>
                                    <p><i class="fas fa-file"></i> Файлов: <strong><?= $fileCount ?></strong></p>
                                    <p><i class="fas fa-folder"></i> Подкатегорий: <strong><?= $subcatCount ?></strong></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
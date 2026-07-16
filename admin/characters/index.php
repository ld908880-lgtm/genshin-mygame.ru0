<?php
require_once __DIR__ . '/../config.php';
requireAuth();
$pageTitle = 'Управление персонажами';

// Параметры пагинации и поиска
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;
$search = trim($_GET['search'] ?? '');
$filterElement = $_GET['element'] ?? '';
$filterRegion = $_GET['region'] ?? '';
$filterRarity = $_GET['rarity'] ?? '';

try {
    $pdo = getDB();
    
    // Получаем справочники для фильтров
    $elements = $pdo->query("SELECT id, name_ru FROM elements ORDER BY sort_order")->fetchAll();
    $regions = $pdo->query("SELECT id, name_ru FROM regions ORDER BY sort_order")->fetchAll();
    $rarities = $pdo->query("SELECT DISTINCT stars FROM rarities ORDER BY stars DESC")->fetchAll();
    
    // Формируем базовый запрос
    $sql = "
        SELECT 
            c.id, c.name_ru, c.name_en, c.slug, c.is_visible, c.icon_path,
            e.name_ru AS element_name,
            reg.name_ru AS region_name,
            r.stars AS rarity_stars
        FROM characters c
        LEFT JOIN elements e ON c.element_id = e.id
        LEFT JOIN regions reg ON c.region_id = reg.id
        LEFT JOIN rarities r ON c.rarity_id = r.id
        WHERE 1=1
    ";
    $params = [];
    
    // Поиск по имени
    if ($search !== '') {
        $sql .= " AND (c.name_ru LIKE :search OR c.name_en LIKE :search)";
        $params[':search'] = "%{$search}%";
    }
    
    // Фильтр по стихии
    if ($filterElement !== '') {
        $sql .= " AND c.element_id = :element";
        $params[':element'] = $filterElement;
    }
    
    // Фильтр по региону
    if ($filterRegion !== '') {
        $sql .= " AND c.region_id = :region";
        $params[':region'] = $filterRegion;
    }
    
    // Фильтр по редкости
    if ($filterRarity !== '') {
        $sql .= " AND c.rarity_id IN (SELECT id FROM rarities WHERE stars = :rarity)";
        $params[':rarity'] = $filterRarity;
    }
    
    // Считаем общее количество для пагинации
    $countSql = "SELECT COUNT(*) FROM (" . str_replace("SELECT \n            c.id,", "SELECT \n            1,", $sql) . ") as count_table";
    $stmt = $pdo->prepare($countSql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $totalChars = $stmt->fetchColumn();
    $totalPages = ceil($totalChars / $perPage);
    
    // Добавляем сортировку и лимит
    $sql .= " ORDER BY c.name_ru ASC LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    
    $characters = $stmt->fetchAll();
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка базы данных: ' . $e->getMessage());
    $characters = [];
    $elements = [];
    $regions = [];
    $rarities = [];
    $totalPages = 0;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780">
                        <i class="fas fa-users"></i> Персонажи
                        <small class="text-muted">(<?= $totalChars ?>)</small>
                    </h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('characters/edit.php') ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Добавить персонажа
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Фильтры -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="" class="form-inline">
                        <div class="form-group mr-2 mb-2">
                            <input type="text" name="search" class="form-control form-control-sm" 
                                   placeholder="Поиск по имени..." value="<?= e($search) ?>">
                        </div>
                        
                        <div class="form-group mr-2 mb-2">
                            <select name="element" class="form-control form-control-sm">
                                <option value="">Все стихии</option>
                                <?php foreach ($elements as $el): ?>
                                    <option value="<?= $el['id'] ?>" <?= $filterElement == $el['id'] ? 'selected' : '' ?>>
                                        <?= e($el['name_ru']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group mr-2 mb-2">
                            <select name="region" class="form-control form-control-sm">
                                <option value="">Все регионы</option>
                                <?php foreach ($regions as $reg): ?>
                                    <option value="<?= $reg['id'] ?>" <?= $filterRegion == $reg['id'] ? 'selected' : '' ?>>
                                        <?= e($reg['name_ru']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group mr-2 mb-2">
                            <select name="rarity" class="form-control form-control-sm">
                                <option value="">Все редкости</option>
                                <?php foreach ($rarities as $rar): ?>
                                    <option value="<?= $rar['stars'] ?>" <?= $filterRarity == $rar['stars'] ? 'selected' : '' ?>>
                                        <?= str_repeat('★', $rar['stars']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                            <i class="fas fa-filter"></i> Применить
                        </button>
                        <a href="<?= adminUrl('characters/') ?>" class="btn btn-sm btn-secondary mb-2">
                            <i class="fas fa-times"></i> Сбросить
                        </a>
                    </form>
                </div>
            </div>

            <!-- Таблица персонажей -->
            <div class="card">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Иконка</th>
                                <th>Имя (RU / EN)</th>
                                <th>Стихия</th>
                                <th>Регион</th>
                                <th>Редкость</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($characters)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fas fa-users fa-3x mb-3"></i>
                                        <p>Персонажи не найдены</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($characters as $char): ?>
                                    <tr>
                                        <td><?= $char['id'] ?></td>
                                        <td>
                                            <?php if ($char['icon_path']): ?>
                                                <img src="<?= siteUrl($char['icon_path']) ?>" 
                                                     alt="<?= e($char['name_ru']) ?>" 
                                                     width="40" height="40"
                                                     style="border-radius:5px; object-fit:cover;"
                                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2240%22 height=%2240%22%3E%3Crect fill=%22%23ccc%22 width=%2240%22 height=%2240%22/%3E%3Ctext fill=%22%23666%22 font-family=%22sans-serif%22 font-size=%2210%22 x=%2250%%22 y=%2250%%22 text-anchor=%22middle%22 dy=%22.3em%22>No Icon%3C/text%3E%3C/svg%3E'; this.onerror=null;">
                                            <?php else: ?>
                                                <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40'%3E%3Crect fill='%23ccc' width='40' height='40'/%3E%3Ctext fill='%23666' font-family='sans-serif' font-size='10' x='50%25' y='50%25' text-anchor='middle' dy='.3em'%3ENo Icon%3C/text%3E%3C/svg%3E" 
                                                     alt="No icon" width="40" height="40"
                                                     style="border-radius:5px;">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?= e($char['name_ru']) ?></strong><br>
                                            <small class="text-muted"><?= e($char['name_en']) ?></small>
                                        </td>
                                        <td><?= e($char['element_name'] ?? '—') ?></td>
                                        <td><?= e($char['region_name'] ?? '—') ?></td>
                                        <td>
                                            <?php for ($i = 0; $i < ($char['rarity_stars'] ?? 0); $i++): ?>
                                                <i class="fas fa-star text-warning" style="font-size:12px"></i>
                                            <?php endfor; ?>
                                        </td>
                                        <td>
                                            <?php if ($char['is_visible']): ?>
                                                <span class="badge badge-success">Виден</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Скрыт</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?= adminUrl('characters/edit.php?id=' . $char['id']) ?>" 
                                               class="btn btn-sm btn-info" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?= adminUrl('characters/delete.php?id=' . $char['id']) ?>" 
                                               class="btn btn-sm btn-danger" title="Удалить"
                                               onclick="return confirm('Вы уверены, что хотите удалить персонажа <?= e($char['name_ru']) ?>? Это действие нельзя отменить.');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Пагинация -->
                <?php if ($totalPages > 1): ?>
                    <div class="card-footer">
                        <nav>
                            <ul class="pagination mb-0 justify-content-center">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                        <i class="fas fa-chevron-left"></i> Назад
                                    </a>
                                </li>
                                
                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);
                                
                                if ($startPage > 1): ?>
                                    <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">1</a></li>
                                    <?php if ($startPage > 2): ?>
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($endPage < $totalPages): ?>
                                    <?php if ($endPage < $totalPages - 1): ?>
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    <?php endif; ?>
                                    <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $totalPages])) ?>"><?= $totalPages ?></a></li>
                                <?php endif; ?>
                                
                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                        Вперёд <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
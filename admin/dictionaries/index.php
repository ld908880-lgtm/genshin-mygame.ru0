<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Справочники';

try {
    $pdo = getDB();
    $dicts = $pdo->query("SELECT * FROM dictionaries ORDER BY sort_order ASC, name ASC")->fetchAll();
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка БД: ' . $e->getMessage());
    $dicts = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780">
                        <i class="fas fa-database"></i> Справочники
                    </h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('dictionaries/create.php') ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Новый справочник
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <?php if (empty($dicts)): ?>
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center">Справочники не найдены</div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($dicts as $dict): ?>
                        <?php
                        // Считаем количество записей в таблице справочника
                        try {
                            $count = $pdo->query("SELECT COUNT(*) FROM `{$dict['table_name']}`")->fetchColumn();
                        } catch (Throwable $e) {
                            $count = '—';
                        }
                        ?>
                        <div class="col-lg-3 col-md-4 col-sm-6">
                            <a href="<?= adminUrl('dictionaries/view.php?id=' . $dict['id']) ?>" 
                               class="card dict-card" 
                               style="text-decoration:none; color:#ccc; transition:all 0.2s;">
                                <div class="card-body text-center">
                                    <i class="<?= e($dict['icon']) ?>" style="font-size:48px; color:#38a6c2; margin-bottom:15px;"></i>
                                    <h5 class="card-title" style="color:#FFD780;"><?= e($dict['name']) ?></h5>
                                    <p class="text-muted small mb-2"><?= e($dict['description'] ?? '') ?></p>
                                    <div class="badge badge-info"><?= $count ?> записей</div>
                                    <?php if ($dict['is_system']): ?>
                                        <div class="badge badge-warning mt-1">системный</div>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<style>
.dict-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(56,166,194,0.3);
    border-color: #38a6c2 !important;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
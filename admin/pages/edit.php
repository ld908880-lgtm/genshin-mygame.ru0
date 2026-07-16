<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Редактирование страницы';
$pageData = null;
$isEdit = false;

try {
    $pdo = getDB();
    $templates = $pdo->query("SELECT id, name FROM page_templates ORDER BY id ASC")->fetchAll();

    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $isEdit = true;
        $pageTitle = 'Редактирование: ' . $pageTitle;
        $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $pageData = $stmt->fetch();
        
        if (!$pageData) {
            setFlash('danger', 'Страница не найдена');
            header('Location: ' . adminUrl('pages/'));
            exit;
        }
    }
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка БД: ' . $e->getMessage());
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0" style="color:#FFD780">
                <i class="fas fa-<?= $isEdit ? 'edit' : 'plus' ?>"></i> 
                <?= $isEdit ? 'Редактирование: ' . e($pageData['title']) : 'Новая страница' ?>
            </h1>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="<?= adminUrl('pages/save.php') ?>" method="POST">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $pageData['id'] ?>">
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card card-primary">
                            <div class="card-header"><h3 class="card-title">Содержимое страницы</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Заголовок страницы (H1) *</label>
                                    <input type="text" name="title" id="page_title" class="form-control" value="<?= e($pageData['title'] ?? '') ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>URL-адрес (Slug) *</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><?= siteUrl('/') ?></span>
                                        </div>
                                        <input type="text" name="slug" id="page_slug" class="form-control" value="<?= e($pageData['slug'] ?? '') ?>" required placeholder="naprimer-pravila-igry">
                                    </div>
                                    <small class="text-muted">Только латиница, цифры и дефисы. Генерируется автоматически из заголовка.</small>
                                </div>

                                <div class="form-group">
                                    <label>Текст страницы (поддерживает HTML)</label>
                                    <textarea name="content" class="form-control" rows="12" placeholder="<p>Введите текст здесь...</p>"><?= e($pageData['content'] ?? '') ?></textarea>
                                    <small class="text-muted">Вы можете использовать теги &lt;p&gt;, &lt;br&gt;, &lt;strong&gt;, &lt;ul&gt; и т.д.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card card-primary">
                            <div class="card-header"><h3 class="card-title">Настройки</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Шаблон страницы *</label>
                                    <select name="template_id" class="form-control" required>
                                        <option value="">Выберите шаблон...</option>
                                        <?php foreach ($templates as $tpl): ?>
                                            <option value="<?= $tpl['id'] ?>" <?= ($pageData['template_id'] ?? '') == $tpl['id'] ? 'selected' : '' ?>>
                                                <?= e($tpl['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Порядок сортировки</label>
                                    <input type="number" name="sort_order" class="form-control" value="<?= $pageData['sort_order'] ?? 0 ?>">
                                    <small class="text-muted">Меньшее число = выше в списке</small>
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_published" name="is_published" value="1" <?= ($pageData['is_published'] ?? 1) ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="is_published">Опубликовать на сайте</label>
                                    </div>
                                </div>

                                <hr>
                                <h6 class="text-muted">SEO (Мета-теги)</h6>
                                <div class="form-group">
                                    <label>Meta Title</label>
                                    <input type="text" name="meta_title" class="form-control" value="<?= e($pageData['meta_title'] ?? '') ?>" maxlength="200">
                                </div>
                                <div class="form-group">
                                    <label>Meta Description</label>
                                    <textarea name="meta_description" class="form-control" rows="3" maxlength="300"><?= e($pageData['meta_description'] ?? '') ?></textarea>
                                </div>

                                <hr>
                                <button type="submit" class="btn btn-success btn-block btn-lg">
                                    <i class="fas fa-save"></i> Сохранить страницу
                                </button>
                                <a href="<?= adminUrl('pages/') ?>" class="btn btn-secondary btn-block">
                                    <i class="fas fa-times"></i> Отмена
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
// Автоматическая транслитерация заголовка в slug
document.getElementById('page_title').addEventListener('input', function() {
    let slugInput = document.getElementById('page_slug');
    // Если slug уже был изменен вручную, не перезаписываем его (простая эвристика)
    if (slugInput.dataset.modified === "true") return;

    let text = this.value;
    // Простая транслитерация кириллицы
    const ru = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'yo','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'h','ц':'ts','ч':'ch','ш':'sh','щ':'sch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'};
    text = text.toLowerCase().replace(/[^a-zа-яё0-9\s-]/g, '').replace(/\s+/g, '-');
    let slug = '';
    for (let i = 0; i < text.length; i++) {
        slug += ru[text[i]] !== undefined ? ru[text[i]] : text[i];
    }
    slug = slug.replace(/-+/g, '-').replace(/^-|-$/g, '');
    slugInput.value = slug;
});

document.getElementById('page_slug').addEventListener('input', function() {
    this.dataset.modified = "true"; // Помечаем, что пользователь ввел slug вручную
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
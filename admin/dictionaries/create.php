<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Новый справочник';
include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0" style="color:#FFD780">
                <i class="fas fa-plus"></i> Создание нового справочника
            </h1>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="<?= adminUrl('dictionaries/save_dict.php') ?>" method="POST">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Основные параметры</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Название справочника *</label>
                            <input type="text" name="name" class="form-control" required 
                                   placeholder="Например: Типы врагов">
                            <small class="text-muted">Отображается в интерфейсе</small>
                        </div>

                        <div class="form-group">
                            <label>Код (латиница) *</label>
                            <input type="text" name="code" class="form-control" required 
                                   pattern="[a-z0-9_]+" placeholder="Например: enemy_types">
                            <small class="text-muted">Только латиница, цифры и подчёркивания. Будет использовано как имя таблицы.</small>
                        </div>

                        <div class="form-group">
                            <label>Описание</label>
                            <textarea name="description" class="form-control" rows="2" 
                                      placeholder="Краткое описание справочника"></textarea>
                        </div>

                        <div class="form-group">
                            <label>Иконка (FontAwesome)</label>
                            <input type="text" name="icon" class="form-control" value="fas fa-database" 
                                   placeholder="fas fa-database">
                            <small class="text-muted">
                                Выберите иконку на 
                                <a href="https://fontawesome.com/icons" target="_blank">fontawesome.com</a>
                            </small>
                        </div>

                        <div class="form-group">
                            <label>Порядок сортировки</label>
                            <input type="number" name="sort_order" class="form-control" value="0">
                        </div>

                        <hr>
                        <h5>Дополнительные поля</h5>
                        <p class="text-muted small">
                            По умолчанию создаются поля: <code>code</code>, <code>name_ru</code>, <code>icon</code>, <code>sort_order</code>.<br>
                            Вы можете добавить свои поля ниже (опционально).
                        </p>

                        <div id="custom-fields">
                            <!-- Сюда JS будет добавлять новые поля -->
                        </div>

                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addCustomField()">
                            <i class="fas fa-plus"></i> Добавить поле
                        </button>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-database"></i> Создать справочник
                        </button>
                        <a href="<?= adminUrl('dictionaries/') ?>" class="btn btn-secondary btn-lg">
                            <i class="fas fa-times"></i> Отмена
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
let fieldCounter = 0;

function addCustomField() {
    fieldCounter++;
    const container = document.getElementById('custom-fields');
    const div = document.createElement('div');
    div.className = 'form-row mb-2';
    div.innerHTML = `
        <div class="col-md-4">
            <input type="text" name="custom_field_name[]" class="form-control" 
                   placeholder="Имя поля (латиница)" pattern="[a-z0-9_]+">
        </div>
        <div class="col-md-4">
            <select name="custom_field_type[]" class="form-control">
                <option value="VARCHAR(255)">Текст (VARCHAR 255)</option>
                <option value="TEXT">Длинный текст (TEXT)</option>
                <option value="INT">Число (INT)</option>
                <option value="TINYINT(1)">Да/Нет (TINYINT)</option>
            </select>
        </div>
        <div class="col-md-3">
            <input type="text" name="custom_field_default[]" class="form-control" placeholder="Значение по умолчанию">
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-danger" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    container.appendChild(div);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
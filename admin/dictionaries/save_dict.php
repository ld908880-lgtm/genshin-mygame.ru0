<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . adminUrl('dictionaries/'));
    exit;
}

try {
    $pdo = getDB();
    $pdo->beginTransaction();
    
    // 1. Получаем и очищаем данные из формы
    $name        = trim($_POST['name']);
    $code        = trim(strtolower($_POST['code']));
    $description = trim($_POST['description'] ?? '');
    $icon        = trim($_POST['icon'] ?? 'fas fa-database');
    $sort_order  = (int)($_POST['sort_order'] ?? 0);
    
    // 2. Строгая валидация кода (только латиница, цифры и подчеркивание)
    // Это критически важно для безопасности, так как код используется в SQL-запросах CREATE TABLE
    if ($name === '') {
        throw new Exception('Название справочника не может быть пустым.');
    }
    if (!preg_match('/^[a-z0-9_]+$/', $code)) {
        throw new Exception('Код может содержать только строчные латинские буквы, цифры и подчёркивания.');
    }
    if (strlen($code) < 3 || strlen($code) > 30) {
        throw new Exception('Длина кода должна быть от 3 до 30 символов.');
    }
    
    // 3. Проверяем уникальность
    $stmt = $pdo->prepare("SELECT id FROM dictionaries WHERE code = ? OR table_name = ?");
    $stmt->execute([$code, 'dict_' . $code]);
    if ($stmt->fetch()) {
        throw new Exception('Справочник с таким кодом уже существует.');
    }
    
    // 4. Создаём таблицу для нового справочника
    // Используем префикс dict_ для изоляции от системных таблиц
    $tableName = 'dict_' . $code; 
    
    // Базовая структура таблицы (идентична стандартным справочникам)
    $sql = "CREATE TABLE `$tableName` (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(100) NOT NULL UNIQUE,
        name_ru VARCHAR(200) NOT NULL,
        icon VARCHAR(255) DEFAULT NULL,
        sort_order INT DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    
    // 5. Добавляем пользовательские поля (если они были указаны в форме)
    $customNames    = $_POST['custom_field_name']    ?? [];
    $customTypes    = $_POST['custom_field_type']    ?? [];
    $customDefaults = $_POST['custom_field_default'] ?? [];
    
    // Белый список разрешенных типов данных для безопасности
    $allowedTypes = ['VARCHAR(255)', 'TEXT', 'INT', 'TINYINT(1)', 'DECIMAL(10,2)'];
    
    for ($i = 0; $i < count($customNames); $i++) {
        $fieldName = trim(strtolower($customNames[$i] ?? ''));
        $fieldType = $customTypes[$i] ?? 'VARCHAR(255)';
        $default   = $customDefaults[$i] ?? '';
        
        // Пропускаем пустые поля
        if ($fieldName === '') {
            continue;
        }
        
        // Валидация имени поля (только безопасные символы)
        if (!preg_match('/^[a-z0-9_]+$/', $fieldName)) {
            throw new Exception("Недопустимые символы в имени пользовательского поля: $fieldName");
        }
        
        // Валидация типа поля (защита от инъекций через тип)
        if (!in_array($fieldType, $allowedTypes, true)) {
            throw new Exception("Недопустимый тип данных для поля: $fieldName");
        }
        
        // Формируем запрос ALTER TABLE
        $alterSql = "ALTER TABLE `$tableName` ADD COLUMN `$fieldName` $fieldType";
        
        // Добавляем значение по умолчанию, если оно указано и тип не TEXT
        if ($default !== '' && $fieldType !== 'TEXT') {
            $safeDefault = $pdo->quote($default);
            $alterSql .= " DEFAULT $safeDefault";
        }
        
        $pdo->exec($alterSql);
    }
    
    // 6. Регистрируем справочник в метатаблице dictionaries
    $stmt = $pdo->prepare("
        INSERT INTO dictionaries (code, name, table_name, icon, description, sort_order, is_system) 
        VALUES (?, ?, ?, ?, ?, ?, 0)
    ");
    $stmt->execute([$code, $name, $tableName, $icon, $description, $sort_order]);
    
    $pdo->commit();
    setFlash('success', "Справочник «{$name}» успешно создан! Таблица `$tableName` добавлена в БД.");
    
} catch (Throwable $e) {
    // Откатываем транзакцию в случае любой ошибки
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Ошибка при создании справочника: ' . $e->getMessage());
}

header('Location: ' . adminUrl('dictionaries/'));
exit;
-- ========================================
-- МИГРАЦИЯ: Система тегов для медиа-библиотеки
-- ========================================

-- Таблица тегов
CREATE TABLE IF NOT EXISTS media_tags (
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(100) NOT NULL,
code VARCHAR(100) NOT NULL UNIQUE,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
INDEX idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Связующая таблица (Many-to-Many)
CREATE TABLE IF NOT EXISTS media_tag_relations (
media_id INT NOT NULL,
tag_id INT NOT NULL,
PRIMARY KEY (media_id, tag_id),
FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
FOREIGN KEY (tag_id) REFERENCES media_tags(id) ON DELETE CASCADE,
INDEX idx_tag_id (tag_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Пример тегов (можно удалить или оставить)
INSERT INTO media_tags (name, code) VALUES
('Персонажи', 'characters'),
('Иконки', 'icons'),
('Фоны', 'backgrounds'),
('UI элементы', 'ui_elements'),
('Анимации', 'animations')
ON DUPLICATE KEY UPDATE name=VALUES(name);
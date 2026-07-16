<?php
// Получаем группы меню и ссылки для футера из БД
try {
    $pdo = getDB();
    $footerData = $pdo->query("
        SELECT g.title as group_title, m.title as item_title, m.url 
        FROM menu_groups g
        LEFT JOIN menu_items m ON g.id = m.group_id AND m.is_visible = 1
        WHERE g.location = 'footer' AND g.is_visible = 1
        ORDER BY g.sort_order ASC, m.sort_order ASC
    ")->fetchAll();

    // Группируем данные в PHP для удобного вывода
    $groupedFooter = [];
    foreach ($footerData as $row) {
        if (!isset($groupedFooter[$row['group_title']])) {
            $groupedFooter[$row['group_title']] = [];
        }
        if ($row['item_title']) {
            $groupedFooter[$row['group_title']][] = [
                'title' => $row['item_title'],
                'url' => $row['url']
            ];
        }
    }
} catch (Throwable $e) {
    $groupedFooter = [];
}
?>
</main> <!-- Закрываем main -->

<footer class="footer">
    <div class="container">
        <div class="footer__menu">
            <?php foreach ($groupedFooter as $groupName => $items): ?>
                <div class="footer__menu-list">
                    <p class="footer__menu-title font_h1_g14"><?= htmlspecialchars($groupName) ?></p>
                    <ul>
                        <?php foreach ($items as $item):
                            // Проверяем, является ли ссылка внешней
                            $isExternal = (strpos($item['url'], 'http://') === 0 || strpos($item['url'], 'https://') === 0);
                            $targetAttr = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
                            ?>
                            <li class="footer__menu-item">
                                <a href="<?= htmlspecialchars($item['url']) ?>" <?= $targetAttr ?>><?= htmlspecialchars($item['title']) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="footer__copy font_h1_14">Genshin ✧ MyGame не сотрудничает и не поддерживается HoYoverse (miHoYo).</p>
        <p class="footer__copy font_h1_14">Genshin ✧ MyGame Версия: 1.0.0</p>
    </div>
</footer>
</div> <!-- /.wrapper -->

<!-- Мобильное меню (дублируем пункты из header) -->
<div class="bg__mobile"></div>
<div class="menu__mobile">
    <div class="Header_close" id="burger2"></div>
    <ul class="menu__mobile__list">
        <?php foreach ($headerMenu as $item): ?>
            <li class="menu__mobile__list-item">
                <a href="<?= htmlspecialchars($item['url']) ?>"
                    class="menu__mobile__list-link"><?= htmlspecialchars($item['title']) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<!-- Подключаем JS -->
<script src="Script.js"></script>
</body>

</html>
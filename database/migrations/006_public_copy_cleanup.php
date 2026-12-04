<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->prepare(
        "UPDATE pages
         SET title = 'Home',
             excerpt = 'Francisca Kwamboka Foundation supports children, women, and young people through community-led health, education, and safety programmes.'
         WHERE slug = 'home'
           AND (LOWER(title) = 'home' OR excerpt LIKE '%xxxx%')"
    )->execute();

    $pdo->prepare(
        "UPDATE pages
         SET excerpt = NULL
         WHERE slug = 'our-causes'
           AND excerpt LIKE '%connected to our mission%'"
    )->execute();

    $pdo->prepare(
        "UPDATE pages
         SET body = ''
         WHERE slug = 'our-causes'
           AND TRIM(body) = 'All our causes are connected to our mission and all related programmes are designed to enable the organization to achieve specific goals.'"
    )->execute();

    $pdo->prepare(
        "UPDATE page_sections
         SET title = 'Our Causes', eyebrow = NULL
         WHERE page_id = (SELECT id FROM pages WHERE slug = 'home' LIMIT 1)
           AND section_type = 'feature_cards'
           AND title = 'Every cause is connected to our mission'"
    )->execute();
};

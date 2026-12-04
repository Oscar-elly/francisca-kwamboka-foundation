<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS content_revisions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            revisionable_type VARCHAR(190) NOT NULL,
            revisionable_id BIGINT UNSIGNED NOT NULL,
            snapshot JSON NOT NULL,
            reason VARCHAR(50) NOT NULL,
            created_by BIGINT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_content_revisions_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_content_revisions_record (revisionable_type, revisionable_id, created_at, id)
        ) ENGINE=InnoDB'
    );
    if (! $pdo->inTransaction()) {
        $pdo->beginTransaction();
    }

    $pdo->exec("DELETE FROM content_revisions WHERE reason = 'baseline'");

    $insert = $pdo->prepare(
        'INSERT INTO content_revisions
            (revisionable_type, revisionable_id, snapshot, reason, created_by)
         VALUES (?, ?, ?, ?, ?)'
    );
    $pageAttributes = ['title', 'slug', 'excerpt', 'body', 'image_path', 'status', 'published_at', 'created_by'];
    $postAttributes = ['type', 'title', 'slug', 'excerpt', 'body', 'image_path', 'status', 'published_at', 'created_by'];
    $sectionAttributes = ['section_type', 'eyebrow', 'title', 'body', 'image_path', 'link_label', 'link_url', 'sort_order', 'is_enabled'];

    $pageSections = $pdo->prepare(
        'SELECT section_type, eyebrow, title, body, image_path, link_label, link_url, sort_order, is_enabled
         FROM page_sections
         WHERE page_id = ?
         ORDER BY sort_order, id'
    );

    foreach ($pdo->query('SELECT * FROM pages ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $page) {
        $pageSections->execute([$page['id']]);
        $snapshot = [
            'record' => array_intersect_key($page, array_flip($pageAttributes)),
            'sections' => array_map(
                static fn (array $section): array => array_intersect_key($section, array_flip($sectionAttributes)),
                $pageSections->fetchAll(PDO::FETCH_ASSOC),
            ),
        ];

        $insert->execute([
            'App\\Models\\Page',
            $page['id'],
            json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'baseline',
            $page['created_by'] ?: null,
        ]);
    }

    foreach ($pdo->query('SELECT * FROM posts ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $post) {
        $snapshot = [
            'record' => array_intersect_key($post, array_flip($postAttributes)),
        ];

        $insert->execute([
            'App\\Models\\Post',
            $post['id'],
            json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'baseline',
            $post['created_by'] ?: null,
        ]);
    }
};

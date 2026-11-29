<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/** Read model "actividad del blog" (CQRS). Mismo esquema que el autocreado por MysqlPostActivityReadModel. */
final class CreatePostActivity extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(
            'CREATE TABLE IF NOT EXISTS post_activity ('
            . ' post_id CHAR(36) NOT NULL PRIMARY KEY,'
            . ' headline VARCHAR(255) NOT NULL,'
            . ' author VARCHAR(255) NOT NULL,'
            . ' slug VARCHAR(255) NOT NULL,'
            . ' url VARCHAR(600) NOT NULL,'
            . ' comments INT NOT NULL DEFAULT 0,'
            . ' last_activity_at DATETIME NOT NULL,'
            . ' published_at DATETIME NOT NULL,'
            . ' INDEX idx_post_activity_comments (comments, last_activity_at),'
            . ' INDEX idx_post_activity_last_activity (last_activity_at)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS post_activity');
    }
}

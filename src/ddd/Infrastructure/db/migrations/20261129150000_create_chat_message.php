<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateChatMessage extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(
            'CREATE TABLE IF NOT EXISTS chat_message ('
            . ' id CHAR(36) NOT NULL PRIMARY KEY,'
            . ' sender CHAR(36) NOT NULL,'
            . " name VARCHAR(30) NOT NULL DEFAULT 'Anónimo',"
            . ' body TEXT NOT NULL,'
            . ' created_at DATETIME NOT NULL,'
            . ' INDEX idx_chat_message_created_at (created_at)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS chat_message');
    }
}

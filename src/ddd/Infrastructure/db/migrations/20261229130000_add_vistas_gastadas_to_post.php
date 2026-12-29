<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddVistasGastadasToPost extends AbstractMigration
{
    public function change(): void
    {
        $this->table('post')
            ->addColumn('vistas_gastadas', 'integer', ['signed' => false, 'null' => false, 'default' => 0])
            ->update();
    }
}

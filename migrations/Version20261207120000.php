<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove inscription materials after confirming they are included in carrier materials.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        if (!$this->connection->createSchemaManager()->tablesExist(['inscription_material'])) {
            return;
        }
        $missing = $this->connection->fetchOne('SELECT COUNT(*) FROM inscription_material im
            JOIN inscription i ON i.id=im.inscription_id
            LEFT JOIN carrier_material cm ON cm.carrier_id=i.carrier_id AND cm.material_id=im.material_id
            WHERE cm.carrier_id IS NULL');
        $this->abortIf((int) $missing > 0, 'Some inscription materials are missing from their carriers and require review.');

        $this->addSql('DROP TABLE inscription_material');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Restore inscription materials from the pre-change database snapshot.');
    }
}

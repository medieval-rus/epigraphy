<?php
declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206213000 extends AbstractMigration
{
    public function getDescription(): string { return 'Allow a fourth media source type, other, with a free-form source note.'; }
    public function isTransactional(): bool { return false; }

    public function up(Schema $schema): void
    {
        $this->abortIf(!isset($this->connection->createSchemaManager()->listTableColumns('file')['source_type']), 'Apply the file source migration first.');
        $this->addSql("ALTER TABLE file DROP CHECK chk_file_single_source, ADD CONSTRAINT chk_file_single_source CHECK (
            (source_type IS NULL AND source_publication_id IS NULL AND source_pages='' AND source_number='' AND source_institution IS NULL AND source_inventory_number IS NULL AND source_date IS NULL AND source_note IS NULL)
            OR (source_type IS NOT NULL AND source_type='publication' AND source_publication_id IS NOT NULL AND source_institution IS NULL AND source_inventory_number IS NULL AND original_author IS NULL AND source_date IS NULL AND source_note IS NULL)
            OR (source_type IS NOT NULL AND source_type='museum' AND source_publication_id IS NULL AND source_pages='' AND source_number='' AND source_institution IS NOT NULL AND CHAR_LENGTH(TRIM(source_institution))>0)
            OR (source_type IS NOT NULL AND source_type='personal' AND source_publication_id IS NULL AND source_pages='' AND source_number='' AND source_institution IS NULL AND source_inventory_number IS NULL AND original_author IS NOT NULL AND CHAR_LENGTH(TRIM(original_author))>0)
            OR (source_type IS NOT NULL AND source_type='other' AND source_publication_id IS NULL AND source_pages='' AND source_number='' AND source_institution IS NULL AND source_inventory_number IS NULL AND original_author IS NULL AND source_date IS NULL)
        )");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Reclassify other sources or restore a snapshot before removing this type.');
    }
}

<?php
declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206210000 extends AbstractMigration
{
    public function getDescription(): string { return 'Store one publication, museum/archive or personal source per media file; retain old citations as an archive.'; }
    public function isTransactional(): bool { return false; }

    public function up(Schema $schema): void
    {
        $manager = $this->connection->createSchemaManager();
        $this->abortIf(!$manager->tablesExist(['file','file_bibliographic_source']), 'Apply the media migration first.');
        $this->abortIf(isset($manager->listTableColumns('file')['source_type']), 'File source fields already exist.');
        $this->addSql("ALTER TABLE file
            ADD source_type VARCHAR(20) DEFAULT NULL,
            ADD source_publication_id INT DEFAULT NULL,
            ADD source_pages VARCHAR(255) NOT NULL DEFAULT '',
            ADD source_number VARCHAR(255) NOT NULL DEFAULT '',
            ADD source_institution VARCHAR(255) DEFAULT NULL,
            ADD source_inventory_number VARCHAR(255) DEFAULT NULL,
            ADD source_date VARCHAR(255) DEFAULT NULL,
            ADD source_note LONGTEXT DEFAULT NULL,
            ADD INDEX IDX_FILE_SOURCE_PUBLICATION(source_publication_id),
            ADD CONSTRAINT FK_FILE_SOURCE_PUBLICATION FOREIGN KEY(source_publication_id) REFERENCES bibliography__bibliographic_record(id)");
        // Preserve the original table, including unresolved multiple citations and all pages.
        $this->addSql("UPDATE file f JOIN file_bibliographic_source c ON c.file_id=f.id
            JOIN (SELECT file_id FROM file_bibliographic_source GROUP BY file_id HAVING COUNT(*)=1) single_source ON single_source.file_id=f.id
            SET f.source_type='publication',f.source_publication_id=c.source_id,
                f.source_pages=c.page_numbers_in_source,f.source_number=c.number_in_source
            WHERE f.original_author IS NULL OR TRIM(f.original_author)=''");
        $this->addSql("UPDATE file f SET f.source_type='personal'
            WHERE TRIM(COALESCE(f.original_author,''))<>''
            AND NOT EXISTS(SELECT 1 FROM file_bibliographic_source c WHERE c.file_id=f.id)");
        // Editorial choice: both images shared by inscriptions 454/455 use this source.
        $this->addSql("UPDATE file f JOIN file_bibliographic_source c ON c.file_id=f.id
            JOIN bibliography__bibliographic_record b ON b.id=c.source_id AND b.short_name='София Новгородская'
            SET f.source_type='publication',f.source_publication_id=c.source_id,
                f.source_pages=c.page_numbers_in_source,f.source_number=c.number_in_source
            WHERE f.source_type IS NULL AND (f.original_author IS NULL OR TRIM(f.original_author)='')
            AND f.file_name IN ('photo_gippius-mikheev-0000-b159_1.jpg','drawing_gippius-mikheev-0000-b160_1.jpg')");
        $this->addSql("UPDATE file SET original_author=NULL WHERE source_type='publication' AND TRIM(COALESCE(original_author,''))=''");
        $this->addSql("ALTER TABLE file ADD CONSTRAINT chk_file_single_source CHECK (
            (source_type IS NULL AND source_publication_id IS NULL AND source_pages='' AND source_number='' AND source_institution IS NULL AND source_inventory_number IS NULL AND source_date IS NULL AND source_note IS NULL)
            OR (source_type IS NOT NULL AND source_type='publication' AND source_publication_id IS NOT NULL AND source_institution IS NULL AND source_inventory_number IS NULL AND original_author IS NULL AND source_date IS NULL AND source_note IS NULL)
            OR (source_type IS NOT NULL AND source_type='museum' AND source_publication_id IS NULL AND source_pages='' AND source_number='' AND source_institution IS NOT NULL AND CHAR_LENGTH(TRIM(source_institution))>0)
            OR (source_type IS NOT NULL AND source_type='personal' AND source_publication_id IS NULL AND source_pages='' AND source_number='' AND source_institution IS NULL AND source_inventory_number IS NULL AND original_author IS NOT NULL AND CHAR_LENGTH(TRIM(original_author))>0)
        )");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Restore the snapshot to preserve edited museum and personal sources.');
    }
}

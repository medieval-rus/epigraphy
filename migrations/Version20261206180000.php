<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Attach photographs and drawings directly to inscriptions and add independent file attribution.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $manager = $this->connection->createSchemaManager();
        $this->abortIf(!$manager->tablesExist(['inscription', 'interpretation', 'file']), 'The epigraphy schema is required.');
        $this->abortIf(
            $manager->tablesExist(['inscription_media']) || $manager->tablesExist(['file_bibliographic_source']),
            'Media structures already exist. Verify the previous transfer and its migration history before resuming.'
        );
        $this->abortIf(isset($manager->listTableColumns('file')['original_author']), 'The file attribution column already exists.');
        $this->addSql('ALTER TABLE file ADD original_author VARCHAR(255) DEFAULT NULL');
        $this->addSql("CREATE TABLE inscription_media (
            id INT AUTO_INCREMENT NOT NULL, inscription_id INT NOT NULL, file_id INT NOT NULL,
            role VARCHAR(20) NOT NULL, is_shown_on_site TINYINT(1) NOT NULL,
            PRIMARY KEY(id), INDEX IDX_MEDIA_INSCRIPTION(inscription_id), INDEX IDX_MEDIA_FILE(file_id),
            UNIQUE INDEX uniq_inscription_media(inscription_id,file_id,role),
            CONSTRAINT FK_MEDIA_INSCRIPTION FOREIGN KEY(inscription_id) REFERENCES inscription(id) ON DELETE CASCADE,
            CONSTRAINT FK_MEDIA_FILE FOREIGN KEY(file_id) REFERENCES file(id),
            CONSTRAINT chk_inscription_media_role CHECK(role IN ('photos','drawings'))
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB");
        $this->addSql("CREATE TABLE file_bibliographic_source (
            id INT AUTO_INCREMENT NOT NULL, file_id INT NOT NULL, source_id INT NOT NULL,
            page_numbers_in_source VARCHAR(255) NOT NULL, number_in_source VARCHAR(255) NOT NULL,
            PRIMARY KEY(id), INDEX IDX_FILE_SOURCE_FILE(file_id), INDEX IDX_FILE_SOURCE_SOURCE(source_id),
            UNIQUE INDEX uniq_file_citation(file_id,source_id,page_numbers_in_source,number_in_source),
            CONSTRAINT FK_FILE_SOURCE_FILE FOREIGN KEY(file_id) REFERENCES file(id) ON DELETE CASCADE,
            CONSTRAINT FK_FILE_SOURCE_SOURCE FOREIGN KEY(source_id) REFERENCES bibliography__bibliographic_record(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB");
        foreach (['photos', 'drawings'] as $role) {
            $this->addSql("INSERT INTO inscription_media(inscription_id,file_id,role,is_shown_on_site)
                SELECT inscription_id,file_id,'$role',MAX(shown) FROM (
                    SELECT i.id inscription_id,a.file_id,1 shown
                    FROM inscription i JOIN zero_row_$role a ON a.zero_row_id=i.zero_row_id
                    UNION ALL
                    SELECT p.inscription_id,a.file_id,
                        EXISTS(SELECT 1 FROM inscription i JOIN zero_row_{$role}_references r ON r.zero_row_id=i.zero_row_id
                               WHERE i.id=p.inscription_id AND r.interpretation_id=p.id) shown
                    FROM interpretation p JOIN interpretation_$role a ON a.interpretation_id=p.id
                ) previous GROUP BY inscription_id,file_id ORDER BY inscription_id,file_id");
        }
        // File citations require the reviewed media plan. Reading pages do not establish image pages.
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Restore the database snapshot and its matching application version.');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206181000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Retire text images and the Franklin classification after verifying all surviving file uses.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $manager = $this->connection->createSchemaManager();
        $tables = [
            'interpretation_text_images', 'zero_row_text_images', 'zero_row_text_images_references',
            'zero_row_writing_type_references', 'zero_row_writing_type', 'interpretation_writing_type', 'writing_type',
        ];
        $this->abortIf(!$manager->tablesExist(['inscription_media', ...$tables]), 'The expected media and legacy structures are required.');
        $ids = array_map('intval', $this->connection->fetchFirstColumn(
            'SELECT file_id FROM interpretation_text_images UNION SELECT file_id FROM zero_row_text_images ORDER BY file_id'
        ));
        if ($ids) {
            $list = implode(',', $ids);
            // Inspect every foreign key to file, including references added by later application versions.
            foreach ($this->connection->fetchAllAssociative(
                "SELECT table_name AS referencing_table,column_name AS referencing_column FROM information_schema.key_column_usage
                 WHERE table_schema=DATABASE() AND referenced_table_name='file'"
            ) as $reference) {
                if (in_array($reference['referencing_table'], ['interpretation_text_images', 'zero_row_text_images'], true)) {
                    continue;
                }
                $table = $this->connection->quoteIdentifier($reference['referencing_table']);
                $column = $this->connection->quoteIdentifier($reference['referencing_column']);
                $this->abortIf(
                    (int) $this->connection->fetchOne("SELECT COUNT(*) FROM $table WHERE $column IN ($list)") > 0,
                    'A text-image file is still used by '.$reference['referencing_table'].'. Resolve the shared use before deletion.'
                );
            }
            $this->addSql('DELETE FROM interpretation_text_images');
            $this->addSql('DELETE FROM zero_row_text_images');
            $this->addSql("DELETE FROM file WHERE id IN ($list)");
        }
        foreach ($tables as $table) {
            $this->addSql('DROP TABLE '.$this->connection->quoteIdentifier($table));
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Restore the original database snapshot and application version.');
    }
}

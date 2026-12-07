<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261107173500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Merge publication comments into reading comments, including localizations, and remove the old field.';
    }

    public function isTransactional(): bool
    {
        // MySQL ALTER TABLE commits implicitly. Back up the database before running.
        return false;
    }

    public function up(Schema $schema): void
    {
        $columns = $this->connection->createSchemaManager()->listTableColumns('interpretation');
        if (isset($columns['comment'])) {
            foreach ($this->connection->fetchAllAssociative(
                'SELECT id, comment, interpretation_comment FROM interpretation WHERE comment IS NOT NULL'
            ) as $row) {
                $merged = self::merge($row['interpretation_comment'], $row['comment']);
                $this->abortIf(null !== $merged && strlen($merged) > 65535, 'Merged reading comment exceeds TEXT capacity.');
                $this->addSql(
                    'UPDATE interpretation SET interpretation_comment = ?, comment = NULL WHERE id = ?',
                    [$merged, $row['id']]
                );
            }
        }

        foreach ($this->connection->fetchAllAssociative(
            "SELECT * FROM localized_text WHERE target_type = 'interpretation' AND field = 'comment' ORDER BY id"
        ) as $source) {
            $target = $this->connection->fetchAssociative(
                "SELECT * FROM localized_text WHERE target_type = 'interpretation' AND target_id = ? AND locale = ? AND field = 'interpretationComment'",
                [$source['target_id'], $source['locale']]
            );
            if (false === $target) {
                // Keep ID, content, locale and the AI flag when there is no collision.
                $this->addSql("UPDATE localized_text SET field = 'interpretationComment' WHERE id = ?", [$source['id']]);
                continue;
            }

            $value = self::merge($target['value'], $source['value']);
            $aiGenerated = (trim($target['value']) !== '' && (bool) $target['is_ai_generated'])
                || (trim($source['value']) !== '' && (bool) $source['is_ai_generated']);
            $this->addSql('UPDATE localized_text SET value = ?, is_ai_generated = ? WHERE id = ?', [
                $value ?? '', (int) $aiGenerated, $target['id'],
            ]);
            $this->addSql('DELETE FROM localized_text WHERE id = ?', [$source['id']]);
        }

        if (isset($columns['comment'])) {
            $this->addSql('ALTER TABLE interpretation DROP COLUMN comment');
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Restore the pre-migration backup to recover the two original fields.');
    }

    private static function merge(?string $reading, ?string $publication): ?string
    {
        if (null === $publication || trim($publication) === '') {
            return $reading;
        }
        if (null === $reading || trim($reading) === '') {
            return $publication;
        }

        return self::asParagraphs($reading)."\n".self::asParagraphs($publication);
    }

    private static function asParagraphs(string $html): string
    {
        // Preserve existing block markup verbatim, including lists and multiple paragraphs.
        if (preg_match('/<(?:p|div|ul|ol|li|table|blockquote|pre|h[1-6]|hr|section|article|figure)\b/i', $html)) {
            return $html;
        }

        return '<p>'.$html.'</p>';
    }
}

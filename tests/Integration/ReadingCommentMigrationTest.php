<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use DoctrineMigrations\Version20261107173500;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

require_once dirname(__DIR__, 2).'/migrations/Version20261107173500.php';

final class ReadingCommentMigrationTest extends TestCase
{
    public function testMergePreservesBothTextsLocalesAndUnrelatedCommentsAndCanResume(): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $db->executeStatement('CREATE TABLE interpretation (id INTEGER PRIMARY KEY, comment TEXT, interpretation_comment TEXT)');
        $db->executeStatement('CREATE TABLE localized_text (id INTEGER PRIMARY KEY, target_type TEXT, target_id INTEGER, field TEXT, locale TEXT, value TEXT, is_ai_generated INTEGER)');
        $examples = [
            [1, '<p>Publication &amp; source</p>', '<p>Reading</p>'],
            [2, '<em>Publication</em>', 'Reading'],
            [3, '<p>Only publication</p>', null],
            [4, null, '<p>Only reading</p>'],
            [5, '<p>Same</p>', '<p>Same</p>'],
            [6, '  ', 'Existing'],
        ];
        foreach ($examples as [$id, $publication, $reading]) {
            $db->insert('interpretation', ['id' => $id, 'comment' => $publication, 'interpretation_comment' => $reading]);
        }
        foreach ([
            [1, 'interpretation', 1, 'comment', 'en', '<p>Publication EN</p>', 1],
            [2, 'interpretation', 1, 'interpretationComment', 'en', '<p>Reading EN</p>', 0],
            [3, 'interpretation', 2, 'comment', 'en', 'Standalone EN', 1],
            [4, 'inscription', 1, 'comment', 'en', 'Unrelated', 0],
            [5, 'interpretation', 1, 'interpretationComment', 'de', 'Deutsch', 0],
        ] as $row) {
            $db->insert('localized_text', array_combine(['id', 'target_type', 'target_id', 'field', 'locale', 'value', 'is_ai_generated'], $row));
        }
        $migration = new Version20261107173500($db, new NullLogger());
        $migration->up(new Schema());
        foreach ($migration->getSql() as $query) {
            $db->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
        self::assertSame([
            "<p>Reading</p>\n<p>Publication &amp; source</p>",
            "<p>Reading</p>\n<p><em>Publication</em></p>",
            '<p>Only publication</p>', '<p>Only reading</p>',
            "<p>Same</p>\n<p>Same</p>", 'Existing',
        ], $db->fetchFirstColumn('SELECT interpretation_comment FROM interpretation ORDER BY id'));
        self::assertArrayNotHasKey('comment', $db->createSchemaManager()->listTableColumns('interpretation'));
        self::assertSame("<p>Reading EN</p>\n<p>Publication EN</p>", $db->fetchOne('SELECT value FROM localized_text WHERE id = 2'));
        self::assertSame(1, (int) $db->fetchOne('SELECT is_ai_generated FROM localized_text WHERE id = 2'));
        self::assertSame('interpretationComment', $db->fetchOne('SELECT field FROM localized_text WHERE id = 3'));
        self::assertSame('Standalone EN', $db->fetchOne('SELECT value FROM localized_text WHERE id = 3'));
        self::assertSame('comment', $db->fetchOne('SELECT field FROM localized_text WHERE id = 4'));
        self::assertSame('Deutsch', $db->fetchOne('SELECT value FROM localized_text WHERE id = 5'));
        $again = new Version20261107173500($db, new NullLogger());
        $again->up(new Schema());
        self::assertSame([], $again->getSql());
        $db->close();
    }
}

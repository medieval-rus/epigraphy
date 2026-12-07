<?php
declare(strict_types=1);

namespace App\Tests\Integration;

use App\Persistence\Entity\Media\File;
use App\Services\Media\MediaCaptionFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class FileSourceTypesTest extends KernelTestCase
{
    private $em;

    protected function setUp(): void
    {
        self::bootKernel(['debug'=>false]);
        $this->em=self::getContainer()->get('doctrine')->getManager();
        if ($this->em->getConnection()->fetchOne('SELECT DATABASE()') !== 'epigraphy_full_20261206_other_sources_test') {
            self::markTestSkipped('Requires the isolated full media-source test database.');
        }
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->em && $this->em->getConnection()->isTransactionActive()) { $this->em->getConnection()->rollBack(); }
        parent::tearDown();
    }

    private function form(File $file)
    {
        $request=Request::create('/admin/media/file/'.$file->getId().'/edit');
        $request->attributes->set('_route','media_file_edit');
        $request->setLocale('ru');
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get('request_stack')->push($request);
        $admin=self::getContainer()->get('sonata.admin.pool')->getAdminByAdminCode('admin.media.file');
        $admin->setRequest($request);
        $admin->setSubject($file);
        $form=$admin->getForm();
        $form->setData($file);
        return $form;
    }

    public static function sourceCases(): array
    {
        return [
            'publication'=>['publication',['sourcePublication'=>'110','sourcePages'=>'12–13','sourceNumber'=>'7','sourceInstitution'=>'Не должно сохраниться','originalAuthor'=>'Не должно сохраниться'],'Гиппиус, Зализняк 2004'],
            'museum'=>['museum',['sourceInstitution'=>'Музей <тест>','sourceInventoryNumber'=>'42','originalAuthor'=>'И. Иванов','sourcePublication'=>'110','sourcePages'=>'99'],'Музей &lt;тест&gt;'],
            'personal'=>['personal',['originalAuthor'=>'И. Иванов','sourceDate'=>'2026','sourceNote'=>'Личная коллекция','sourcePublication'=>'110','sourceInstitution'=>'Не должно сохраниться'],'Фото И. Иванов'],
            'other'=>['other',['sourceNote'=>'Видеоролик <источник>','sourcePublication'=>'110','sourceInstitution'=>'Не должно сохраниться','originalAuthor'=>'Не должно сохраниться','sourceDate'=>'2026'],'Видеоролик &lt;источник&gt;'],
        ];
    }

    #[DataProvider('sourceCases')]
    public function testFormPersistsOneSourceAndClearsInactiveFields(string $type,array $fields,string $caption): void
    {
        $file=$this->em->find(File::class,466);
        $form=$this->form($file);
        self::assertFalse($form->has('bibliographicSources'));
        $form->submit(['_token'=>$form->createView()->children['_token']->vars['value'],'sourceType'=>$type,'description'=>'<p>Подпись</p>',...$fields]);
        self::assertTrue($form->isValid(),(string)$form->getErrors(true));
        $this->em->flush();
        $this->em->clear();
        $file=$this->em->find(File::class,466);
        self::assertSame($type,$file->getSourceType());
        self::assertStringContainsString($caption,(new MediaCaptionFormatter())->format($file));
        self::assertSame($type==='publication' ? 110 : null,$file->getSourcePublication()?->getId());
        self::assertSame($type==='museum' ? 'Музей <тест>' : null,$file->getSourceInstitution());
        self::assertSame(in_array($type,['publication','other'],true) ? null : 'И. Иванов',$file->getOriginalAuthor());
    }

    public function testRequiredMuseumNameIsValidated(): void
    {
        $file=$this->em->find(File::class,466);
        $form=$this->form($file);
        $form->submit(['_token'=>$form->createView()->children['_token']->vars['value'],'sourceType'=>'museum']);
        self::assertFalse($form->isValid());
        self::assertNotEmpty(iterator_to_array($form->get('sourceInstitution')->getErrors()));
    }

    public function testTwoPublicationValuesAreRejected(): void
    {
        $file=$this->em->find(File::class,466);
        $form=$this->form($file);
        $form->submit(['_token'=>$form->createView()->children['_token']->vars['value'],'sourceType'=>'publication','sourcePublication'=>['110','368']]);
        self::assertFalse($form->isValid());
    }

    public function testDatabaseRejectsMixedSourceTypes(): void
    {
        $this->expectException(\Doctrine\DBAL\Exception\DriverException::class);
        $this->em->getConnection()->executeStatement("UPDATE file SET source_type='museum',source_institution='Музей',source_publication_id=110 WHERE id=466");
    }

    public function testFullSnapshotRetainsArchivedCitationsAndEditorialChoices(): void
    {
        $db = $this->em->getConnection();
        self::assertSame(1962, (int) $db->fetchOne('SELECT COUNT(*) FROM file_bibliographic_source'));
        self::assertSame(0, (int) $db->fetchOne('SELECT COUNT(*) FROM file_bibliographic_source citation
            LEFT JOIN file ON file.id = citation.file_id
            LEFT JOIN bibliography__bibliographic_record publication ON publication.id = citation.source_id
            WHERE file.id IS NULL OR publication.id IS NULL'));
        foreach ([924, 940] as $id) {
            self::assertSame(368, $this->em->find(File::class, $id)->getSourcePublication()->getId());
        }
    }

    public function testOtherSourceWithoutNotePreservesTheExistingCaption(): void
    {
        $file=$this->em->find(File::class,466);
        $file->setSourceType('other');
        self::assertSame(trim($file->getDescription()),(new MediaCaptionFormatter())->format($file));
    }

    public function testDatabaseRejectsOtherWithPublication(): void
    {
        $this->expectException(\Doctrine\DBAL\Exception\DriverException::class);
        $this->em->getConnection()->executeStatement("UPDATE file SET source_type='other',source_publication_id=110 WHERE id=466");
    }
}

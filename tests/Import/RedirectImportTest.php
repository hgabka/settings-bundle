<?php

namespace Hgabka\SettingsBundle\Tests\Import;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadataFactory;
use Hgabka\SettingsBundle\Entity\Redirect;
use Hgabka\SettingsBundle\Import\RedirectFileReader;
use Hgabka\SettingsBundle\Import\RedirectImporter;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(RedirectImporter::class)]
#[CoversClass(RedirectFileReader::class)]
final class RedirectImportTest extends TestCase
{
    /** @var list<Redirect> */
    private array $persisted = [];

    #[TestWith([','])]
    #[TestWith([';'])]
    #[TestWith(["\t"])]
    public function testCsvWithAnyDelimiter(string $delimiter): void
    {
        $path = $this->file("\xEF\xBB\xBF" . implode($delimiter, ['origin', 'target']) . "\r\n" . implode($delimiter, ['/régi', '/új']) . "\r\n");

        self::assertSame([['origin', 'target'], ['/régi', '/új']], new RedirectFileReader()->read($path, 'CSV'));
    }

    public function testCsvOfAHungarianExcel(): void
    {
        $path = $this->file(iconv('UTF-8', 'Windows-1250', "forrás;cél\r\n/őz;/űr\r\n"));

        self::assertSame([['forrás', 'cél'], ['/őz', '/űr']], new RedirectFileReader()->read($path, 'csv'));
    }

    public function testXlsxKeepsAFalseCell(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([['origin', 'target', 'permanent'], ['/a', '/b', false]], null, 'A1', true);
        $path = $this->file('');
        new Xlsx($spreadsheet)->save($path);

        self::assertSame(['/a', '/b', 'no'], new RedirectFileReader()->read($path, 'xlsx')[1]);
    }

    public function testOtherFormatsAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new RedirectFileReader()->read($this->file('[]'), 'json');
    }

    public function testNewRedirectsAndTheRowsWithErrors(): void
    {
        $result = $this->importer([])->import([
            ['id', 'Domain', 'Origin', 'Target', 'Permanent'],
            ['1', '', '/a', '/b', 'no'],
            ['2', 'www.pelda.hu', '/a', '/c', ''],
            ['', '', '', '', ''],
            ['3', '', '', '/b', ''],
            ['4', '', '/x', 'x', ''],
            ['5', '', 'a', '/d', ''],
            ['6', '', '/y', '/z', 'talán'],
            ['7', '', '/n', "/m\nX: y", ''],
        ]);

        self::assertSame(2, $result->created);
        self::assertSame([5, 6, 7, 8, 9], array_column($result->errors, 'line'));
        self::assertFalse($this->persisted[0]->isPermanent());
        self::assertNull($this->persisted[0]->getDomain());
        self::assertTrue($this->persisted[1]->isPermanent());
    }

    public function testAnExistingOneIsLeftAloneUnlessOverwritten(): void
    {
        $existing = new Redirect()->setOrigin('a')->setTarget('/old')->setPermanent(false)->setAutomatic(true);
        $rows = [['origin', 'target'], ['/a', '/new']];

        $result = $this->importer([$existing])->import($rows);
        self::assertSame([0, 0, 1], [$result->created, $result->updated, $result->skipped]);
        self::assertSame('/old', $existing->getTarget());

        $result = $this->importer([$existing])->import($rows, true);
        self::assertSame(1, $result->updated);
        self::assertSame('/new', $existing->getTarget());
        self::assertFalse($existing->isAutomatic());
        // there was no column for it
        self::assertFalse($existing->isPermanent());
        self::assertSame([], $this->persisted);
    }

    public function testTheColumnsAreRequired(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->importer([])->import([['source_url', 'target']]);
    }

    public function testTheExportWritesWords(): void
    {
        $redirect = new Redirect()->setPermanent(false);

        self::assertSame(['no', 'no'], [$redirect->getExportPermanent(), $redirect->getExportAutomatic()]);
    }

    /**
     * @param list<Redirect> $existing
     */
    private function importer(array $existing): RedirectImporter
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findAll')->willReturn($existing);
        $factory = $this->createStub(ClassMetadataFactory::class);
        $factory->method('isTransient')->willReturn(true);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->method('getMetadataFactory')->willReturn($factory);
        $entityManager->method('persist')->willReturnCallback(function (object $redirect): void {
            $this->persisted[] = $redirect;
        });

        return new RedirectImporter($entityManager);
    }

    private function file(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'redirect');
        file_put_contents($path, $content);

        return $path;
    }
}

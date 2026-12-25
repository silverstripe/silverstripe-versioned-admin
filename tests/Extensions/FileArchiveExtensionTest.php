<?php

namespace SilverStripe\VersionedAdmin\Tests\Extensions;

use SilverStripe\Dev\SapphireTest;
use SilverStripe\Assets\AssetControlExtension;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Core\Config\Config;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Assets\File;
use SilverStripe\Forms\GridField\GridFieldFilterHeader;
use PHPUnit\Framework\Attributes\DataProvider;
use SilverStripe\VersionedAdmin\Tests\Extensions\Controller\TestController;

class FileArchiveExtensionTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected function setUp(): void
    {
        parent::setUp();
        TestAssetStore::activate('FileArchiveExtensionTest');
        $this->logInWithPermission('ADMIN');
    }

    protected function tearDown(): void
    {
        TestAssetStore::reset();
        $this->logOut();
        parent::tearDown();
    }

    public function testArchiveFieldCanBeSearched(): void
    {
        $this->archiveFile('alpha-archived.txt');
        $this->archiveFile('beta-archived.txt');

        $field = File::singleton()->getArchiveField();
        $controller = TestController::create(File::class);
        $form = Form::create($controller, 'TestForm', FieldList::create($field), FieldList::create());
        $field->setForm($form);
        $this->assertCount(2, $field->getList());

        // Searching in the archive must keep working with a list that has been filtered by canView()
        $field->State->GridFieldFilterHeader->Columns = ['Name' => 'alpha'];
        $filterHeader = $field->getConfig()->getComponentByType(GridFieldFilterHeader::class);
        $results = $filterHeader->getManipulatedData($field, $field->getList());

        $this->assertSame(['alpha-archived.txt'], $results->column('Name'));
    }

    public function testArchiveFieldExcludesFilesThatCannotBeViewed(): void
    {
        $this->archiveFile('gamma-archived.txt');

        $this->logOut();
        $field = File::singleton()->getArchiveField();

        $this->assertCount(0, $field->getList());
    }

    private function archiveFile(string $name): void
    {
        $file = File::create();
        $file->setFromString('content of ' . $name, $name);
        $file->write();
        $file->publishSingle();
        $file->doArchive();
    }

    #[DataProvider('provideIsArchiveFieldEnabled')]
    public function testIsArchiveFieldEnabled(
        bool $assetControlExtension,
        bool $file,
        bool $expected
    ): void {
        Config::modify()->set(AssetControlExtension::class, 'keep_archived_assets', $assetControlExtension);
        Config::modify()->set(File::class, 'keep_archived_assets', $file);
        $actual = File::singleton()->isArchiveFieldEnabled();
        $this->assertSame($expected, $actual);
    }

    public static function provideIsArchiveFieldEnabled(): array
    {
        return [
            [
                'assetControlExtension' => false,
                'file' => false,
                'expected' => false,
            ],
            [
                'assetControlExtension' => true,
                'file' => false,
                'expected' => true,
            ],
            [
                'assetControlExtension' => false,
                'file' => true,
                'expected' => true,
            ],
            [
                'assetControlExtension' => true,
                'file' => true,
                'expected' => true,
            ],
        ];
    }
}

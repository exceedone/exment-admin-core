<?php

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use League\Flysystem\Config;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnableToWriteFile;
use Tests\Models\File;

/**
 * A storage that refuses a file (no room, no right, not reachable) answers false. The record keeps what it had, and
 * the user is told which field it was.
 */
class FileNotStoredTest extends TestCase
{
    private const COLUMNS = ['file1', 'file2', 'file3', 'file4', 'file5', 'file6'];

    /** @var string */
    private $root;

    public function setUp(): void
    {
        parent::setUp();
        $this->be(\ExmentAdminCore\Admin\Auth\Database\Administrator::first(), 'admin');

        $this->root = storage_path('framework/testing/refusing-' . uniqid());
        Storage::extend('refusing', function ($app, array $config) {
            // takes every file but the ones with "refused" in the name
            $adapter = new class ($config['root']) extends LocalFilesystemAdapter {
                public function writeStream(string $path, $contents, Config $config): void
                {
                    if (strpos($path, 'refused') !== false) {
                        throw UnableToWriteFile::atLocation($path, 'no room');
                    }
                    parent::writeStream($path, $contents, $config);
                }
            };

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
        $this->app['config']->set('filesystems.disks.admin', ['driver' => 'refusing', 'root' => $this->root, 'url' => 'http://localhost/uploads']);
        Storage::forgetDisk('admin');
    }

    public function tearDown(): void
    {
        (new \Illuminate\Filesystem\Filesystem())->deleteDirectory($this->root);
        parent::tearDown();
    }

    /**
     * @param array<string, string> $names the name of the file, by column
     * @return array<string, UploadedFile>
     */
    private function files(array $names): array
    {
        return array_map(function (string $name) {
            return UploadedFile::fake()->createWithContent($name, 'the content of ' . $name);
        }, $names);
    }

    private function savedRecord(): File
    {
        $this->call('POST', 'admin/files', [], [], $this->files(array_combine(self::COLUMNS, array_map(function ($column) {
            return "{$column}-before.txt";
        }, self::COLUMNS))));

        $file = File::first();
        $this->assertNotNull($file);
        foreach (self::COLUMNS as $column) {
            $this->assertSame("the content of {$column}-before.txt", Storage::disk('admin')->get($file->{$column}));
        }

        return $file;
    }

    /**
     * The errors the next page shows, by field. The session keeps them as an array, or as an object, by its serializer.
     *
     * @return array<string, array<string>>
     */
    private function errors(): array
    {
        $errors = session('errors');

        return $errors instanceof ViewErrorBag ? $errors->getBag('default')->getMessages() : (array) Arr::get($errors, 'default.messages');
    }

    public function testTheOriginalGoesWhenTheNewFileIsStored(): void
    {
        $before = $this->savedRecord();

        $this->call('PUT', "admin/files/{$before->id}", [], [], $this->files(['file1' => 'new.txt']));

        $after = File::first();
        $this->assertSame('the content of new.txt', Storage::disk('admin')->get($after->file1));
        $this->assertFalse(Storage::disk('admin')->exists($before->file1), 'the original is gone');
        $this->assertSame($before->file2, $after->file2);
        $this->assertTrue(Storage::disk('admin')->exists($before->file2));
    }

    public function testARefusedFileLeavesTheOriginalAndIsReported(): void
    {
        $before = $this->savedRecord();

        $response = $this->call('PUT', "admin/files/{$before->id}", [], [], $this->files(['file1' => 'refused.txt']), ['HTTP_REFERER' => 'http://localhost:8000/admin/files/1/edit']);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(['file1' => [trans('admin.file_not_stored', ['name' => 'File1'])]], $this->errors());
        $this->assertStringContainsString('File1', $this->errors()['file1'][0]);

        $after = File::first();
        $this->assertSame($before->file1, $after->file1);
        $this->assertSame('the content of file1-before.txt', Storage::disk('admin')->get($after->file1));
    }

    /**
     * The first file was taken, the second one was not: the record is not saved, so the original of the first one stays too.
     */
    public function testTheOriginalOfAnotherFieldStaysToo(): void
    {
        $before = $this->savedRecord();

        $this->call('PUT', "admin/files/{$before->id}", [], [], $this->files(['file1' => 'new.txt', 'file2' => 'refused.txt']));

        $this->assertSame(['file2'], array_keys($this->errors()));
        $after = File::first();
        foreach (['file1', 'file2'] as $column) {
            $this->assertSame($before->{$column}, $after->{$column});
            $this->assertSame("the content of {$column}-before.txt", Storage::disk('admin')->get($after->{$column}), $column);
        }
    }

    /**
     * A field used outside a transaction: the original goes at once. Inside one it goes with the commit, not with a rollback.
     */
    public function testTheOriginalGoesAtOnceWithoutATransaction(): void
    {
        $disk = Storage::disk('admin');
        $upload = function (string $name) use ($disk) {
            $disk->put('before.txt', 'before');
            $field = new \ExmentAdminCore\Admin\Form\Field\File('file1', ['File1']);
            $field->setOriginal(['file1' => 'before.txt']);

            return $field->prepare($this->files(['file1' => $name])['file1']);
        };

        $this->assertSame(0, DB::transactionLevel());
        $this->assertTrue($disk->exists($upload('one.txt')));
        $this->assertFalse($disk->exists('before.txt'));

        DB::beginTransaction();
        $upload('two.txt');
        $this->assertTrue($disk->exists('before.txt'), 'before the commit');
        DB::rollBack();
        $this->assertTrue($disk->exists('before.txt'), 'taken back');

        DB::beginTransaction();
        $upload('three.txt');
        DB::commit();
        $this->assertFalse($disk->exists('before.txt'), 'after the commit');
    }

    public function testANewRecordIsNotMadeWithoutItsFile(): void
    {
        $this->call('POST', 'admin/files', [], [], $this->files(array_combine(self::COLUMNS, ['a.txt', 'b.txt', 'refused.txt', 'd.txt', 'e.txt', 'f.txt'])));

        $this->assertSame(['file3'], array_keys($this->errors()));
        $this->assertSame(0, File::count());
    }

    public function testARequestThatWantsJsonGetsTheErrorToo(): void
    {
        $before = $this->savedRecord();

        $response = $this->call('PUT', "admin/files/{$before->id}", [], [], $this->files(['file1' => 'refused.txt']), ['HTTP_ACCEPT' => 'application/json']);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertStringContainsString('File1', (string) $response->getContent());
    }

    public function testTheFieldOfSeveralFilesReportsItToo(): void
    {
        $field = new \ExmentAdminCore\Admin\Form\Field\MultipleFile('attachments', ['Attachments']);
        $field->setOriginal(['attachments' => ['kept.txt']]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $field->prepare(array_values($this->files(['a.txt', 'refused.txt'])));
    }
}

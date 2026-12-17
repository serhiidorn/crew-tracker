<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Shifts\Application\PhotoStorage;
use App\Tests\Support\ApiTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class PhotoTest extends ApiTestCase
{
    private const string PHOTO = '0e000000-0000-4000-8000-0000000000aa';

    protected function tearDown(): void
    {
        @unlink(self::service(PhotoStorage::class)->path(self::PHOTO));
        parent::tearDown();
    }

    public function testPhotoIsRedrawnAndVisibleOnlyToItsPeople(): void
    {
        $this->startShift();
        $path = self::file('');
        $image = imagecreatetruecolor(2400, 1200);
        imagejpeg($image, $path);
        file_put_contents($path, '<?php echo "payload";', \FILE_APPEND);

        $this->upload($path);
        self::assertResponseStatusCodeSame(201);
        self::assertSame([self::PHOTO], $this->json('shift', 'photos'));

        $stored = self::service(PhotoStorage::class)->path(self::PHOTO);
        self::assertStringNotContainsString('payload', (string) file_get_contents($stored));
        self::assertSame([1600, 800], \array_slice((array) getimagesize($stored), 0, 2));

        $this->app(self::OTHER_WORKER_TG, 'GET', '/api/app/photos/'.self::PHOTO);
        $this->assertError(404, 'not_found');
        $this->login('foreman');
        $this->admin('GET', '/photos/'.self::PHOTO);
        self::assertResponseHeaderSame('Content-Type', 'image/jpeg');
    }

    public function testOtherFilesAreRefused(): void
    {
        $this->startShift();
        $this->upload(self::file('<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>'));

        $this->assertError(409, 'not_a_photo');
        self::assertSame(0, self::scalar('SELECT count(*) FROM shifts_photo'));
    }

    private function upload(string $path): void
    {
        $this->client->request(
            'POST',
            '/api/app/shifts/'.self::SHIFT.'/photos/'.self::PHOTO,
            files: ['photo' => new UploadedFile($path, 'photo.jpg', test: true)],
            server: ['HTTP_AUTHORIZATION' => 'tma '.self::initData(self::WORKER_TG)],
        );
    }

    private static function file(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($path, $content);

        return $path;
    }
}

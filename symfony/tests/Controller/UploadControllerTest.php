<?php

namespace App\Tests\Controller;

use App\Tests\Fixtures\RecordingSentryHub;
use App\Tests\FunctionalTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class UploadControllerTest extends FunctionalTestCase
{
    private string $uploadDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $cacheDirectory = static::getContainer()->getParameter('kernel.cache_dir');
        $this->uploadDirectory = (is_string($cacheDirectory) ? $cacheDirectory : '') . '/uploads';
        array_map('unlink', glob($this->uploadDirectory . '/*') ?: []);
    }

    public function testItStoresTheFileAndCallsCkEditorLikeSilex(): void
    {
        $before = time();
        $this->client->request(
            'POST',
            '/upload?CKEditorFuncNum=3&CKEditor=editor1&langCode=nl',
            [],
            ['upload' => $this->createUpload('foto.jpg')],
            ['HTTP_HOST' => 'projectaanvraag.example', 'HTTP_USER_AGENT' => 'CKEditor test']
        );

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertSame(1, preg_match(
            "#^<script type='text/javascript'>window\\.parent\\.CKEDITOR\\.tools\\.callFunction\\(3, "
            . "'https://projectaanvraag\\.example/assets/uploads/foto(\\d+)\\.jpg', ''\\);</script>$#",
            $content,
            $matches
        ), $content);
        $time = $matches[1] ?? '';
        $this->assertGreaterThanOrEqual($before, (int) $time);
        $this->assertFileExists($this->uploadDirectory . '/foto' . $time . '.jpg');
    }

    public function testItIsReportedToSentryLikeInSilex(): void
    {
        $this->client->request(
            'POST',
            '/upload?CKEditorFuncNum=3',
            [],
            ['upload' => $this->createUpload('foto.jpg')],
            ['HTTP_USER_AGENT' => 'CKEditor test', 'HTTP_REFERER' => 'https://widgets.example/']
        );

        /** @var RecordingSentryHub $hub */
        $hub = static::getContainer()->get(RecordingSentryHub::class);
        $messages = $hub->getMessages();
        $this->assertCount(1, $messages);
        // The Sentry bundle adds its own "trace" context.
        $messages[0]['contexts'] = ['request_info' => $messages[0]['contexts']['request_info'] ?? null];
        $this->assertSame([[
            'message' => 'Possibly unused endpoint called: POST /upload (upload_controller:upload)',
            'level' => 'warning',
            'tags' => ['unused_route' => 'true', 'route' => 'POST_upload', 'controller' => 'upload_controller:upload'],
            'contexts' => ['request_info' => [
                'method' => 'POST',
                'path' => '/upload',
                'user_agent' => 'CKEditor test',
                'referer' => 'https://widgets.example/',
            ]],
            'fingerprint' => ['unused-route', 'POST_upload'],
        ]], $messages);
    }

    public function testItNeedsNoLogin(): void
    {
        $this->client->request('POST', '/upload?CKEditorFuncNum=1', [], ['upload' => $this->createUpload('a.png')]);

        $this->assertResponseIsSuccessful();
    }

    private function createUpload(string $name): UploadedFile
    {
        $file = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents((string) $file, 'image');

        return new UploadedFile((string) $file, $name, null, null, true);
    }
}

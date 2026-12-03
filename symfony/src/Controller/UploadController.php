<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Port of the Silex UploadController: the image upload of CKEditor in widget-beheer.
 *
 * Ported unchanged on purpose, including its known problems: it needs no login, accepts any file and
 * puts CKEditorFuncNum in the script without escaping. It is reported to Sentry as possibly unused.
 */
final class UploadController
{
    private string $uploadDirectory;

    public function __construct(string $uploadDirectory)
    {
        $this->uploadDirectory = $uploadDirectory;
    }

    public function upload(Request $request): Response
    {
        $funcNum = $request->query->get('CKEditorFuncNum');

        /** @var UploadedFile $file A missing file is an error, like in Silex. */
        $file = $request->files->get('upload');
        $originalName = (string) $file->getClientOriginalName();
        $nameParts = explode('.', $originalName);
        $newName = $nameParts[0] . time() . '.' . ($nameParts[1] ?? '');

        $file->move($this->uploadDirectory, $newName);
        $url = 'https://' . $request->server->get('HTTP_HOST') . '/assets/uploads/' . $newName;
        $message = '';

        return new Response(
            "<script type='text/javascript'>"
            . "window.parent.CKEDITOR.tools.callFunction($funcNum, '$url', '$message');"
            . '</script>'
        );
    }
}

<?php
declare(strict_types=1);

namespace Faro\Controllers;

final class MediaController extends BaseController
{
    public function importedImage(array $params): void
    {
        $file = (string) ($params['file'] ?? '');
        if (!preg_match('/^[a-f0-9]{20}\.(jpg|jpeg|png|webp)$/', $file)) {
            $this->notFound("We couldn't find that image", 'The requested file is not available.', '/', 'Back to home');
        }
        $path = config('storage_dir') . '/imports/' . $file;
        if (!is_file($path)) {
            $this->notFound("We couldn't find that image", 'The requested file is not available.', '/', 'Back to home');
        }
        $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = $types[$ext] ?? 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=86400');
        readfile($path);
        exit;
    }
}

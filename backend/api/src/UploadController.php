<?php
declare(strict_types=1);

namespace DK;

final class UploadController
{
    private const MIME = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'avif' => ['image/avif'],
        'gif' => ['image/gif'],
        'mp4' => ['video/mp4'],
        'm4v' => ['video/mp4'],
        'webm' => ['video/webm'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword','application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],
        'ppt' => ['application/vnd.ms-powerpoint','application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation','application/zip'],
        'xls' => ['application/vnd.ms-excel','application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/zip'],
        'txt' => ['text/plain'],
        'md' => ['text/plain','text/markdown'],
        'zip' => ['application/zip','application/x-zip-compressed'],
    ];

    public static function upload(): never
    {
        Api::requireAdmin();
        Api::requireCsrf();

        if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
            Api::fail('Choose a file to upload.', 422);
        }

        $file = $_FILES['file'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Api::fail('The upload did not complete.', 422);
        }

        $maxBytes = (int)(Api::$config['uploads']['max_bytes'] ?? 26214400);
        if ((int)$file['size'] < 1 || (int)$file['size'] > $maxBytes) {
            Api::fail('The file is empty or exceeds the upload size limit.', 413);
        }

        $bucket = (string)($_POST['bucket'] ?? 'posts');
        if (!in_array($bucket, ['projects','posts'], true)) {
            Api::fail('Invalid upload destination.', 422);
        }

        $original = (string)$file['name'];
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!isset(self::MIME[$extension])) {
            Api::fail('This file type is not allowed.', 415);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = (string)$finfo->file((string)$file['tmp_name']);
        if (!in_array($detected, self::MIME[$extension], true)) {
            Api::fail('The file content does not match its extension.', 415);
        }

        $root = dirname(__DIR__, 2) . '/uploads';
        $year = gmdate('Y');
        $month = gmdate('m');
        $directory = $root . '/' . $bucket . '/' . $year . '/' . $month;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            Api::fail('Upload storage is unavailable.', 500);
        }

        $safeName = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $directory . '/' . $safeName;
        if (!move_uploaded_file((string)$file['tmp_name'], $destination)) {
            Api::fail('Unable to save the uploaded file.', 500);
        }
        chmod($destination, 0644);

        Api::respond([
            'uploaded' => true,
            'url' => '/uploads/' . $bucket . '/' . $year . '/' . $month . '/' . $safeName,
            'original_name' => mb_substr(basename($original), 0, 180),
            'mime_type' => $detected,
            'size' => (int)$file['size'],
        ], 201);
    }
}

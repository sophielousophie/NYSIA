<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class SupportedDocument implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Le fichier transmis est invalide.');

            return;
        }

        $extension = strtolower($value->getClientOriginalExtension());
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($value->getPathname());
        $valid = match ($extension) {
            'txt' => in_array($mime, ['text/plain', 'application/x-empty', 'inode/x-empty'], true)
                && ! str_contains($value->getContent(), "\0")
                && mb_check_encoding($value->getContent(), 'UTF-8'),
            'pdf' => $mime === 'application/pdf'
                && str_starts_with(file_get_contents($value->getPathname(), false, null, 0, 5), '%PDF-'),
            'docx' => $this->isDocx($value),
            default => false,
        };

        if (! $valid) {
            $fail('Seuls les fichiers TXT UTF-8, PDF et DOCX valides sont acceptés.');
        }
    }

    private function isDocx(UploadedFile $file): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($file->getPathname()) !== true) {
            return false;
        }

        try {
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                $size += $entry['size'];
                if ($size > 50 * 1024 * 1024 || str_ends_with(strtolower($entry['name']), 'vbaproject.bin')) {
                    return false;
                }
            }

            $types = $zip->getFromName('[Content_Types].xml', 16384);

            return $zip->locateName('word/document.xml') !== false
                && $types !== false
                && str_contains($types, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml');
        } finally {
            $zip->close();
        }
    }
}

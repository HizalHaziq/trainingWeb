<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Throwable;

class SafePdf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $message = 'Upload a valid static PDF up to 5 MB / 100 pages, without encryption, forms, scripts or attachments.';
        if (! $value instanceof UploadedFile || ! $value->isValid() || strtolower($value->getClientOriginalExtension()) !== 'pdf'
            || $value->getMimeType() !== 'application/pdf' || $value->getSize() > 5 * 1024 * 1024) {
            $fail($message);

            return;
        }
        $content = file_get_contents($value->getRealPath());
        $normalized = preg_replace_callback('/#([0-9a-f]{2})/i', fn (array $match): string => chr(hexdec($match[1])), $content);
        if (! preg_match('/\A%PDF-(?:1\.[0-7]|2\.0)[\r\n]/', $content) || ! preg_match('/%%EOF\s*\z/D', $content)
            || preg_match('~<\?(?:php|=)|<script|/(?:JavaScript|JS|OpenAction|AA|Launch|EmbeddedFile|RichMedia|XFA|Encrypt|SubmitForm|GoToR|ObjStm|Movie|Sound|3D)\b~i', $normalized)) {
            $fail($message);

            return;
        }
        try {
            $info = Process::timeout(8)->env(['LC_ALL' => 'C'])->run([config('training.pdfinfo_binary'), $value->getRealPath()]);
            $attachments = Process::timeout(8)->env(['LC_ALL' => 'C'])->run([config('training.pdfdetach_binary'), '-list', $value->getRealPath()]);
            if ($info->failed() || $attachments->failed() || trim($info->errorOutput()) !== '' || trim($attachments->errorOutput()) !== ''
                || ! preg_match('/^Pages:\s+(\d+)\s*$/m', $info->output(), $pages) || (int) $pages[1] < 1 || (int) $pages[1] > 100
                || ! preg_match('/^JavaScript:\s+no\s*$/mi', $info->output())
                || ! preg_match('/^Encrypted:\s+no\s*$/mi', $info->output())
                || ! preg_match('/^Form:\s+none\s*$/mi', $info->output())
                || ! preg_match('/\A0 embedded files\b/', $attachments->output())) {
                $fail($message);
            }
        } catch (Throwable) {
            $fail('PDF validation is unavailable. Ask an administrator to check the configured Poppler tools.');
        }
    }
}

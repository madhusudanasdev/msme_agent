<?php

namespace App\Services;

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Exception\ExceptionInterface;

class SchemePdfText
{
    private const MAX_EXTRACTED_BYTES = 1048576;

    public function extract(string $path): array
    {
        $output = tmpfile();
        if ($output === false) {
            return ['status' => 'failed', 'pages' => []];
        }

        try {
            $outputPath = stream_get_meta_data($output)['uri'];
            $result = Process::timeout(15)->run([
                config('schemes.pdftotext'), '-enc', 'UTF-8', '-layout', $path, $outputPath,
            ]);
            if ($result->failed()) {
                return ['status' => 'failed', 'pages' => []];
            }

            $text = file_get_contents($outputPath, length: self::MAX_EXTRACTED_BYTES + 1);
            if ($text === false || strlen($text) > self::MAX_EXTRACTED_BYTES) {
                return ['status' => 'failed', 'pages' => []];
            }
        } catch (ProcessTimedOutException|ExceptionInterface) {
            return ['status' => 'failed', 'pages' => []];
        } finally {
            fclose($output);
        }

        // Poppler emits a form feed after each page, including the final one.
        $text = mb_scrub(str_replace("\0", '', $text), 'UTF-8');
        $text = preg_replace('/\f[ \t\r\n]*\z/', '', $text);
        $pages = array_map('trim', explode("\f", $text));

        return [
            'status' => implode('', $pages) === '' ? 'no_text' : 'extracted',
            'pages' => $pages,
        ];
    }
}

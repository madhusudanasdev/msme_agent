<?php

namespace App\Console\Commands;

use App\Services\SchemeIndex;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ImportSchemeDocument extends Command
{
    protected $signature = 'schemes:import {file : Reviewed text or Markdown with a JSON metadata header}';

    protected $description = 'Import a reviewed scheme document and replace its indexed passages atomically';

    public function handle(SchemeIndex $index): int
    {
        $path = $this->argument('file');
        if (! is_file($path) || ! is_readable($path) || filesize($path) > 32000) {
            $this->error('Provide a readable scheme file of at most 32 KB.');

            return self::FAILURE;
        }

        $contents = file_get_contents($path);
        $parts = preg_split('/^---[ \t]*\r?$/m', trim((string) $contents), 3);
        $metadata = json_decode(trim($parts[1] ?? ''), true);
        if (($parts[0] ?? null) !== '' || ! isset($parts[2]) || ! is_array($metadata)) {
            $this->error('Use a JSON metadata header enclosed by --- lines, followed by scheme sections.');

            return self::FAILURE;
        }

        try {
            $changed = $index->publish($metadata, $parts[2]);
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        }

        $this->info($changed ? 'Indexed '.$metadata['slug'].'.' : 'Document already indexed.');

        return self::SUCCESS;
    }
}

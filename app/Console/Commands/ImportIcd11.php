<?php

namespace App\Console\Commands;

use App\Models\Icd11Code;
use Illuminate\Console\Command;

class ImportIcd11 extends Command
{
    protected $signature = 'icd:import {file? : WHO ICD-11 MMS simple tabulation (.txt)}';

    protected $description = 'Load ICD-11 codes and titles, unaltered, from the WHO tabulation file';

    public function handle(): int
    {
        $path = $this->argument('file')
            ?? base_path('SimpleTabulation-ICD-11-MMS-en/SimpleTabulation-ICD-11-MMS-en.txt');
        $handle = is_readable($path) ? fopen($path, 'r') : false;

        if ($handle === false) {
            $this->error("Cannot read {$path}");

            return self::FAILURE;
        }

        $header = array_map(fn ($name) => trim((string) $name, "\xEF\xBB\xBF\" "), fgetcsv($handle, null, "\t", '"', '') ?: []);
        $column = array_flip($header);

        if (! isset($column['Code'], $column['Title'], $column['ChapterNo'])) {
            $this->error('This is not a WHO ICD-11 tabulation file.');

            return self::FAILURE;
        }

        $rows = [];
        $count = 0;

        while (($line = fgetcsv($handle, null, "\t", '"', '')) !== false) {
            $code = trim((string) ($line[$column['Code']] ?? ''));
            $chapter = trim((string) ($line[$column['ChapterNo']] ?? ''));

            // Groupings have no code; chapter X holds extension codes, which are not diagnoses.
            if ($code === '' || $chapter === 'X') {
                continue;
            }

            // The leading dashes only show depth in the hierarchy; the title itself is kept as published.
            $rows[] = [
                'code' => $code,
                'title' => preg_replace('/^(- )+/', '', trim((string) $line[$column['Title']])),
                'chapter' => $chapter,
            ];
            $count++;

            if (count($rows) === 1000) {
                Icd11Code::query()->upsert($rows, ['code'], ['title', 'chapter']);
                $rows = [];
            }
        }

        if ($rows !== []) {
            Icd11Code::query()->upsert($rows, ['code'], ['title', 'chapter']);
        }

        fclose($handle);
        $this->info("Imported {$count} ICD-11 codes. ".(string) end($header));

        return self::SUCCESS;
    }
}

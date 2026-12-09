<?php

namespace App\Services\Forms;

use App\Models\FormSubmission;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV export of form submissions. One column per field (by its stable key,
 * named after its latest label); cells that a spreadsheet would run as a
 * formula are prefixed with an apostrophe.
 */
class SubmissionExport
{
    /**
     * @param  iterable<mixed>  $submissions  Table records; anything but submissions is skipped.
     */
    public function download(iterable $submissions, string $filename = 'form-submissions.csv'): StreamedResponse
    {
        $submissions = collect($submissions)->filter(fn (mixed $item) => $item instanceof FormSubmission)->values();

        return response()->streamDownload(function () use ($submissions): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 for spreadsheet apps

            foreach ($this->rows($submissions) as $row) {
                fputcsv($out, array_map(self::safe(...), $row), escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  Collection<int, FormSubmission>  $submissions
     * @return list<list<string>>
     */
    public function rows(Collection $submissions): array
    {
        $columns = [];

        foreach ($submissions->sortBy('id') as $submission) {
            foreach ($submission->fields as $field) {
                $columns[$field['key']] = $field['label'];
            }
        }

        $rows = [['Submitted', 'Form', 'Status', ...array_values($columns), 'Consent given', 'Page']];

        foreach ($submissions as $submission) {
            $rows[] = [
                (string) $submission->created_at?->toDateTimeString(),
                $submission->form_name,
                FormSubmission::STATUSES[$submission->status] ?? $submission->status,
                ...array_map(fn (string $key) => $submission->answer($key), array_keys($columns)),
                (string) $submission->consented_at?->toDateTimeString(),
                (string) $submission->page_url,
            ];
        }

        return $rows;
    }

    /**
     * Stop spreadsheet formula injection: =, +, -, @, tab and carriage
     * return at the start of a cell make it text.
     */
    public static function safe(string $value): string
    {
        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'".$value : $value;
    }
}

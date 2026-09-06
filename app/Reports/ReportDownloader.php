<?php

namespace App\Reports;

use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportDownloader
{
    public static function csv(Report $report): StreamedResponse
    {
        $headings = $report->headings();
        $rows = $report->rows();

        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headings);

            foreach ($rows as $row) {
                fputcsv($out, array_map(
                    fn ($v) => $v instanceof \BackedEnum ? $v->value : $v,
                    array_values($row),
                ));
            }

            fclose($out);
        }, $report->filename(), [
            'Content-Type' => 'text/csv',
        ]);
    }
}

<?php

namespace App\Http\Controllers\PropertyCruise;

use App\Http\Controllers\Controller;
use App\Services\PropertyCruise\Parser\DealerMessageParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DealerMessageParserController extends Controller
{
    /**
     * Parse raw WhatsApp dealer messages and return structured JSON.
     * This endpoint does not write to the inventory database.
     */
    public function parse(Request $request, DealerMessageParser $parser): JsonResponse
    {
        $validated = $request->validate([
            'raw_messages' => ['required', 'string', 'max:1000000'],
        ]);

        return response()->json($parser->parse($validated['raw_messages']));
    }

    /**
     * Parse raw WhatsApp dealer messages and download the flattened inventory CSV.
     * This endpoint does not write to the inventory database.
     */
    public function exportCsv(Request $request, DealerMessageParser $parser): StreamedResponse
    {
        $validated = $request->validate([
            'raw_messages' => ['required', 'string', 'max:1000000'],
        ]);

        $result = $parser->parse($validated['raw_messages']);
        $columns = [
            'Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size',
            'Corner/Road', 'Name', 'Estate Name', 'Contact Number', 'Remarks',
        ];

        return response()->streamDownload(function () use ($result, $columns): void {
            $output = fopen('php://output', 'w');
            // UTF-8 BOM helps Excel open names and Urdu/Unicode text correctly.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $columns);

            foreach ($result['inventory'] as $row) {
                $csvRow = [];
                foreach ($columns as $column) {
                    $csvRow[] = $row[$column] ?? '';
                }
                fputcsv($output, $csvRow);
            }
            fclose($output);
        }, 'property-cruise-parsed-inventory.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkProductImportRequest;
use App\Services\Admin\BulkProductImportService;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\StreamedResponse;
use Illuminate\View\View;

class BulkProductImportController extends Controller
{
    public function create(BulkProductImportService $importer): View
    {
        return view('admin.products.import', [
            'persistentStorageAvailable' => $importer->persistentStorageAvailable(),
        ]);
    }

    public function productsTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['product_code', 'name', 'category', 'description', 'price_ngn', 'stock_quantity', 'is_active']);
            fclose($stream);
        }, 'products-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function imagesTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['product_code', 'filename', 'alt_text', 'sort_order']);
            fclose($stream);
        }, 'images-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(BulkProductImportRequest $request, BulkProductImportService $importer): JsonResponse
    {
        $preview = $importer->preview(
            $request->file('products_csv'),
            $request->file('images_csv'),
            $request->file('images_zip'),
        );

        return response()->json($preview, $preview['valid'] ? 200 : 422);
    }

    public function store(
        BulkProductImportRequest $request,
        BulkProductImportService $importer,
        AuditLogService $audit,
    ): JsonResponse {
        if (! $importer->persistentStorageAvailable()) {
            return response()->json([
                'message' => 'Configure persistent public object storage before importing images in production.',
            ], 503);
        }

        $count = $importer->import(
            $request->file('products_csv'),
            $request->file('images_csv'),
            $request->file('images_zip'),
            $request,
            $audit,
        );

        return response()->json([
            'message' => $count.' products imported as drafts or with the status specified in the CSV.',
            'redirect_url' => route('admin.products.index'),
        ]);
    }
}

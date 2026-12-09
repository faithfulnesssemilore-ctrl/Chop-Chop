<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;
use ZipArchive;

class BulkProductImportService
{
    private const PRODUCT_HEADERS = [
        'product_code',
        'name',
        'category',
        'description',
        'price_ngn',
        'stock_quantity',
        'is_active',
    ];

    private const IMAGE_HEADERS = [
        'product_code',
        'filename',
        'alt_text',
        'sort_order',
    ];

    private const MAX_PRODUCTS = 100;

    private const MAX_IMAGES = 500;

    private const MAX_IMAGE_BYTES = 5242880;

    private const MAX_ARCHIVE_BYTES = 104857600;

    /**
     * @return array{valid: bool, errors: array<int, string>, product_count: int, image_count: int, products: array<int, array{product_code: string, name: string, category: string, price_ngn: string, stock_quantity: int, is_active: bool, image_count: int}>}
     */
    public function preview(UploadedFile $productsCsv, UploadedFile $imagesCsv, UploadedFile $imagesZip): array
    {
        $analysis = $this->analyze($productsCsv, $imagesCsv, $imagesZip);

        return [
            'valid' => $analysis['errors'] === [],
            'errors' => $analysis['errors'],
            'product_count' => count($analysis['products']),
            'image_count' => array_sum(array_map('count', $analysis['images'])),
            'products' => array_map(fn (array $product): array => [
                'product_code' => $product['product_code'],
                'name' => $product['name'],
                'category' => $product['category'],
                'price_ngn' => $product['price_ngn'],
                'stock_quantity' => $product['stock_quantity'],
                'is_active' => $product['is_active'],
                'image_count' => count($analysis['images'][$product['product_code']] ?? []),
            ], $analysis['products']),
        ];
    }

    public function import(
        UploadedFile $productsCsv,
        UploadedFile $imagesCsv,
        UploadedFile $imagesZip,
        Request $request,
        AuditLogService $audit,
    ): int {
        $analysis = $this->analyze($productsCsv, $imagesCsv, $imagesZip);

        if ($analysis['errors'] !== []) {
            throw ValidationException::withMessages(['import' => $analysis['errors']]);
        }

        if (! $this->persistentStorageAvailable()) {
            throw ValidationException::withMessages([
                'images_zip' => 'Persistent public object storage must be configured before production imports can store product images.',
            ]);
        }

        $archive = new ZipArchive;
        if ($archive->open($imagesZip->getRealPath()) !== true) {
            throw ValidationException::withMessages(['images_zip' => 'The image ZIP could not be opened.']);
        }

        $storedPaths = [];

        try {
            DB::transaction(function () use ($analysis, $archive, $request, $audit, &$storedPaths): void {
                foreach ($analysis['products'] as $productData) {
                    $storedImages = [];

                    foreach ($analysis['images'][$productData['product_code']] as $image) {
                        $contents = $archive->getFromIndex($image['archive_index']);

                        if (! is_string($contents)) {
                            throw new RuntimeException('An image could not be read from the validated archive.');
                        }

                        $path = 'products/'.Str::uuid().'.'.$image['extension'];
                        if (! Storage::disk('public')->put($path, $contents)) {
                            throw new RuntimeException('An image could not be stored.');
                        }

                        $storedPaths[] = $path;
                        $storedImages[] = [
                            'path' => $path,
                            'alt_text' => $image['alt_text'],
                            'sort_order' => $image['sort_order'],
                        ];
                    }

                    $product = Product::query()->create([
                        'product_code' => $productData['product_code'],
                        'slug' => $this->uniqueSlug($productData['name']),
                        'name' => $productData['name'],
                        'category' => $productData['category'],
                        'description' => $productData['description'],
                        'image_path' => $storedImages[0]['path'],
                        'price_cents' => $productData['price_cents'],
                        'stock_quantity' => $productData['stock_quantity'],
                        'is_active' => $productData['is_active'],
                        'status' => $productData['is_active'] ? 'active' : 'draft',
                    ]);

                    $categorySlug = Str::slug($productData['category']) ?: 'category';
                    $category = Category::query()->firstOrCreate(
                        ['slug' => $categorySlug],
                        ['name' => $productData['category'], 'is_active' => true],
                    );
                    $product->categories()->sync([$category->id]);

                    foreach ($storedImages as $image) {
                        $product->images()->create([
                            'media_type' => 'image',
                            'path' => $image['path'],
                            'alt_text' => $image['alt_text'] ?: $productData['name'],
                            'sort_order' => $image['sort_order'],
                        ]);
                    }
                }

                $audit->record(
                    $request->user(),
                    'products.bulk_imported',
                    null,
                    'Products imported through the admin catalog workflow.',
                    [],
                    ['product_count' => count($analysis['products'])],
                    $request,
                    ['product_codes' => array_column($analysis['products'], 'product_code')],
                );
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        } finally {
            $archive->close();
        }

        return count($analysis['products']);
    }

    /**
     * @return array{products: array<int, array<string, mixed>>, images: array<string, array<int, array<string, mixed>>>, errors: array<int, string>}
     */
    private function analyze(UploadedFile $productsCsv, UploadedFile $imagesCsv, UploadedFile $imagesZip): array
    {
        $errors = [];
        $productRows = $this->readCsv($productsCsv, self::PRODUCT_HEADERS, 'products.csv', $errors);
        $imageRows = $this->readCsv($imagesCsv, self::IMAGE_HEADERS, 'images.csv', $errors);
        $products = [];
        $seenCodes = [];

        if (count($productRows) > self::MAX_PRODUCTS) {
            $errors[] = 'products.csv may contain at most '.self::MAX_PRODUCTS.' products.';
        }

        foreach (array_slice($productRows, 0, self::MAX_PRODUCTS) as $entry) {
            $row = $entry['data'];
            $row['product_code'] = Str::upper(trim($row['product_code']));

            $validator = Validator::make($row, [
                'product_code' => ['required', 'string', 'max:100', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/'],
                'name' => ['required', 'string', 'max:255'],
                'category' => ['required', 'string', 'max:120'],
                'description' => ['required', 'string', 'max:5000'],
                'price_ngn' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:42949672.95', 'regex:/^\d+(\.\d{1,2})?$/'],
                'stock_quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
                'is_active' => ['nullable', Rule::in(['', '0', '1', 'true', 'false', 'yes', 'no'])],
            ]);

            if ($validator->fails()) {
                $errors[] = 'products.csv row '.$entry['line'].': '.$validator->errors()->first();

                continue;
            }

            $code = $row['product_code'];
            if (isset($seenCodes[$code])) {
                $errors[] = 'products.csv row '.$entry['line'].': product_code '.$code.' appears more than once.';

                continue;
            }

            $seenCodes[$code] = true;
            $products[] = [
                'line' => $entry['line'],
                'product_code' => $code,
                'name' => trim($row['name']),
                'category' => trim($row['category']),
                'description' => trim($row['description']),
                'price_ngn' => trim($row['price_ngn']),
                'price_cents' => $this->moneyToMinorUnits(trim($row['price_ngn'])),
                'stock_quantity' => (int) $row['stock_quantity'],
                'is_active' => in_array(Str::lower(trim($row['is_active'] ?? '')), ['1', 'true', 'yes'], true),
            ];
        }

        if ($products === []) {
            $errors[] = 'products.csv must contain at least one valid product row.';
        }

        if ($seenCodes !== []) {
            $existingCodes = Product::query()->whereIn('product_code', array_keys($seenCodes))->pluck('product_code');
            foreach ($existingCodes as $existingCode) {
                $errors[] = 'Product code '.$existingCode.' already exists. Imports only create new products.';
            }
        }

        $productCodes = array_fill_keys(array_column($products, 'product_code'), true);
        $images = [];
        $seenImageOrders = [];
        $referencedFiles = [];

        if (count($imageRows) > self::MAX_IMAGES) {
            $errors[] = 'images.csv may contain at most '.self::MAX_IMAGES.' images.';
        }

        foreach (array_slice($imageRows, 0, self::MAX_IMAGES) as $entry) {
            $row = $entry['data'];
            $row['product_code'] = Str::upper(trim($row['product_code']));
            $row['filename'] = trim($row['filename']);

            $validator = Validator::make($row, [
                'product_code' => ['required', 'string', 'max:100', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/'],
                'filename' => ['required', 'string', 'max:255'],
                'alt_text' => ['nullable', 'string', 'max:255'],
                'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
            ]);

            if ($validator->fails()) {
                $errors[] = 'images.csv row '.$entry['line'].': '.$validator->errors()->first();

                continue;
            }

            $code = $row['product_code'];
            $filename = $row['filename'];
            $extension = Str::lower(pathinfo($filename, PATHINFO_EXTENSION));
            if (! isset($productCodes[$code])) {
                $errors[] = 'images.csv row '.$entry['line'].': product_code '.$code.' is missing from products.csv.';

                continue;
            }

            if (basename($filename) !== $filename || str_contains($filename, '\\') || str_contains($filename, '..') || ! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $errors[] = 'images.csv row '.$entry['line'].': filename must be a root-level JPG, PNG, or WebP image.';

                continue;
            }

            $sortOrder = (int) $row['sort_order'];
            $orderKey = $code.':'.$sortOrder;
            if (isset($seenImageOrders[$orderKey])) {
                $errors[] = 'images.csv row '.$entry['line'].': sort_order '.$sortOrder.' is repeated for '.$code.'.';

                continue;
            }

            $seenImageOrders[$orderKey] = true;
            $fileKey = Str::lower($filename);
            $referencedFiles[$fileKey] = true;
            $images[$code][] = [
                'filename' => $filename,
                'file_key' => $fileKey,
                'extension' => $extension,
                'alt_text' => trim($row['alt_text'] ?? ''),
                'sort_order' => $sortOrder,
                'line' => $entry['line'],
            ];
        }

        foreach ($productCodes as $code => $_) {
            if (empty($images[$code])) {
                $errors[] = 'Product '.$code.' has no matching image row in images.csv.';
            }
        }

        if (array_sum(array_map('count', $images)) > self::MAX_IMAGES) {
            $errors[] = 'The import exceeds the maximum image count.';
        }

        $archive = new ZipArchive;
        if ($archive->open($imagesZip->getRealPath()) !== true) {
            $errors[] = 'images.zip is not a readable ZIP archive.';

            return ['products' => $products, 'images' => $images, 'errors' => $errors];
        }

        try {
            $archiveFiles = $this->indexArchive($archive, $errors);
            foreach ($images as $code => $productImages) {
                foreach ($productImages as $index => $image) {
                    $archiveFile = $archiveFiles[$image['file_key']] ?? null;
                    if ($archiveFile === null) {
                        $errors[] = 'images.csv row '.$image['line'].': '.$image['filename'].' is not in images.zip.';

                        continue;
                    }

                    $contents = $archive->getFromIndex($archiveFile['index']);
                    if (! is_string($contents) || ! $this->isValidImage($contents, $image['extension'])) {
                        $errors[] = 'images.csv row '.$image['line'].': '.$image['filename'].' is not a valid supported image.';

                        continue;
                    }

                    $images[$code][$index]['archive_index'] = $archiveFile['index'];
                }
            }

            foreach ($archiveFiles as $fileKey => $archiveFile) {
                if (! isset($referencedFiles[$fileKey])) {
                    $errors[] = $archiveFile['name'].' is in images.zip but not referenced by images.csv.';
                }
            }
        } finally {
            $archive->close();
        }

        foreach ($images as &$productImages) {
            usort($productImages, fn (array $left, array $right): int => $left['sort_order'] <=> $right['sort_order']);
        }
        unset($productImages);

        return ['products' => $products, 'images' => $images, 'errors' => array_values(array_unique($errors))];
    }

    /**
     * @param  array<int, string>  $expectedHeaders
     * @param  array<int, string>  $errors
     * @return array<int, array{line: int, data: array<string, string>}>
     */
    private function readCsv(UploadedFile $file, array $expectedHeaders, string $filename, array &$errors): array
    {
        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            $errors[] = $filename.' could not be read.';

            return [];
        }

        try {
            $headers = fgetcsv($stream, null, ',', '"', '');
            if (! is_array($headers)) {
                $errors[] = $filename.' is empty.';

                return [];
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $headers = array_map(fn ($header): string => Str::lower(trim((string) $header)), $headers);
            if (count($headers) !== count(array_unique($headers)) || array_diff($expectedHeaders, $headers) !== [] || array_diff($headers, $expectedHeaders) !== []) {
                $errors[] = $filename.' has incorrect columns. Expected: '.implode(', ', $expectedHeaders).'.';

                return [];
            }

            $rows = [];
            $line = 1;
            while (($cells = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $line++;
                if ($cells === [null] || count(array_filter($cells, fn ($cell): bool => trim((string) $cell) !== '')) === 0) {
                    continue;
                }

                if (count($cells) !== count($headers)) {
                    $errors[] = $filename.' row '.$line.' has '.count($cells).' fields; expected '.count($headers).'.';

                    continue;
                }

                $rows[] = ['line' => $line, 'data' => array_combine($headers, array_map(fn ($cell): string => trim((string) $cell), $cells))];
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param  array<int, string>  $errors
     * @return array<string, array{index: int, name: string}>
     */
    private function indexArchive(ZipArchive $archive, array &$errors): array
    {
        if ($archive->numFiles > self::MAX_IMAGES + 50) {
            $errors[] = 'images.zip contains too many files.';
        }

        $files = [];
        $uncompressedBytes = 0;
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $stat = $archive->statIndex($index);
            if (! is_array($stat)) {
                $errors[] = 'images.zip contains an unreadable entry.';

                continue;
            }

            $name = (string) $stat['name'];
            $baseName = basename($name);
            if (str_starts_with($name, '__MACOSX/') || $baseName === '.DS_Store' || str_starts_with($baseName, '._')) {
                continue;
            }
            if (str_ends_with($name, '/')) {
                continue;
            }
            if ($baseName !== $name || str_contains($name, '\\') || str_contains($name, '..')) {
                $errors[] = 'images.zip entries must be image files at the archive root.';

                continue;
            }

            $size = (int) ($stat['size'] ?? 0);
            $uncompressedBytes += $size;
            if ($size < 1 || $size > self::MAX_IMAGE_BYTES) {
                $errors[] = $name.' exceeds the 5 MB image limit or is empty.';

                continue;
            }
            if ($uncompressedBytes > self::MAX_ARCHIVE_BYTES) {
                $errors[] = 'images.zip exceeds the total uncompressed image limit.';
                break;
            }

            $key = Str::lower($name);
            if (isset($files[$key])) {
                $errors[] = 'images.zip contains duplicate filenames ignoring case: '.$name.'.';

                continue;
            }

            $files[$key] = ['index' => $index, 'name' => $name];
        }

        return $files;
    }

    private function isValidImage(string $contents, string $extension): bool
    {
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        $dimensions = getimagesizefromstring($contents);

        return isset($mimeTypes[$extension])
            && $mime === $mimeTypes[$extension]
            && is_array($dimensions)
            && $dimensions[0] <= 6000
            && $dimensions[1] <= 6000
            && ($dimensions[0] * $dimensions[1]) <= 20000000;
    }

    public function persistentStorageAvailable(): bool
    {
        $disk = config('filesystems.disks.public');

        return ! app()->environment('production') || (
            ($disk['driver'] ?? null) === 's3'
            && filled($disk['bucket'] ?? null)
            && filled($disk['url'] ?? null)
            && filled($disk['key'] ?? null)
            && filled($disk['secret'] ?? null)
            && filled($disk['region'] ?? null)
        );
    }

    private function moneyToMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function uniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: 'product';
        $slug = $baseSlug;
        $suffix = 2;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}

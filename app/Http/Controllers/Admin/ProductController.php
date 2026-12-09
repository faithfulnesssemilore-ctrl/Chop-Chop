<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['variants' => fn ($query) => $query->where('is_active', true)->with('inventory')])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('category', 'like', '%'.$search.'%');
                });
            })
            ->when($request->input('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->input('status') === 'draft', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        return view('admin.products.create');
    }

    public function store(SaveProductRequest $request, AuditLogService $audit): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);

        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['price_cents'] = $this->moneyToMinorUnits((string) $data['price']);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['show_on_showcase'] = (bool) ($data['show_on_showcase'] ?? false);
        $data['status'] = $data['is_active'] ? 'active' : 'draft';
        unset($data['price']);

        if ($image instanceof UploadedFile) {
            $data['image_path'] = $image->store('products', 'public');
        }

        DB::transaction(function () use ($data, $request, $audit): void {
            $product = Product::query()->create($data);
            $this->syncCategory($product, $request->string('category')->trim()->toString());
            $audit->record(
                $request->user(),
                'product.created',
                $product,
                null,
                [],
                [
                    'name' => $product->name,
                    'category' => $product->category,
                    'status' => $product->status,
                    'is_active' => $product->is_active,
                    'price_cents' => $product->price_cents,
                ],
                $request,
            );
        });

        return to_route('admin.products.index')->with('status', 'Product added to the catalog.');
    }

    public function edit(Product $product): View
    {
        $product->load(['variants.inventory', 'images']);

        return view('admin.products.edit', compact('product'));
    }

    public function update(SaveProductRequest $request, Product $product, AuditLogService $audit): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);

        if (isset($data['price'])) {
            $data['price_cents'] = $this->moneyToMinorUnits((string) $data['price']);
        } else {
            unset($data['price']);
        }
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['status'] = $data['is_active'] ? 'active' : 'draft';
        unset($data['price']);

        if ($image instanceof UploadedFile) {
            $this->deleteManagedImage($product->image_path);
            $data['image_path'] = $image->store('products', 'public');
        }

        $beforeValues = [
            'name' => $product->name,
            'category' => $product->category,
            'status' => $product->status,
            'is_active' => $product->is_active,
            'price_cents' => $product->price_cents,
        ];

        DB::transaction(function () use ($data, $product, $request, $audit, $beforeValues): void {
            $product->update($data);
            $this->syncCategory($product, $request->string('category')->trim()->toString());
            $product->refresh();
            $audit->record(
                $request->user(),
                'product.updated',
                $product,
                null,
                $beforeValues,
                [
                    'name' => $product->name,
                    'category' => $product->category,
                    'status' => $product->status,
                    'is_active' => $product->is_active,
                    'price_cents' => $product->price_cents,
                ],
                $request,
            );
        });

        return to_route('admin.products.index')->with('status', 'Product changes saved.');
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

    private function moneyToMinorUnits(string $amount): int
    {
        $amount = trim($amount);
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        return ((int) $whole * 100) + (int) $fraction;
    }

    private function syncCategory(Product $product, string $name): void
    {
        $slug = Str::slug($name) ?: 'category';
        $category = Category::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'is_active' => true],
        );
        $product->categories()->sync([$category->id]);
    }

    private function deleteManagedImage(?string $path): void
    {
        if ($path && Str::startsWith($path, 'products/')) {
            Storage::disk('public')->delete($path);
        }
    }
}

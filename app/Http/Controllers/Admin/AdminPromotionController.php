<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePromotionRequest;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminPromotionController extends Controller
{
    public function index(Request $request): View
    {
        $promotions = Promotion::query()->latest()->paginate(20)->withQueryString();

        return view('admin.promotions.index', compact('promotions'));
    }

    public function create(): View
    {
        return view('admin.promotions.create');
    }

    public function store(SavePromotionRequest $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['created_by'] = $request->user()->id;
        Promotion::query()->create($data);

        return to_route('admin.promotions.index')->with('status', 'Promotion created.');
    }

    public function edit(Promotion $promotion): View
    {
        return view('admin.promotions.edit', compact('promotion'));
    }

    public function update(SavePromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $promotion->update($this->validatedData($request));

        return to_route('admin.promotions.index')->with('status', 'Promotion updated.');
    }

    private function validatedData(SavePromotionRequest $request): array
    {
        $data = $request->validated();
        $data['code'] = Str::upper(trim($data['code']));
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}

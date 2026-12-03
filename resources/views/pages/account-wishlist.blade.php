@extends('layouts.app')

@section('title', 'Wishlist | Chop Chop Naija')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
            <div>
                <p class="text-uppercase text-danger fw-bold small mb-1">My account</p>
                <h1 class="h2 mb-1">Wishlist</h1>
                <p class="text-secondary mb-0">Your saved menu items.</p>
            </div>
            <a href="{{ route('home') }}#menu" class="btn btn-outline-dark">Continue shopping</a>
        </div>

        <div class="row g-4">
            @forelse ($wishlistItems as $wishlistItem)
                <div class="col-sm-6 col-lg-4">
                    <article class="h-100 border p-3">
                        <a href="{{ route('products.show', ['slug' => $wishlistItem->product->slug]) }}" class="text-decoration-none text-dark">
                            <img src="{{ $wishlistItem->product->imageUrl() }}" alt="{{ $wishlistItem->product->name }}" class="w-100 object-fit-cover rounded" style="height: 220px">
                            <h2 class="h5 mt-3">{{ $wishlistItem->product->name }}</h2>
                        </a>
                        <p class="text-secondary">{{ $wishlistItem->product->category }}</p>
                        <form method="POST" action="{{ route('account.wishlist.destroy', $wishlistItem->product) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger" type="submit">Remove</button>
                        </form>
                    </article>
                </div>
            @empty
                <div class="col-12"><p class="border p-4 text-secondary">Your wishlist is empty.</p></div>
            @endforelse
        </div>

        @if ($wishlistItems->hasPages())
            <div class="mt-4">{{ $wishlistItems->links() }}</div>
        @endif
    </div>
</section>
@endsection

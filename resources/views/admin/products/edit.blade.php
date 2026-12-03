@extends('layouts.admin')

@section('title', 'Edit product')
@section('breadcrumb', 'Products / Edit')

@section('content')
<section class="admin-heading">
    <div><p class="admin-eyebrow">Store catalog</p><h1>Edit product</h1><p class="admin-subtitle">Update {{ $product->name }} across the storefront.</p></div>
    <a class="admin-button secondary" href="{{ route('admin.products.index') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to products</a>
</section>
@include('admin.products._form', ['product' => $product, 'action' => route('admin.products.update', $product), 'method' => 'PUT'])
@include('admin.products._catalogue', ['product' => $product])
@endsection
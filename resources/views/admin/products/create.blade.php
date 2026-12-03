@extends('layouts.admin')

@section('title', 'Add product')
@section('breadcrumb', 'Products / Add')

@section('content')
<section class="admin-heading">
    <div><p class="admin-eyebrow">Store catalog</p><h1>Add product</h1><p class="admin-subtitle">Create a product for the live storefront catalog.</p></div>
    <a class="admin-button secondary" href="{{ route('admin.products.index') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to products</a>
</section>
@include('admin.products._form', ['product' => null, 'action' => route('admin.products.store'), 'method' => 'POST'])
@endsection
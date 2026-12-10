@extends('layouts.admin')

@section('title', 'Edit Promotion')
@section('breadcrumb', 'Promotions')

@section('content')
<section class="admin-panel">
    <div class="admin-panel-header"><h2>Edit promotion</h2></div>
    <div class="admin-panel-body">
        @include('admin.promotions.form', [
            'promotion' => $promotion,
            'action' => route('admin.promotions.update', $promotion),
            'method' => 'PUT',
        ])
    </div>
</section>
@endsection

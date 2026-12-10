@extends('layouts.admin')

@section('title', 'Create Promotion')
@section('breadcrumb', 'Promotions')

@section('content')
<section class="admin-panel">
    <div class="admin-panel-header"><h2>New promotion</h2></div>
    <div class="admin-panel-body">
        @include('admin.promotions.form', [
            'promotion' => null,
            'action' => route('admin.promotions.store'),
            'method' => 'POST',
        ])
    </div>
</section>
@endsection

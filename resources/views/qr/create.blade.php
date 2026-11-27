@extends('layouts.app')

@section('title', 'Create QR Code')
@section('breadcrumb', 'Create QR')

@section('content')
    <div class="container-fluid py-2">
        <livewire:qr.create-qr-wizard />
    </div>
@endsection

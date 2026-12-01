@extends('layouts.app')

@section('title', isset($editingQrCode) ? 'Edit QR Code - ' . $editingQrCode->name : 'Create QR Code')
@section('breadcrumb', isset($editingQrCode) ? 'Edit QR' : 'Create QR')

@section('content')
    <div class="container-fluid py-2">
        <livewire:qr.create-qr-wizard :edit-qr-id="$editingQrCode->id ?? null" />
    </div>
@endsection

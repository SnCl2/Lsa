@extends('layouts.app')

@section('header', 'Edit Valuer Settings: ' . $valuer->name)
@section('subheader', 'Configure individual billing details, GST/PAN, bank details, and PDF format for this valuer.')

@section('content')
<div class="mx-auto max-w-5xl space-y-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('valuers.update', $valuer) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('PUT')
        @include('valuers._form')
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('valuers.index') }}" class="btn btn-outline-secondary">Back to Valuers</a>
            <button type="submit" class="btn btn-primary px-4">
                <i class="fas fa-save mr-1"></i> Save Valuer Settings
            </button>
        </div>
    </form>
</div>
@endsection

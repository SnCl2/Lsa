@extends('layouts.app')

@section('header', 'Add Valuer')
@section('subheader', 'Create a new valuer profile and assign its invoice PDF format.')

@section('content')
<div class="mx-auto max-w-5xl space-y-4">
    <form method="POST" action="{{ route('valuers.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @include('valuers._form')
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('valuers.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary px-4">
                <i class="fas fa-plus mr-1"></i> Create Valuer
            </button>
        </div>
    </form>
</div>
@endsection

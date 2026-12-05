@extends('layouts.app')

@section('title', 'Add Word')

@push('styles')
    <style>
        .container { max-width: 760px; margin: 0 auto; padding: 24px; }
        .card { background: #fff; border-radius: 8px; padding: 16px; box-shadow: 0 1px 2px rgba(0,0,0,.06); margin-bottom: 16px; }
        .btn { background: #2563eb; color: white; border: 0; border-radius: 6px; padding: 8px 12px; cursor: pointer; text-decoration:none; display:inline-block; }
        .btn:hover { background: #1d4ed8; }
        .field { margin-bottom: 12px; }
        label { display:block; font-size: 14px; color: #6b7280; margin-bottom: 6px; }
        input[type=text], select { width:100%; padding:6px 8px; border:1px solid #d1d5db; border-radius:6px; }
        .error { color:#dc2626; font-size: 14px; }
    </style>
@endpush

@section('content')
<div class="container">
    <div class="card">
        <h2 style="margin-top:0;">Add Word</h2>
        <form method="post" action="{{ route('words.store') }}">
            @csrf
            <div class="field">
                <label for="word">Word</label>
                <input type="text" id="word" name="word" value="{{ old('word', ($word ?? null)?->word) }}">
                @error('word')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="token_type">Token type</label>
                <input type="text" id="token_type" name="token_type" value="{{ old('token_type', ($word ?? null)?->token_type) }}" placeholder="e.g. forename, surname, initial">
                @error('token_type')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="list_type">List type</label>
                <input type="text" id="list_type" name="list_type" value="{{ old('list_type', ($word ?? null)?->list_type) }}" placeholder="e.g. fun, ok, adj, noun">
                @error('list_type')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <button type="submit" class="btn">Save</button>
                <a class="btn" href="{{ route('words.index') }}" style="background:#6b7280;">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

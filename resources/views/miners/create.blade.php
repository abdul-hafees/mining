@extends('layouts.app')

@section('title', 'Add miner')

@section('content')
    <h1>Add miner</h1>

    <div class="card">
        @include('partials.errors')

        <form method="POST" action="{{ route('miners.store') }}">
            @csrf

            <div class="field">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="100" required autofocus>
            </div>

            <div class="field">
                <label for="ip_address">IP address</label>
                <input id="ip_address" type="text" name="ip_address" value="{{ old('ip_address') }}" placeholder="192.168.1.50" required>
            </div>

            <div class="field">
                <label for="pool_url">Pool URL</label>
                <input id="pool_url" type="text" name="pool_url" value="{{ old('pool_url') }}" placeholder="stratum+tcp://pool.example.com:3333" maxlength="255" required>
                <div class="hint">Must start with <span class="mono">stratum+tcp://</span> or <span class="mono">stratum+ssl://</span> and include a port.</div>
            </div>

            <div class="field">
                <label for="worker_name">Worker name</label>
                <input id="worker_name" type="text" name="worker_name" value="{{ old('worker_name') }}" placeholder="rig01" maxlength="100" required>
            </div>

            <div class="row">
                <a href="{{ route('miners.index') }}">Cancel</a>
                <button type="submit" class="btn">Add miner</button>
            </div>
        </form>
    </div>
@endsection

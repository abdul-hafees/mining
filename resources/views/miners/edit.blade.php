@extends('layouts.app')

@section('title', $miner->name)

@section('content')
    <div class="row" style="margin-bottom:16px">
        <h1 style="margin:0">{{ $miner->name }}</h1>
        <a href="{{ route('miners.index') }}">&larr; All miners</a>
    </div>

    <div class="card">
        <h2>Details</h2>
        <table>
            <tr><th style="width:160px">IP address</th><td class="mono">{{ $miner->ip_address }}</td></tr>
            <tr><th>Worker name</th><td class="mono">{{ $miner->worker_name }}</td></tr>
            <tr><th>Current pool</th><td class="mono">{{ $miner->pool_url }}</td></tr>
        </table>
    </div>

    <div class="card">
        <h2>Change pool URL</h2>

        @include('partials.errors')

        <form method="POST" action="{{ route('miners.pool.update', $miner) }}">
            @csrf
            @method('PATCH')

            <div class="field">
                <label for="pool_url">New pool URL</label>
                <input id="pool_url" type="text" name="pool_url" value="{{ old('pool_url', $miner->pool_url) }}" maxlength="255" required>
                <div class="hint">Every change is recorded in the audit log below.</div>
            </div>

            <button type="submit" class="btn">Save pool URL</button>
        </form>
    </div>

    <div class="card">
        <h2>Pool change history</h2>

        @if ($changes->isEmpty())
            <p class="muted" style="margin:0">No pool changes yet.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>When (UTC)</th>
                        <th>User</th>
                        <th>Old value</th>
                        <th>New value</th>
                        <th>IP</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($changes as $change)
                        <tr>
                            <td>{{ $change->changed_at->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $change->user?->name ?? 'deleted user' }}</td>
                            <td class="mono">{{ $change->old_pool_url }}</td>
                            <td class="mono">{{ $change->new_pool_url }}</td>
                            <td class="mono">{{ $change->ip_address }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection

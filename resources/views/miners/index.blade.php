@extends('layouts.app')

@section('title', 'My miners')

@section('content')
    <div class="row" style="margin-bottom:16px">
        <h1 style="margin:0">My miners</h1>
        <a href="{{ route('miners.create') }}" class="btn">Add miner</a>
    </div>

    <div class="card">
        @if ($miners->isEmpty())
            <p class="muted" style="margin:0">You have not added any miners yet.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>IP address</th>
                        <th>Pool URL</th>
                        <th>Worker</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($miners as $miner)
                        <tr>
                            <td>{{ $miner->name }}</td>
                            <td class="mono">{{ $miner->ip_address }}</td>
                            <td class="mono">{{ $miner->pool_url }}</td>
                            <td class="mono">{{ $miner->worker_name }}</td>
                            <td><a href="{{ route('miners.edit', $miner) }}">Manage</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection

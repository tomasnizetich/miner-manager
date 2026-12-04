@extends('layouts.app', ['title' => 'My miners'])

@section('content')
<div class="card">
    <h1>My miners</h1>
    @if ($miners->isEmpty())
        <p class="muted">You have no miners yet. Add one below.</p>
    @else
        <table>
            <thead>
            <tr><th>Name</th><th>IP address</th><th>Worker</th><th>Pool URL</th></tr>
            </thead>
            <tbody>
            @foreach ($miners as $miner)
                <tr>
                    <td>{{ $miner->name }}</td>
                    <td><code>{{ $miner->ip_address }}</code></td>
                    <td>{{ $miner->worker_name }}</td>
                    <td>
                        <form method="POST" action="{{ route('miners.pool.update', $miner) }}" class="inline">
                            @csrf
                            @method('PATCH')
                            <input name="pool_url" value="{{ $miner->pool_url }}" aria-label="Pool URL for {{ $miner->name }}" required>
                            <button type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

<div class="card">
    <h2>Add a miner</h2>
    <form method="POST" action="{{ route('miners.store') }}">
        @csrf
        {{-- Marks this form so old input from a failed pool change is not shown here. --}}
        <input type="hidden" name="form" value="create">
        @php($fromCreate = old('form') === 'create')
        <div class="grid">
            <div>
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ $fromCreate ? old('name') : '' }}" placeholder="Antminer S21 #1" required>
            </div>
            <div>
                <label for="ip_address">IP address</label>
                <input id="ip_address" name="ip_address" value="{{ $fromCreate ? old('ip_address') : '' }}" placeholder="192.168.1.50" required>
            </div>
            <div>
                <label for="pool_url">Pool URL</label>
                <input id="pool_url" name="pool_url" value="{{ $fromCreate ? old('pool_url') : '' }}" placeholder="stratum+tcp://pool.example.com:3333" required>
            </div>
            <div>
                <label for="worker_name">Worker name</label>
                <input id="worker_name" name="worker_name" value="{{ $fromCreate ? old('worker_name') : '' }}" placeholder="rig01" required>
            </div>
        </div>
        <button type="submit">Add miner</button>
    </form>
</div>

<div class="card">
    <h2>Pool change audit log</h2>
    @if ($logs->isEmpty())
        <p class="muted">No pool changes yet.</p>
    @else
        <table>
            <thead><tr><th>When (UTC)</th><th>Miner</th><th>Old pool</th><th>New pool</th><th>IP</th></tr></thead>
            <tbody>
            @foreach ($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                    <td>{{ $log->miner?->name ?? 'deleted' }}</td>
                    <td><code>{{ $log->old_pool_url }}</code></td>
                    <td><code>{{ $log->new_pool_url }}</code></td>
                    <td>{{ $log->ip_address }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection

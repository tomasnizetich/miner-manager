<?php

namespace App\Http\Controllers;

use App\Models\Miner;
use App\Models\PoolChangeLog;
use App\Rules\StratumUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MinerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('miners.index', [
            'miners' => $user->miners()->orderBy('name')->get(),
            'logs' => PoolChangeLog::query()
                ->whereIn('miner_id', $user->miners()->select('id'))
                ->with('miner:id,name')
                ->latest('created_at')
                ->limit(20)
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'ip_address' => ['required', 'ip'],
            'pool_url' => ['required', 'string', 'max:255', new StratumUrl],
            'worker_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);

        // Ownership comes from the session, never from the request body.
        $request->user()->miners()->create($validated);

        return redirect()->route('miners.index')->with('status', 'Miner added.');
    }

    public function updatePool(Request $request, Miner $miner): RedirectResponse
    {
        // 403 if the miner belongs to someone else (MinerPolicy@update).
        Gate::authorize('update', $miner);

        $validated = $request->validate([
            'pool_url' => ['required', 'string', 'max:255', new StratumUrl],
        ]);

        $oldPoolUrl = $miner->pool_url;

        if ($oldPoolUrl === $validated['pool_url']) {
            return redirect()->route('miners.index')->with('status', 'Pool URL unchanged.');
        }

        // The change and its audit entry are stored atomically.
        DB::transaction(function () use ($request, $miner, $oldPoolUrl, $validated) {
            $miner->update(['pool_url' => $validated['pool_url']]);

            PoolChangeLog::create([
                'user_id' => $request->user()->getKey(),
                'miner_id' => $miner->getKey(),
                'old_pool_url' => $oldPoolUrl,
                'new_pool_url' => $validated['pool_url'],
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            ]);
        });

        return redirect()->route('miners.index')->with('status', "Pool URL updated for {$miner->name}.");
    }
}

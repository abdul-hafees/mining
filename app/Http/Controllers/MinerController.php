<?php

namespace App\Http\Controllers;

use App\Actions\Miners\ChangeMinerPool;
use App\Http\Requests\StoreMinerRequest;
use App\Http\Requests\UpdateMinerPoolRequest;
use App\Models\Miner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MinerController extends Controller
{
    public function index(Request $request): View
    {
        $miners = $request->user()->miners()->orderBy('name')->get();

        return view('miners.index', ['miners' => $miners]);
    }

    public function create(): View
    {
        return view('miners.create');
    }

    public function store(StoreMinerRequest $request): RedirectResponse
    {
        $miner = $request->user()->miners()->create($request->validated());

        return redirect()
            ->route('miners.edit', $miner)
            ->with('status', "Miner \"{$miner->name}\" added.");
    }

    public function edit(Miner $miner): View
    {
        Gate::authorize('view', $miner);

        return view('miners.edit', [
            'miner' => $miner,
            'changes' => $miner->poolChanges()->with('user:id,name')->limit(50)->get(),
        ]);
    }

    public function updatePool(UpdateMinerPoolRequest $request, Miner $miner, ChangeMinerPool $changeMinerPool): RedirectResponse
    {
        $change = $changeMinerPool->handle(
            miner: $miner,
            actor: $request->user(),
            newPoolUrl: $request->validated('pool_url'),
            ipAddress: (string) $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('miners.edit', $miner)
            ->with('status', $change ? 'Pool URL updated.' : 'Pool URL is unchanged.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\DataCleanupService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DataCleanupController extends Controller
{
    /**
     * Display data cleanup control center.
     */
    public function index(DataCleanupService $service): View
    {
        $scopes = $service->getScopeStats();

        return view('cbt.admin.cleanup.index', compact('scopes'));
    }

    /**
     * Execute cleanup for a scope with admin password authorization.
     */
    public function cleanup(Request $request, DataCleanupService $service): RedirectResponse
    {
        $request->validate([
            'scope' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        try {
            $result = $service->executeCleanup(
                $request->input('scope'),
                $request->input('password'),
                $request->user()
            );

            return redirect()->back()->with('success', "Pembersihan berhasil: {$result['total_cleared']} rekaman pada kategori '{$result['name']}' telah dikosongkan.");
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

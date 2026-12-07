<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function system(): Response
    {
        $settings = DB::table('system_settings')
            ->orderBy('category')
            ->orderBy('setting_key')
            ->get();

        return Inertia::render('Settings/System', [
            'settings' => $settings,
        ]);
    }

    public function updateSystem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            DB::table('system_settings')
                ->where('setting_key', $key)
                ->update([
                    'setting_value' => $value,
                    'updated_by' => $request->user()?->id,
                    'updated_at' => now(),
                ]);
        }

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }

    public function credit(): Response
    {
        $settings = DB::table('credit_settings')
            ->orderBy('setting_key')
            ->get();

        return Inertia::render('Settings/Credit', [
            'settings' => $settings,
        ]);
    }

    public function updateCredit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            DB::table('credit_settings')
                ->where('setting_key', $key)
                ->update([
                    'setting_value' => (string) $value,
                    'updated_at' => now(),
                ]);
        }

        return back()->with('success', 'Pengaturan kredit berhasil disimpan.');
    }
}

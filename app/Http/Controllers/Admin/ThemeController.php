<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\Theme;
use App\Models\Tenant\ThemeCustomization;
use Illuminate\Http\Request;

class ThemeController extends Controller
{
    public function index(Request $request)
    {
        $themes = Theme::with('parent')->orderBy('name')->get();
        $activeThemeId = tenant()?->current_theme_id;

        $customizations = ThemeCustomization::where('tenant_id', tenant('id'))
            ->pluck('settings', 'theme_id');

        return $this->respond($request, 'admin.themes.index', [
            'themes' => $themes,
            'activeThemeId' => $activeThemeId,
            'customizations' => $customizations,
            'page-title' => 'Themes',
        ]);
    }

    public function show(Request $request, string $id)
    {
        $theme = Theme::with('parent')->findOrFail($id);
        $customization = ThemeCustomization::where('tenant_id', tenant('id'))
            ->where('theme_id', $id)->first();

        return $this->respond($request, 'admin.themes.show', [
            'theme' => $theme,
            'customization' => $customization,
            'page-title' => "Theme: {$theme->name}",
        ]);
    }

    public function activate(Request $request, string $id)
    {
        $theme = Theme::findOrFail($id);
        $tenant = tenant();
        $tenant->update(['current_theme_id' => $theme->id]);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'message' => "Theme '{$theme->name}' activated.",
                'theme_id' => $theme->id,
            ]);
        }

        return redirect()->route('admin.themes.index')->with('success', "Theme \"{$theme->name}\" activated.");
    }

    public function updateSettings(Request $request, string $id)
    {
        $theme = Theme::findOrFail($id);

        $data = $request->validate([
            'settings' => 'required|array',
            'custom_css' => 'nullable|string',
            'custom_js' => 'nullable|string',
        ]);

        // Save theme customization for current tenant
        ThemeCustomization::updateOrCreate(
            [
                'tenant_id' => tenant('id'),
                'theme_id' => $theme->id,
            ],
            [
                'settings' => $data['settings'],
                'custom_css' => $data['custom_css'] ?? null,
                'custom_js' => $data['custom_js'] ?? null,
            ]
        );

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['message' => 'Theme settings updated.']);
        }

        return redirect()->route('admin.themes.show', $id)->with('success', 'Theme settings updated.');
    }
}

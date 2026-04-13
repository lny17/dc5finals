<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminSettingsController extends Controller
{
    private array $defaults = [
        'default_quiz_timer_minutes' => '30',
        'default_exam_timer_minutes' => '60',
        'default_grading_rule' => 'highest_score',
        'allow_quiz_reopen' => '1',
        'allow_exam_reopen' => '1',
    ];

    public function index(): Response
    {
        $settings = [];

        foreach ($this->defaults as $key => $default) {
            $settings[$key] = SystemSetting::getValue($key, $default);
        }

        return Inertia::render('Admin/Settings', [
            'settings' => $settings,
            'roles' => ['super_admin', 'content_admin', 'analytics_admin'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'default_quiz_timer_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'default_exam_timer_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'default_grading_rule' => ['required', 'in:highest_score,latest_score,average_score'],
            'allow_quiz_reopen' => ['required', 'boolean'],
            'allow_exam_reopen' => ['required', 'boolean'],
        ]);

        foreach ($validated as $key => $value) {
            SystemSetting::setValue($key, $value);
        }

        return back()->with('success', 'System settings updated successfully.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Support\UiTypography;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppearanceController extends Controller
{
    public function edit(UiTypography $ui): View
    {
        return view('configurations.appearance', ['mode' => $ui->mode()]);
    }

    public function update(Request $request, UiTypography $ui): RedirectResponse
    {
        $validated = $request->validate([
            'label_case' => ['required', 'string', Rule::in(UiTypography::MODES)],
        ]);

        $ui->save($validated['label_case']);

        return to_route('configurations.appearance.edit')->with('appearance_saved', true);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Settings\GeneralSetting;
use App\Models\Settings\InvoiceSetting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * Display the settings page with General and Invoice settings.
     */
    public function index()
    {
        $generalSetting = GeneralSetting::firstOrCreate([]);
        $invoiceSetting = InvoiceSetting::firstOrCreate([]);

        return view('backend.pages.settings.index', compact('generalSetting', 'invoiceSetting'));
    }

    /**
     * Update General Settings.
     */
    public function updateGeneral(Request $request)
    {
        // Validate the incoming request
        $validated = $request->validate([
            'logo' => 'image|nullable',
            'logo_dark' => 'image|nullable',
            'logo_sm' => 'image|nullable',
            'email' => 'email|nullable',
            'phone' => 'string|nullable',
            'address' => 'string|nullable',
        ]);

        // Retrieve or create the GeneralSetting record
        $setting = GeneralSetting::firstOrCreate([]);

        // Handle file uploads
        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }
        if ($request->hasFile('logo_dark')) {
            $validated['logo_dark'] = $request->file('logo_dark')->store('logos', 'public');
        }
        if ($request->hasFile('logo_sm')) {
            $validated['logo_sm'] = $request->file('logo_sm')->store('logos', 'public');
        }

        // Update the settings
        $setting->update($validated);

        return redirect()->back()->with('success', 'General Settings updated successfully.');
    }

    /**
     * Update Invoice Settings.
     */
    public function updateInvoice(Request $request)
    {
        // Merge checkbox values
        $request->merge([
            'print_invoice_after_saving' => $request->has('print_invoice_after_saving') ? 1 : 0,
            'use_landscape' => $request->has('use_landscape') ? 1 : 0,
        ]);

        // Validate the incoming request
        $validated = $request->validate([
            'logo' => 'image|nullable',
            'name' => 'string|nullable',
            'contact' => 'string|nullable',
            'email' => 'email|nullable',
            'address' => 'string|nullable',
            'invoice_footer' => 'string|nullable',
            'print_invoice_after_saving' => 'boolean',
            'use_landscape' => 'boolean',
        ]);

        // Retrieve or create the InvoiceSetting record
        $setting = InvoiceSetting::firstOrCreate([]);

        // Handle file upload
        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        // Update the settings
        $setting->update($validated);

        return redirect()->back()->with('success', 'Invoice Settings updated successfully.');
    }
}

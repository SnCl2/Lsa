<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanySettingController extends Controller
{
    public function edit()
    {
        $setting = CompanySetting::current();

        return view('company_settings.edit', compact('setting'));
    }

    public function update(Request $request)
    {
        $setting = CompanySetting::current();

        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'address_line' => 'nullable|string|max:1000',
            'gstin' => 'nullable|string|max:30',
            'pan' => 'nullable|string|max:20',
            'state_name' => 'nullable|string|max:100',
            'state_code' => 'nullable|string|max:10',
            'contact_numbers' => 'nullable|string|max:255',
            'emails' => 'nullable|string|max:255',
            'upi_id' => 'nullable|string|max:150',
            'upi_payee_name' => 'nullable|string|max:150',
            'bank_account_holder' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:100',
            'bank_branch_ifsc' => 'nullable|string|max:255',
            'swift_or_vendor_id' => 'nullable|string|max:255',
            'invoice_prefix' => 'required|string|max:30',
            'invoice_padding' => 'required|integer|min:1|max:8',
            'default_sac_code' => 'nullable|string|max:30',
            'default_gst_rate' => 'required|numeric|min:0|max:100',
            'default_particulars_prefix' => 'required|string|max:255',
            'jurisdiction_text' => 'nullable|string|max:255',
            'footer_note' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'signature' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'qr_image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        foreach (['logo' => 'logo_path', 'signature' => 'signature_path', 'qr_image' => 'qr_image_path'] as $input => $column) {
            if ($request->boolean('remove_' . $input) && $setting->$column) {
                Storage::disk('public')->delete($setting->$column);
                $setting->$column = null;
            }
            if ($request->hasFile($input)) {
                if ($setting->$column) {
                    Storage::disk('public')->delete($setting->$column);
                }
                $setting->$column = $request->file($input)->store('company', 'public');
            }
        }

        $setting->fill(collect($validated)->except(['logo', 'signature', 'qr_image'])->all());
        $setting->save();

        return redirect()->route('company-settings.edit')->with('success', 'Company settings updated successfully.');
    }
}

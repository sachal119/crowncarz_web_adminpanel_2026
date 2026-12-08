<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FirebaseService;
use App\Services\Shift4PaymentService;
use App\Services\WhatsAppGatewayService;

class SystemSettingsController extends Controller
{
    protected $firebase;

    public function __construct(FirebaseService $firebase)
    {
        $this->firebase = $firebase;
    }

    public function index(WhatsAppGatewayService $wa, Shift4PaymentService $shift4)
    {
        if (!session('admin_logged_in')) {
            return redirect()->route('login')->with('error', 'Please login first.');
        }

        // Fetch settings from Firebase
        $settings = $this->firebase->getDatabase()
            ->getReference('system_settings')
            ->getValue() ?? [];

        $driversData = $this->firebase->getData('drivers') ?? [];
        $drivers = collect();

        foreach ($driversData as $id => $driver) {
            $driver['id'] = $id;
            $drivers->push($driver);
        }

        $waStatus = $wa->getStatus();

        $paymentConfig = [
            'provider'          => strtolower((string) ($settings['payment_link_provider'] ?? 'stripe')),
            'stripe_configured' => !empty(config('services.stripe.secret') ?: env('STRIPE_SECRET')),
            'shift4_configured' => $shift4->isConfigured(),
            'shift4_webhook_url'=> route('webhooks.shift4'),
        ];

        return view('admin.system-settings', compact('settings', 'drivers', 'waStatus', 'paymentConfig'));
    }

    public function update(Request $request)
    {
        $data = $request->only([
            'email', 'phone', 'address', 'whatsapp',
            'facebook', 'twitter', 'instagram', 'linkedin',
            'tiktok', 'snapchat', 'playstore', 'appstore',
            'currency', 'autocomplete_key',
            'whatsapp_gateway_url', 'whatsapp_api_key',
            'receipt_note', 'payment_link_provider'
        ]);

        if (array_key_exists('autocomplete_key', $data)) {
            $request->validate(['autocomplete_key' => ['nullable', 'string', 'max:255']]);
            $data['autocomplete_key'] = trim($data['autocomplete_key'] ?? '');
        }

        if (array_key_exists('payment_link_provider', $data)) {
            $request->validate(['payment_link_provider' => ['required', 'in:stripe,shift4']]);
            $data['payment_link_provider'] = strtolower(trim($data['payment_link_provider']));
        }

        $ref = $this->firebase->getDatabase()->getReference('system_settings');

        // Check if node exists
        $existing = $ref->getValue();

        if ($existing) {
            // If exists, update only given fields
            $ref->update($data);
        } else {
            // If not exists, create new record
            $ref->set($data);
        }

        $this->firebase->forgetReferenceData('system_settings');
        $this->firebase->forgetCachedData('system_settings');

        return redirect()->route('system.settings')
            ->with('success', 'System settings saved successfully!');
    }
}

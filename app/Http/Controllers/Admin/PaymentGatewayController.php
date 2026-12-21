<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Settings → Payment Gateways (Phase 11B): enable/disable each gateway, sandbox/live mode,
 * driver credential fields (stored encrypted — secrets are never echoed back), manual
 * instructions, sort order, and a "Test" button where the gateway allows it.
 */
class PaymentGatewayController extends Controller
{
    public function index(): View
    {
        $gateways = PaymentGateway::query()->orderBy('sort_order')->orderBy('id')->get()->map(function (PaymentGateway $gateway): array {
            $driver = $gateway->driver();
            $credentials = $gateway->credentials ?? [];

            return [
                'model' => $gateway,
                'fields' => $driver?->fields() ?? [],
                'credentials' => $credentials,
            ];
        });

        return view('admin.settings-payments', [
            'gateways' => $gateways,
            'types' => PaymentGateway::TYPE_LABELS,
        ]);
    }

    public function update(Request $request, PaymentGateway $paymentGateway): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:4000'],
            'mode' => ['required', 'string', 'in:sandbox,live'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];

        $driver = $paymentGateway->driver();
        $fields = $driver?->fields() ?? [];
        foreach ($fields as $field) {
            $rules['cred_'.$field['key']] = ['nullable', 'string', 'max:4000'];
        }

        $validated = $request->validate($rules);

        $credentials = $paymentGateway->credentials ?? [];
        foreach ($fields as $field) {
            $key = $field['key'];
            $input = trim((string) ($validated['cred_'.$key] ?? ''));

            if ($field['type'] === 'secret') {
                // Secrets are never echoed back: blank input keeps the saved value.
                if ($input !== '') {
                    $credentials[$key] = $input;
                }
            } else {
                $credentials[$key] = $input;
            }
        }
        $credentials = array_filter($credentials, fn ($v): bool => $v !== null && $v !== '');

        $paymentGateway->fill([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'mode' => $validated['mode'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_enabled' => $request->boolean('is_enabled'),
            'credentials' => $credentials === [] ? null : $credentials,
        ])->save();

        return redirect()->to(route('admin.settings.payments').'#gw-'.$paymentGateway->code)
            ->with('success', $paymentGateway->name.' saved.');
    }

    public function test(PaymentGateway $paymentGateway): RedirectResponse
    {
        $driver = $paymentGateway->driver();
        $target = redirect()->to(route('admin.settings.payments').'#gw-'.$paymentGateway->code);

        if (! $driver) {
            return $target->with('payment_test', ['code' => $paymentGateway->code, 'ok' => false, 'message' => 'This gateway has no driver to test (COD / manual gateways are verified by hand in Transactions).']);
        }

        try {
            $result = $driver->test($paymentGateway->driverConfig());
        } catch (\Throwable $e) {
            $result = ['ok' => false, 'message' => $e->getMessage()];
        }

        return $target->with('payment_test', [
            'code' => $paymentGateway->code,
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => (string) ($result['message'] ?? ''),
        ]);
    }
}

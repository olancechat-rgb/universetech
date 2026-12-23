<?php

namespace App\Services\Courier\Drivers;

/**
 * Contract for a Bangladesh courier API driver (Phase 22B).
 *
 * Each method returns a plain array; "request" inside the result is the business payload
 * (never the credentials) so the service can write it to courier_api_logs.
 */
interface CourierDriver
{
    /**
     * Credential form fields for the admin config page.
     *
     * @return array<int, array{key: string, label: string, type: string, hint?: string, default?: string, options?: array<string, string>}>
     */
    public function fields(): array;

    /**
     * @param array<string, mixed> $credentials
     * @return array{ok: bool, message: string, http_status?: ?int, response?: mixed, request?: mixed}
     */
    public function test(array $credentials, string $mode): array;

    /**
     * @param array<string, mixed> $credentials
     * @param array<string, mixed> $parcel
     * @return array{ok: bool, message: string, tracking_code?: ?string, consignment_id?: ?string, courier_status?: ?string, http_status?: ?int, request?: mixed, response?: mixed}
     */
    public function createParcel(array $credentials, string $mode, array $parcel): array;

    /**
     * @param array<string, mixed> $credentials
     * @param array<string, mixed> $consignment
     * @return array{ok: bool, message: string, courier_status?: ?string, http_status?: ?int, response?: mixed}
     */
    public function track(array $credentials, string $mode, array $consignment): array;
}

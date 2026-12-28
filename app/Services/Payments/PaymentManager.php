<?php

namespace App\Services\Payments;

class PaymentManager
{
    /** Portal method name → gateway key. */
    public const METHODS = [
        'bkash' => 'bkash',
        'nagad' => 'nagad',
        'card' => 'sslcommerz',
        'cocket' => 'simulated',
    ];

    public static function gateway(string $method): PaymentGateway
    {
        $key = self::METHODS[$method] ?? 'simulated';

        return match ($key) {
            'bkash' => new Gateways\BkashGateway,
            'nagad' => new Gateways\NagadGateway,
            'sslcommerz' => new Gateways\SslCommerzGateway,
            default => new Gateways\SimulatedGateway,
        };
    }

    /** Real gateway if configured, else simulated fallback. */
    public static function resolve(string $method): PaymentGateway
    {
        $gw = self::gateway($method);

        return $gw->configured() ? $gw : new Gateways\SimulatedGateway;
    }
}

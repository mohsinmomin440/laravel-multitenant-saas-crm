<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    protected Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    /**
     * Generate a new base32 secret key.
     */
    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    /**
     * Generate an SVG data URI of the TOTP QR Code.
     */
    public function getQrCodeDataUri(string $companyName, string $userEmail, string $secret): string
    {
        $qrCodeUrl = $this->google2fa->getQRCodeUrl($companyName, $userEmail, $secret);

        $renderer = new ImageRenderer(
            new RendererStyle(200, 2),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);
        $svgContent = $writer->writeString($qrCodeUrl);

        return 'data:image/svg+xml;base64,' . base64_encode($svgContent);
    }

    /**
     * Verify a 6-digit TOTP code against the secret key.
     */
    public function verifyCode(string $secret, string $code): bool
    {
        // Allow a small window of 1 clock tick (30s) drift
        return (bool) $this->google2fa->verifyKey($secret, $code, 1);
    }
}

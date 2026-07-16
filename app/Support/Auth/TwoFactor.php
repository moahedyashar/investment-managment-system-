<?php

declare(strict_types=1);

namespace App\Support\Auth;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

/**
 * Thin, testable wrapper around pragmarx/google2fa for TOTP enrolment and
 * verification, plus recovery-code generation and QR rendering.
 */
final class TwoFactor
{
    public function __construct(private readonly Google2FA $engine = new Google2FA) {}

    public function generateSecret(): string
    {
        return $this->engine->generateSecretKey();
    }

    public function verify(string $secret, string $code): bool
    {
        $code = trim($code);

        if ($code === '') {
            return false;
        }

        // A small window tolerates clock drift between server and authenticator.
        return $this->engine->verifyKey($secret, $code, 1);
    }

    /**
     * @return array<int, string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        return collect(range(1, $count))
            ->map(fn (): string => sprintf(
                '%s-%s',
                strtoupper(bin2hex(random_bytes(3))),
                strtoupper(bin2hex(random_bytes(3))),
            ))
            ->all();
    }

    public function qrCodeSvg(string $issuer, string $accountName, string $secret, int $size = 200): string
    {
        $url = $this->engine->getQRCodeUrl($issuer, $accountName, $secret);

        $writer = new Writer(new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd,
        ));

        return $writer->writeString($url);
    }
}

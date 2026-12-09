<?php

namespace App\Services;

use App\Models\Vehicle;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;
use RuntimeException;

class VehiclePassService
{
    public function issue(Vehicle $vehicle): string
    {
        $vehicle->update(['current_pass_id' => bin2hex(random_bytes(32))]);

        return $this->payload($vehicle->refresh());
    }

    public function payload(Vehicle $vehicle): string
    {
        if ($vehicle->current_pass_id === null) {
            return '';
        }

        $signedContent = implode('|', [
            'CDO-QR:v1',
            (string) $vehicle->getKey(),
            $vehicle->current_pass_id,
        ]);
        $signature = hash_hmac('sha256', $signedContent, $this->signingKey());

        return $signedContent.'|'.$signature;
    }

    /**
     * @return array{vehicle_id: int, pass_id: string}|null
     */
    public function decode(string $payload): ?array
    {
        if (preg_match('/^CDO-QR:v1\|([1-9][0-9]*)\|([a-f0-9]{64})\|([a-f0-9]{64})$/D', $payload, $matches) !== 1) {
            return null;
        }

        $signedContent = implode('|', ['CDO-QR:v1', $matches[1], $matches[2]]);
        $expectedSignature = hash_hmac('sha256', $signedContent, $this->signingKey());

        if (! hash_equals($expectedSignature, $matches[3])) {
            return null;
        }

        return [
            'vehicle_id' => (int) $matches[1],
            'pass_id' => $matches[2],
        ];
    }

    public function svg(string $payload): string
    {
        $qrCode = new QrCode(
            data: $payload,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 300,
            margin: 12,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        return (new SvgWriter)->write($qrCode)->getString();
    }

    private function signingKey(): string
    {
        $key = (string) config('app.key');

        if ($key === '') {
            throw new RuntimeException('The application key is required to issue and verify vehicle passes.');
        }

        return $key;
    }
}

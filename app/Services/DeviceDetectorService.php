<?php

namespace App\Services;

class DeviceDetectorService
{
    public function detectar(?string $userAgent): string
    {
        if (empty($userAgent)) {
            return 'Desconhecido';
        }

        $sistema = $this->detetarSistema($userAgent);
        $navegador = $this->detetarNavegador($userAgent);

        return "{$sistema} / {$navegador}";
    }

    private function detetarSistema(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') || str_contains($ua, 'iPod') => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Desconhecido',
        };
    }

    private function detetarNavegador(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Desconhecido',
        };
    }
}
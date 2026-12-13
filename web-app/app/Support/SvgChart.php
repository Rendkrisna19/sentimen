<?php

namespace App\Support;

/**
 * Grafik SVG sederhana yang dibuat di server, dipakai pada dokumen PDF (dompdf bisa merender SVG
 * sebagai gambar, tetapi tidak mendukung JavaScript sehingga ApexCharts tidak bisa dipakai di sana).
 */
final class SvgChart
{
    /**
     * Diagram lingkaran berlubang (donut).
     *
     * @param  list<array{value: int|float, color: string}>  $segments
     */
    public static function donut(array $segments, int $size = 170, ?string $center = null, ?string $caption = null): string
    {
        $total = array_sum(array_column($segments, 'value'));
        $c = $size / 2;
        $outer = $size / 2 - 2;
        $inner = $outer * 0.62;
        $body = '';

        if ($total <= 0) {
            $body = self::ring($c, $outer, $inner, '#E4E8F1');
        } else {
            $angle = -M_PI / 2;
            foreach (array_filter($segments, fn ($s) => $s['value'] > 0) as $segment) {
                $share = $segment['value'] / $total;

                if ($share >= 0.9999) {
                    $body = self::ring($c, $outer, $inner, $segment['color']);
                    break;
                }

                $next = $angle + $share * 2 * M_PI;
                $body .= self::slice($c, $outer, $inner, $angle, $next, $segment['color']);
                $angle = $next;
            }
        }

        if ($center !== null) {
            $body .= sprintf('<text x="%1$s" y="%2$s" text-anchor="middle" font-family="DejaVu Sans" font-size="%3$s" font-weight="bold" fill="#162034">%4$s</text>',
                $c, $c + ($caption ? 1 : 6), round($size * 0.14), e($center));
        }
        if ($caption !== null) {
            $body .= sprintf('<text x="%1$s" y="%2$s" text-anchor="middle" font-family="DejaVu Sans" font-size="%3$s" fill="#6B748A">%4$s</text>',
                $c, $c + $size * 0.13, round($size * 0.062), e($caption));
        }

        return sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 %1$d %1$d">%2$s</svg>', $size, $body);
    }

    /**
     * Logo aplikasi (gelembung ulasan dengan garis detak) sebagai SVG. dompdf tidak mendukung gradasi SVG,
     * jadi untuk PDF pakai $solid = true (warna biru polos).
     */
    public static function logo(int $size = 40, bool $solid = false): string
    {
        $fill = $solid ? '#1F4FD8' : 'url(#g)';

        return sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 40 40">'
            .'<defs><linearGradient id="g" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#1F4FD8"/><stop offset="1" stop-color="#16A68D"/></linearGradient></defs>'
            .'<rect width="40" height="40" rx="11" fill="%2$s"/>'
            .'<path d="M11.5 11h17a3 3 0 0 1 3 3v9.5a3 3 0 0 1-3 3H20l-5.5 4.5v-4.5h-3a3 3 0 0 1-3-3V14a3 3 0 0 1 3-3Z" fill="#ffffff"/>'
            .'<path d="M12.5 19h3.8l1.9-3.6 3.2 7.2 1.9-3.6h4.2" fill="none" stroke="#1F4FD8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
            .'</svg>', $size, $fill);
    }

    public static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private static function ring(float $c, float $outer, float $inner, string $color): string
    {
        return sprintf('<circle cx="%1$s" cy="%1$s" r="%2$s" fill="none" stroke="%3$s" stroke-width="%4$s"/>', $c, ($outer + $inner) / 2, $color, $outer - $inner);
    }

    private static function slice(float $c, float $outer, float $inner, float $from, float $to, string $color): string
    {
        $large = ($to - $from) > M_PI ? 1 : 0;
        $point = fn (float $r, float $a) => round($c + $r * cos($a), 3).' '.round($c + $r * sin($a), 3);

        return sprintf('<path d="M %s A %s %s 0 %d 1 %s L %s A %s %s 0 %d 0 %s Z" fill="%s"/>',
            $point($outer, $from), $outer, $outer, $large, $point($outer, $to),
            $point($inner, $to), $inner, $inner, $large, $point($inner, $from), $color);
    }
}

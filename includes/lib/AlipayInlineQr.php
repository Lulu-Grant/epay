<?php
namespace lib;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class AlipayInlineQr
{
    private const MAX_BYTES = 96;

    public static function render(string $url, string $tradeNo, array $gatewayRoots): ?string
    {
        if (strlen($url) > self::MAX_BYTES || !str_starts_with($url, 'https://')
            || preg_match('/[^\x21-\x7e]|[<>"\'\\\\]/', $url)) {
            return null;
        }
        $parts = parse_url($url);
        if (!$parts || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['fragment']) || ($parts['port'] ?? 443) !== 443) {
            return null;
        }
        $isAlipay = strtolower($parts['host']) === 'qr.alipay.com' && strlen($parts['path'] ?? '') > 1;
        if (!$isAlipay && !self::isOrderLink($url, $tradeNo, $gatewayRoots)) {
            return null;
        }

        try {
            $renderer = new ImageRenderer(new RendererStyle(230, 4), new SvgImageBackEnd());
            $xml = (new Writer($renderer))->writeString($url, 'UTF-8', ErrorCorrectionLevel::M());
            // Only embed the SVG element produced by our encoder, without the XML document header.
            $svg = ltrim(preg_replace('/^<\?xml\b[^?]*\?>/', '', $xml));
            if (str_starts_with($svg, '<svg ') && str_ends_with(rtrim($svg), '</svg>')) {
                return $svg;
            }
        } catch (\Throwable $e) {
            // A rendering failure must never restart the payment plugin.
        }
        error_log('[alipay-inline-qr] render_failed');
        return null;
    }

    private static function isOrderLink(string $url, string $tradeNo, array $gatewayRoots): bool
    {
        if ($tradeNo === '') return false;
        foreach ($gatewayRoots as $root) {
            if (!$root) continue;
            foreach (['submitwap', 'jspay', 'apppay', 'jsapipay', 'preauth'] as $method) {
                if ($url === rtrim($root, '/') . '/pay/' . $method . '/' . $tradeNo . '/') {
                    return true;
                }
            }
        }
        return false;
    }
}

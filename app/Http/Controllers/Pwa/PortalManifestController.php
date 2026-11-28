<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use App\Models\TableQrCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PortalManifestController extends Controller
{
    public function __invoke(string $token): JsonResponse
    {
        $restaurant = RestaurantProfile::current();
        $qr = TableQrCode::query()->where('token', $token)->where('status', 'active')->firstOrFail();

        $primary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $restaurant->primary_color)
            ? $restaurant->primary_color
            : '#B83A2D';

        return response()->json([
            'name' => $restaurant->commercial_name.' · Menú digital',
            'short_name' => Str::limit($restaurant->commercial_name, 15, ''),
            'description' => __('portal.meta_description'),
            'id' => '/mesa/'.$qr->token,
            'start_url' => route('portal.table', ['token' => $qr->token]),
            'scope' => url('/mesa/'.$qr->token),
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#FAF7F0',
            'theme_color' => $primary,
            'lang' => app()->getLocale(),
            'icons' => [
                [
                    'src' => '/icons/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => '/icons/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }
}

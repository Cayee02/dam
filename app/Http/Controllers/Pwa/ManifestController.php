<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $restaurant = RestaurantProfile::current();
        $primary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $restaurant->primary_color)
            ? $restaurant->primary_color
            : '#B83A2D';

        return response()->json([
            'name' => $restaurant->commercial_name,
            'short_name' => Str::limit($restaurant->commercial_name, 15, ''),
            'description' => __('auth.login_subtitle'),
            'id' => '/',
            'start_url' => route('dashboard'),
            'scope' => url('/'),
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#FAF7F0',
            'theme_color' => $primary,
            'lang' => app()->getLocale(),
            'icons' => [
                [
                    'src' => '/icons/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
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

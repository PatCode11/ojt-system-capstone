<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class AttendanceLocationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Reverse Geocode GPS Coordinates
    |--------------------------------------------------------------------------
    |
    | Converts latitude and longitude into a readable address.
    |
    | The coordinates are provided by the existing attendance
    | verification interface.
    |
    | This endpoint does not create or modify attendance records.
    |
    */

    public function reverse(Request $request): JsonResponse
    {
        /*
        |--------------------------------------------------------------------------
        | Validate Coordinates
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],
        ]);

        $latitude = round(
            (float) $validated['latitude'],
            5
        );

        $longitude = round(
            (float) $validated['longitude'],
            5
        );

        /*
        |--------------------------------------------------------------------------
        | Create Cache Key
        |--------------------------------------------------------------------------
        |
        | Repeated lookups for the same approximate coordinates
        | can reuse an earlier result.
        |
        */

        $cacheKey = 'ojt-attendance-location:'
            . hash(
                'sha256',
                sprintf(
                    '%.5f,%.5f',
                    $latitude,
                    $longitude
                )
            );

        /*
        |--------------------------------------------------------------------------
        | Check Cached Address
        |--------------------------------------------------------------------------
        */

        $cachedLocation = Cache::get(
            $cacheKey
        );

        if (is_array($cachedLocation)) {
            return response()->json([
                'success' => true,

                'location' => $cachedLocation,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Limit External Geocoding Requests
        |--------------------------------------------------------------------------
        |
        | The public Nominatim service has a strict usage policy.
        |
        | Cached results do not consume additional requests.
        |
        */

        $rateLimitKey = 'ojt-nominatim-global';

        if (
            RateLimiter::tooManyAttempts(
                $rateLimitKey,
                1
            )
        ) {
            return response()->json(
                [
                    'success' => false,

                    'message' =>
                        'Address lookup is temporarily busy. '
                        . 'Please try again shortly.',
                ],
                429
            );
        }

        RateLimiter::hit(
            $rateLimitKey,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Identify OJT Sync
        |--------------------------------------------------------------------------
        |
        | Nominatim requires requests to identify the application.
        |
        */

        $contactEmail = (string) config(
            'mail.from.address',
            ''
        );

        $userAgent = sprintf(
            'OJTSync-Attendance/1.0 (%s; contact: %s)',
            (string) config('app.url'),
            $contactEmail
        );

        /*
        |--------------------------------------------------------------------------
        | Request Address from OpenStreetMap Nominatim
        |--------------------------------------------------------------------------
        */

        try {
            $response = Http::withHeaders([
                'User-Agent' => $userAgent,

                'Accept-Language' => 'en',
            ])
                ->acceptJson()
                ->timeout(12)
                ->get(
                    'https://nominatim.openstreetmap.org/reverse',
                    [
                        'format' => 'jsonv2',

                        'lat' => $latitude,

                        'lon' => $longitude,

                        'zoom' => 18,

                        'addressdetails' => 1,
                    ]
                );
        } catch (Throwable $exception) {
            return response()->json(
                [
                    'success' => false,

                    'message' =>
                        'The address service is temporarily unavailable. '
                        . 'Your GPS coordinates can still be used '
                        . 'for attendance.',
                ],
                503
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Address Service Response
        |--------------------------------------------------------------------------
        */

        if (! $response->successful()) {
            return response()->json(
                [
                    'success' => false,

                    'message' =>
                        'Unable to retrieve an address at this time.',
                ],
                503
            );
        }

        $result = $response->json();

        if (
            ! is_array($result)
            || isset($result['error'])
        ) {
            return response()->json(
                [
                    'success' => false,

                    'message' =>
                        'No readable address was found for this location.',
                ],
                404
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Extract Address Components
        |--------------------------------------------------------------------------
        */

        $address = is_array(
            $result['address'] ?? null
        )
            ? $result['address']
            : [];

        $city =
            $address['city']
            ?? $address['municipality']
            ?? $address['town']
            ?? $address['city_district']
            ?? $address['village']
            ?? null;

        $barangay =
            $address['suburb']
            ?? $address['quarter']
            ?? $address['neighbourhood']
            ?? $address['hamlet']
            ?? null;

        $street =
            $address['road']
            ?? $address['pedestrian']
            ?? $address['footway']
            ?? null;

        $province =
            $address['state']
            ?? $address['province']
            ?? $address['region']
            ?? null;

        $country =
            $address['country']
            ?? null;

        $displayAddress =
            $result['display_name']
            ?? null;

        /*
        |--------------------------------------------------------------------------
        | Prepare Location Response
        |--------------------------------------------------------------------------
        */

        $location = [
            'city' => $city,

            'barangay' => $barangay,

            'street' => $street,

            'province' => $province,

            'country' => $country,

            'address' => $displayAddress,
        ];

        /*
        |--------------------------------------------------------------------------
        | Cache Address Result
        |--------------------------------------------------------------------------
        */

        Cache::put(
            $cacheKey,
            $location,
            now()->addDays(7)
        );

        /*
        |--------------------------------------------------------------------------
        | Successful Response
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,

            'location' => $location,
        ]);
    }
}
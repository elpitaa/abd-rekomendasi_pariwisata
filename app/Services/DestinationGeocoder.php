<?php

namespace App\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Exception\RequestException as GuzzleRequestException;

class DestinationGeocoder
{
    public function geocode(string $name, string $city): ?array
    {
        $query = trim($name . ', ' . $city . ', Indonesia');
        $cacheKey = 'destination-geocode:' . sha1(mb_strtolower($query));

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey) ?: null;
        }

        try {
            $result = Cache::lock('nominatim-request-lock', 15)->block(10, function () use ($query) {
                $lastRequestAt = Cache::get('nominatim-last-request-at');
                if ($lastRequestAt !== null) {
                    $waitMicroseconds = (int) ceil((1 - (microtime(true) - $lastRequestAt)) * 1_000_000);
                    if ($waitMicroseconds > 0) {
                        usleep($waitMicroseconds);
                    }
                }

                Cache::put('nominatim-last-request-at', microtime(true), 60);

                try {
                    $response = Http::acceptJson()
                        ->withUserAgent(config('services.nominatim.user_agent'))
                        ->withOptions([
                            'verify' => config('services.nominatim.ca_bundle') ?: true,
                        ])
                        ->timeout(8)
                        ->get(config('services.nominatim.url'), [
                            'q' => $query,
                            'format' => 'jsonv2',
                            'limit' => 1,
                            'countrycodes' => 'id',
                        ]);
                } catch (ConnectionException | GuzzleRequestException $exception) {
                    Log::warning('Geocoding request to Nominatim failed.', [
                        'query' => $query,
                        'message' => $exception->getMessage(),
                    ]);

                    return null;
                }

                if (!$response->successful()) {
                    Log::warning('Nominatim returned an unsuccessful response.', [
                        'query' => $query,
                        'status' => $response->status(),
                    ]);

                    return null;
                }

                $result = $response->json();
                if (!\is_array($result) || !isset($result[0]['lat'], $result[0]['lon'])) {
                    return false;
                }

                $latitude = $result[0]['lat'];
                $longitude = $result[0]['lon'];
                if (!is_numeric($latitude) || !is_numeric($longitude)) {
                    return false;
                }

                return [
                    'lat' => (float) $latitude,
                    'lon' => (float) $longitude,
                ];
            });
        } catch (LockTimeoutException $exception) {
            Log::warning('Timed out waiting to geocode a destination.', [
                'query' => $query,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if ($result === false) {
            Cache::put($cacheKey, false, now()->addDay());

            return null;
        }

        if (\is_array($result)) {
            Cache::forever($cacheKey, $result);
        }

        return $result;
    }
}

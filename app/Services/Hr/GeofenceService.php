<?php

namespace App\Services\Hr;

class GeofenceService
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Whether geofencing is active and has valid office coordinates configured.
     */
    public function isActive(): bool
    {
        return (bool) config('hr.geofence.enabled', false)
            && config('hr.geofence.latitude') !== null
            && config('hr.geofence.longitude') !== null;
    }

    /**
     * Whether the given clock action should be checked against the geofence.
     */
    public function shouldCheckAction(string $action): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        $actions = config('hr.geofence.check_actions', ['checkin']);

        return is_array($actions) && in_array($action, $actions, true);
    }

    /**
     * Calculate great-circle distance in meters using the Haversine formula.
     */
    public function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaPhi = deg2rad($lat2 - $lat1);
        $deltaLambda = deg2rad($lng2 - $lng1);

        $a = sin($deltaPhi / 2) ** 2
            + cos($phi1) * cos($phi2) * (sin($deltaLambda / 2) ** 2);
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return self::EARTH_RADIUS_METERS * $c;
    }

    /**
     * Check whether the given coordinates fall within the configured office geofence.
     *
     * @return array{allowed: bool, distance_meters: int, radius_meters: int, label: string}
     */
    public function check(float $latitude, float $longitude): array
    {
        $officeLat = (float) config('hr.geofence.latitude');
        $officeLng = (float) config('hr.geofence.longitude');
        $radius = max(1, (int) config('hr.geofence.radius_meters', 150));
        $label = (string) config('hr.geofence.label', 'Main Office');

        $distance = (int) round($this->distanceMeters($latitude, $longitude, $officeLat, $officeLng));

        return [
            'allowed' => $distance <= $radius,
            'distance_meters' => $distance,
            'radius_meters' => $radius,
            'label' => $label,
        ];
    }
}

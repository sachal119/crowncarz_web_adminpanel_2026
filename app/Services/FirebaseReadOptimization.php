<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

trait FirebaseReadOptimization
{
    /** Cache only reference collections; booking/payment/location leaves remain fresh. */
    public function readReferenceData(string $path)
    {
        $path = trim($path, '/');
        return Cache::remember('firebase_reference_v1_'.hash('sha256', $path), 60,
            fn () => $this->database->getReference($path)->getValue());
    }

    public function forgetReferenceData(string $path): void
    {
        $root = explode('/', trim($path, '/'))[0];
        if ($root === 'bookings') Cache::forget('firebase_open_search_v1');
        Cache::forget('firebase_reference_v1_'.hash('sha256', $root));
        if ($root === 'system_settings') {
            Cache::forget('firebase_reference_v1_'.hash('sha256', 'system_settings/autocomplete_key'));
        }
    }

    /** Exact indexed lookup. No root download or silent full-scan fallback. */
    public function findByField(string $path, string $field, $value): array
    {
        return $this->database->getReference($path)->orderByChild($field)
            ->equalTo($value)->getValue() ?? [];
    }

    /** Briefly share open-job results across debounced search requests. */
    public function getOpenBookingsForSearch(): array
    {
        return Cache::remember('firebase_open_search_v1', 5, fn () => $this->getOpenBookings());
    }

    /** Resolve legacy IDs without downloading booking history. Numeric IDs occur in older rows. */
    public function findBookingByLegacyId(string $id): ?array
    {
        $values = [$id];
        if (ctype_digit($id) && (string) (int) $id === $id) {
            $values[] = (int) $id;
        }
        foreach (['id', 'ref_no'] as $field) {
            foreach ($values as $value) {
                $rows = $this->database->getReference('bookings')->orderByChild($field)
                    ->equalTo($value)->limitToFirst(1)->getValue() ?? [];
                if ($rows) {
                    $key = array_key_first($rows);
                    return ['key' => (string) $key, 'data' => $rows[$key]];
                }
            }
        }
        return null;
    }

    /**
     * Read disjoint status ranges, excluding terminal jobs on the server.
     * Preserve overdue jobs, missing statuses and custom statuses; no last-N truncation.
     * Requires bookings/status index in the deployed RTDB rules.
     */
    public function getOpenBookings(array $excluded = ['completed', 'job_cancelled', 'no_show']): array
    {
        sort($excluded, SORT_STRING);
        $excluded = array_values(array_unique($excluded));
        $bookings = [];
        $previous = null;
        foreach ($excluded as $status) {
            $query = $this->database->getReference('bookings')->orderByChild('status');
            if ($previous !== null) {
                $query = $query->startAfter($previous);
            }
            $bookings += $query->endBefore($status)->getValue() ?? [];
            $previous = $status;
        }
        $query = $this->database->getReference('bookings')->orderByChild('status');
        if ($previous !== null) {
            $query = $query->startAfter($previous);
        }
        $bookings += $query->getValue() ?? [];
        return $bookings;
    }
}

<?php

namespace Tests\Feature;

use App\Services\FirebaseService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class FirebaseReadOptimizationTest extends TestCase
{
    private function service(object $database): FirebaseService
    {
        return new class($database) extends FirebaseService {
            public function __construct($database) { $this->database = $database; }
        };
    }

    public function test_reference_reads_share_cache_and_writes_invalidate_it(): void
    {
        Cache::flush();
        $database = new BandwidthDatabase(['drivers' => ['d1' => ['name' => 'Before']]]);
        $service = $this->service($database);
        $this->assertSame('Before', $service->getData('drivers')['d1']['name']);
        $this->assertSame('Before', $service->getData('drivers')['d1']['name']);
        $this->assertCount(1, $database->downloads);
        $service->updateData('drivers/d1', ['name' => 'After']);
        $this->assertSame('After', $service->getData('drivers')['d1']['name']);
        $this->assertCount(2, $database->downloads);
    }

    public function test_booking_leaves_are_never_cached(): void
    {
        $database = new BandwidthDatabase(['bookings' => ['b1' => ['status' => 'upcoming']]]);
        $service = $this->service($database);
        $this->assertSame('upcoming', $service->getData('bookings/b1')['status']);
        $database->data['bookings']['b1']['status'] = 'completed';
        $this->assertSame('completed', $service->getData('bookings/b1')['status']);
        $this->assertCount(2, $database->downloads);
    }

    public function test_open_jobs_keep_overdue_and_unknown_statuses_without_downloading_terminal_history(): void
    {
        $rows = [
            'overdue' => ['status' => 'upcoming', 'pickup_time' => '2020-01-01 10:00:00'],
            'custom' => ['status' => 'awaiting_review'],
            'missing' => ['ref_no' => 'legacy'],
            'empty' => ['status' => ''],
            'cancelled' => ['status' => 'job_cancelled'],
            'noshow' => ['status' => 'no_show'],
        ];
        for ($i = 0; $i < 200; $i++) $rows['done'.$i] = ['status' => 'completed'];
        $database = new BandwidthDatabase(['bookings' => $rows]);
        $actual = $this->service($database)->getOpenBookings();
        $this->assertEqualsCanonicalizing(['overdue', 'custom', 'missing', 'empty'], array_keys($actual));
        $this->assertSame(4, array_sum(array_column($database->downloads, 'rows')));
        foreach ($database->downloads as $read) $this->assertTrue($read['filtered']);
    }

    public function test_admin_exclusions_preserve_no_show_behavior(): void
    {
        $database = new BandwidthDatabase(['bookings' => ['n' => ['status' => 'no_show'], 'c' => ['status' => 'completed']]]);
        $this->assertSame(['n' => ['status' => 'no_show']], $this->service($database)->getOpenBookings(['completed', 'job_cancelled']));
    }

    public function test_search_cache_is_invalidated_after_booking_write(): void
    {
        Cache::flush();
        $database = new BandwidthDatabase(['bookings' => ['b' => ['status' => 'upcoming']]]);
        $service = $this->service($database);
        $this->assertCount(1, $service->getOpenBookingsForSearch());
        $this->assertCount(1, $service->getOpenBookingsForSearch());
        $this->assertCount(4, $database->downloads);
        $service->updateData('bookings/b', ['status' => 'completed']);
        $this->assertSame([], $service->getOpenBookingsForSearch());
        $this->assertCount(8, $database->downloads);
    }

    public function test_numeric_legacy_reference_resolves_without_root_scan(): void
    {
        $database = new BandwidthDatabase(['bookings' => [
            'push-key' => ['ref_no' => 123], 'unrelated' => ['ref_no' => 456],
        ]]);
        $this->assertSame(['key' => 'push-key', 'data' => ['ref_no' => 123]], $this->service($database)->findBookingByLegacyId('123'));
        foreach ($database->downloads as $read) $this->assertTrue($read['filtered']);
        $this->assertSame(1, array_sum(array_column($database->downloads, 'rows')));
    }

    public function test_exact_lookup_does_not_read_unrelated_bookings(): void
    {
        $database = new BandwidthDatabase(['bookings' => ['a' => ['email' => 'a@example.test'], 'b' => ['email' => 'b@example.test']]]);
        $this->assertSame(['a' => ['email' => 'a@example.test']], $this->service($database)->findByField('bookings', 'email', 'a@example.test'));
        $this->assertSame([['rows' => 1, 'filtered' => true]], $database->downloads);
    }
}

/** In-memory RTDB query double: records only rows returned over the simulated wire. */
class BandwidthDatabase
{
    public array $downloads = [];
    public function __construct(public array $data) {}
    public function getReference($path) { return new BandwidthQuery($this, $path); }
}
class BandwidthQuery
{
    private ?string $field = null;
    private array $conditions = [];
    private ?int $limit = null;
    public function __construct(private BandwidthDatabase $database, private string $path) {}
    public function orderByChild($field) { $copy = clone $this; $copy->field = $field; return $copy; }
    public function startAfter($value) { $copy = clone $this; $copy->conditions[] = fn($v) => $v !== null && strcmp((string)$v, $value) > 0; return $copy; }
    public function endBefore($value) { $copy = clone $this; $copy->conditions[] = fn($v) => $v === null || strcmp((string)$v, $value) < 0; return $copy; }
    public function limitToFirst($count) { $copy = clone $this; $copy->limit = $count; return $copy; }
    public function equalTo($value) { $copy = clone $this; $copy->conditions[] = fn($v) => $v === $value; return $copy; }
    public function getValue()
    {
        $value = $this->database->data;
        foreach (explode('/', $this->path) as $part) $value = $value[$part] ?? null;
        if ($this->field !== null) {
            $value = array_filter($value ?? [], function ($row) {
                foreach ($this->conditions as $condition) if (!$condition($row[$this->field] ?? null)) return false;
                return true;
            });
        }
        if ($this->limit !== null) $value = array_slice($value ?? [], 0, $this->limit, true);
        $this->database->downloads[] = ['rows' => is_array($value) ? count($value) : 0, 'filtered' => count($this->conditions) > 0];
        return $value;
    }
    public function update($data)
    {
        $value =& $this->database->data;
        foreach (explode('/', $this->path) as $part) $value =& $value[$part];
        $value = array_replace($value ?? [], $data);
        return $this;
    }
}

<?php
namespace Tests\Feature;

use App\Http\Controllers\BookingController;
use App\Services\FirebaseService;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class BookingBandwidthTest extends TestCase
{
    private function firebase()
    {
        $firebase = Mockery::mock(FirebaseService::class);
        return $firebase;
    }

    private function controller($firebase): BookingController
    {
        return new class($firebase) extends BookingController {
            public function __construct($firebase) { $this->firebase = $firebase; }
        };
    }

    public function test_previous_lookup_merges_phone_and_email_without_duplicates_or_root_read(): void
    {
        $firebase = $this->firebase();
        $booking = ['phone_no' => '0123', 'email' => 'a@example.test'];
        $firebase->shouldReceive('findByField')->once()->with('bookings', 'phone_no', '0123')->andReturn(['one' => $booking]);
        $firebase->shouldReceive('findByField')->once()->with('bookings', 'email', 'a@example.test')->andReturn(['one' => $booking]);
        $firebase->shouldNotReceive('getData');
        $result = $this->controller($firebase)->previous(new Request(['phone' => '0123', 'email' => 'a@example.test']));
        $this->assertCount(1, $result->getData(true));
        $this->assertSame('one', $result->getData(true)[0]['id']);
    }

    public function test_empty_previous_lookup_makes_no_database_reads(): void
    {
        $firebase = $this->firebase();
        $firebase->shouldNotReceive('findByField');
        $firebase->shouldNotReceive('getData');
        $this->assertSame([], $this->controller($firebase)->previous(new Request())->getData(true));
    }

    public function test_create_form_receives_cached_location_data_without_browser_database_reads(): void
    {
        session(['admin_logged_in' => true]);
        $firebase = $this->firebase();
        foreach (['drivers', 'vehicles', 'customers', 'stations', 'ports'] as $node) {
            $firebase->shouldReceive('getData')->once()->with($node)->andReturn([]);
        }
        $firebase->shouldReceive('getData')->once()->with('airports')->andReturn(['lhr' => ['post_code' => 'TW6', 'pickup_charge' => 5]]);
        $view = $this->controller($firebase)->create();
        $this->assertSame('booking_form', $view->name());
        $this->assertSame(5, $view->getData()['bookingLocations']['airports']['lhr']['pickup_charge']);
        $html = $view->render();
        $this->assertStringContainsString('const firebaseLocations = {', $html);
        $this->assertDoesNotMatchRegularExpression('/^import \{ initializeApp \}/m', $html);
    }
}

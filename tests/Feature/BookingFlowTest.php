<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Destination;
use App\Models\DestinationPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Destination $destination;
    protected DestinationPrice $adultPrice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->user = User::create([
            'name' => 'Pemesan Test',
            'email' => 'pemesan@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->destination = Destination::create([
            'name' => 'Danau Tambing',
            'slug' => 'danau-tambing',
            'description' => 'Danau indah di kaki gunung',
            'address' => 'Jl. Danau No. 1',
            'city' => 'Sigi',
            'is_active' => true,
        ]);

        $this->adultPrice = DestinationPrice::create([
            'destination_id' => $this->destination->id,
            'category' => 'dewasa',
            'label' => 'Tiket Dewasa',
            'price' => 15000,
            'is_active' => true,
        ]);
    }

    protected function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'visit_date' => now()->addDays(3)->format('Y-m-d'),
            'leader_name' => 'Budi Pemesan',
            'leader_phone' => '081234567891',
            'leader_email' => 'budi@example.com',
            'quantities' => [(string) $this->adultPrice->id => 2],
        ], $overrides);
    }

    /**
     * Booking form page requires authentication.
     */
    public function test_booking_page_requires_auth(): void
    {
        $this->get('/book/danau-tambing')->assertRedirect('/login');

        $this->actingAs($this->user)
            ->get('/book/danau-tambing')
            ->assertStatus(200)
            ->assertViewIs('app');
    }

    /**
     * Booking data API: active destination returns prices & coupons.
     */
    public function test_booking_create_data_returns_destination(): void
    {
        $this->actingAs($this->user)
            ->getJson('/api/book/danau-tambing')
            ->assertStatus(200)
            ->assertJsonStructure(['destination', 'coupons'])
            ->assertJsonPath('destination.name', 'Danau Tambing');
    }

    /**
     * Booking data API: unknown destination → 404, inactive → 403.
     */
    public function test_booking_create_data_validates_destination(): void
    {
        $this->actingAs($this->user)
            ->getJson('/api/book/destinasi-tidak-ada')
            ->assertStatus(404);

        $this->destination->update(['is_active' => false]);

        $this->actingAs($this->user)
            ->getJson('/api/book/danau-tambing')
            ->assertStatus(403);
    }

    /**
     * Guest cannot store a booking; authenticated user can.
     */
    public function test_guest_cannot_store_booking(): void
    {
        $this->postJson('/book/danau-tambing', $this->bookingPayload())
            ->assertStatus(401);
    }

    /**
     * Valid booking is stored as pending with correct amounts.
     */
    public function test_valid_booking_is_stored_pending(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/book/danau-tambing', $this->bookingPayload());

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $booking = Booking::where('user_id', $this->user->id)->first();

        $this->assertNotNull($booking);
        $this->assertEquals(Booking::STATUS_PENDING, $booking->status);
        // 2 × 15.000 + 5.000 service fee
        $this->assertEquals(30000, $booking->subtotal);
        $this->assertEquals(5000, $booking->service_fee);
        $this->assertEquals(35000, $booking->total_amount);
        $this->assertEquals(2, $booking->total_visitors);
        $this->assertCount(1, $booking->items);
    }

    /**
     * Zero visitors is rejected.
     */
    public function test_booking_requires_at_least_one_visitor(): void
    {
        $this->actingAs($this->user)
            ->postJson('/book/danau-tambing', $this->bookingPayload([
                'quantities' => [(string) $this->adultPrice->id => 0],
            ]))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('bookings', 0);
    }

    /**
     * Past visit date is rejected by validation.
     */
    public function test_booking_rejects_past_visit_date(): void
    {
        $this->actingAs($this->user)
            ->postJson('/book/danau-tambing', $this->bookingPayload([
                'visit_date' => now()->subDays(2)->format('Y-m-d'),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['visit_date']);
    }

    /**
     * Free booking (100% coupon) is auto-confirmed with a free payment and ticket.
     */
    public function test_free_booking_with_full_coupon_auto_confirms(): void
    {
        Coupon::create([
            'code' => 'GRATIS100',
            'name' => 'Promo Gratis',
            'discount_type' => Coupon::TYPE_PERCENTAGE,
            'discount_value' => 100,
            'usage_limit' => 10,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(7),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/book/danau-tambing', $this->bookingPayload([
                'coupon_code' => 'GRATIS100',
            ]));

        $response->assertStatus(201);

        $booking = Booking::where('user_id', $this->user->id)->first();

        $this->assertEquals(Booking::STATUS_CONFIRMED, $booking->status);
        $this->assertEquals(0, $booking->total_amount);
        $this->assertEquals('free', $booking->payments->first()->payment_type);
        $this->assertDatabaseHas('tickets', ['booking_id' => $booking->id]);
    }

    /**
     * Pending booking can be updated; visitors and totals recalculate.
     */
    public function test_pending_booking_can_be_updated(): void
    {
        $this->actingAs($this->user)
            ->postJson('/book/danau-tambing', $this->bookingPayload());

        $booking = Booking::where('user_id', $this->user->id)->first();

        $this->putJson("/booking/{$booking->order_number}", $this->bookingPayload([
            'quantities' => [(string) $this->adultPrice->id => 4],
        ]))
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $booking->refresh();

        $this->assertEquals(4, $booking->total_visitors);
        $this->assertEquals(60000, $booking->subtotal);
        $this->assertEquals(65000, $booking->total_amount);
    }

    /**
     * A user cannot view another user's booking.
     */
    public function test_user_cannot_view_other_users_booking(): void
    {
        $this->actingAs($this->user)
            ->postJson('/book/danau-tambing', $this->bookingPayload());

        $booking = Booking::where('user_id', $this->user->id)->first();

        $other = User::create([
            'name' => 'User Lain',
            'email' => 'lain@example.com',
            'phone' => '081234567892',
            'password' => Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($other)
            ->getJson("/api/booking/{$booking->order_number}")
            ->assertStatus(404);
    }

    /**
     * E-ticket PDF download returns a PDF document.
     */
    public function test_e_ticket_pdf_download(): void
    {
        Coupon::create([
            'code' => 'GRATIS100',
            'name' => 'Promo Gratis',
            'discount_type' => Coupon::TYPE_PERCENTAGE,
            'discount_value' => 100,
            'usage_limit' => 10,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(7),
            'is_active' => true,
        ]);

        $this->actingAs($this->user)
            ->postJson('/book/danau-tambing', $this->bookingPayload([
                'coupon_code' => 'GRATIS100',
            ]));

        $booking = Booking::where('user_id', $this->user->id)->first();

        $this->get("/booking/{$booking->order_number}/ticket")
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }
}

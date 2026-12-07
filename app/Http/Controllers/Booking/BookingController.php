<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;

use App\Http\Requests\Booking\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Destination;
use App\Services\Booking\BookingService;
use App\Services\Midtrans\MidtransService;
use App\Services\Notification\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    protected MidtransService $midtransService;
    protected BookingService $bookingService;
    protected NotificationService $notificationService;

    public function __construct(
        MidtransService $midtransService,
        BookingService $bookingService,
        NotificationService $notificationService
        )
    {
        $this->midtransService = $midtransService;
        $this->bookingService = $bookingService;
        $this->notificationService = $notificationService;
    }

    /**
     * Confirm cash payment - API-first
     */
    public function confirmCash($orderNumber)
    {
        $booking = $this->getBookingByOrder($orderNumber);

        if ($booking->status !== Booking::STATUS_PENDING) {
            return response()->json([
                'success' => true,
                'message' => 'Booking sudah dikonfirmasi.',
                'redirect' => route('booking.success', $booking->order_number)
            ]);
        }

        $this->bookingService->confirmCashPayment($booking);

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran tunai dikonfirmasi.',
            'redirect' => route('booking.success', $booking->order_number)
        ]);
    }

    /**
     * Show booking details - API-first
     */
    public function show($orderNumber)
    {
        $booking = $this->getBookingByOrder($orderNumber);
        $booking = $this->bookingService->autoHealBooking($booking, $this->midtransService);

        $booking->load(['destination.images']); // items, payment, tickets already loaded by getBookingByOrder()

        return response()->json(compact('booking'));
    }

    /**
     * Show booking form - API-first
     */
    public function create($slug)
    {
        // First check if destination exists at all (without active scope)
        $destinationExists = Destination::where('slug', $slug)->first();

        if (!$destinationExists) {
            return response()->json([
                'success' => false,
                'message' => 'Destinasi tidak ditemukan.'
            ], 404);
        }

        if (!$destinationExists->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Destinasi ini sedang tidak aktif untuk pemesanan.'
            ], 403);
        }

        $destination = $destinationExists->load([
            'images',
            'prices' => fn($q) => $q->where('is_active', true)
        ]);

        $coupons = \App\Models\Coupon::valid()
            ->get()
            ->filter(fn($coupon) => $this->isCouponApplicable($coupon, $destination))
            ->values();

        return response()->json(compact('destination', 'coupons'));
    }

    protected function isCouponApplicable($coupon, Destination $destination): bool
    {
        if ($coupon->applicable_destinations && count($coupon->applicable_destinations) > 0) {
            if (!in_array($destination->id, $coupon->applicable_destinations)) {
                return false;
            }
        }
        if (auth()->check() && $coupon->per_user_limit) {
            $userUsage = $coupon->usages()->where('user_id', auth()->id())->count();
            if ($userUsage >= $coupon->per_user_limit) {
                return false;
            }
        }
        return true;
    }

    /**
     * Store a new booking - API-first
     */
    public function store(StoreBookingRequest $request, $slug)
    {
        $destination = Destination::where('slug', $slug)->active()->with('prices')->firstOrFail();

        $validated = $request->validated();

        $calculation = $this->bookingService->calculateBookingItems(
            $validated['quantities'],
            $destination->prices
        );

        if ($calculation['total_visitors'] < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal 1 pengunjung diperlukan.',
                'errors' => ['quantities' => ['Minimal 1 pengunjung diperlukan.']]
            ], 422);
        }

        DB::beginTransaction();

        try {
            $serviceFee = 5000;
            $grossTotal = $calculation['subtotal'] + $serviceFee;

            $couponResult = $this->bookingService->applyCoupon(
                $validated['coupon_code'] ?? null,
                $grossTotal,
                $destination->id
            );

            $totalAmount = max(0, $grossTotal - $couponResult['discount']);

            $booking = Booking::create(array_merge([
                'order_number' => Booking::generateOrderNumber(),
                'user_id' => auth()->id(),
                'destination_id' => $destination->id,
                'visit_date' => $validated['visit_date'],
                'leader_name' => $validated['leader_name'],
                'leader_phone' => $validated['leader_phone'],
                'leader_email' => $validated['leader_email'],
                'total_visitors' => $calculation['total_visitors'],
                'subtotal' => $calculation['subtotal'],
                'service_fee' => $serviceFee,
                'discount' => $couponResult['discount'],
                'discount_code' => $couponResult['discount_code'],
                'total_amount' => $totalAmount,
                'status' => Booking::STATUS_PENDING,
            ], $calculation['summary']));

            foreach ($calculation['items'] as $item) {
                $booking->items()->create($item);
            }

            // Auto-confirm if free
            if ($totalAmount <= 0) {
                $booking->update([
                    'status' => Booking::STATUS_CONFIRMED,
                    'confirmed_at' => now(),
                ]);

                $booking->payments()->create([
                    'order_id' => $booking->order_number,
                    'payment_type' => 'free',
                    'payment_channel' => 'coupon',
                    'gross_amount' => 0,
                    'status' => 'success',
                    'paid_at' => now(),
                ]);

                if ($couponResult['discount_code']) {
                    $coupon = \App\Models\Coupon::findByCode($couponResult['discount_code']);
                    if ($coupon && auth()->id()) {
                        $coupon->markAsUsed(auth()->id(), $booking->id);
                    }
                }

                app(\App\Services\TicketService::class)->generateTicketsForBooking($booking);

                DB::commit();

                $this->notificationService->notifyBookingCreated($booking);
                $this->notificationService->notifyPaymentSuccess($booking);

                return response()->json([
                    'success' => true,
                    'message' => 'Booking berhasil dibuat!',
                    'redirect' => route('booking.success', $booking->order_number)
                ], 201);
            }

            DB::commit();

            $this->notificationService->notifyBookingCreated($booking);

            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil dibuat, lanjutkan pembayaran.',
                'redirect' => route('booking.payment', $booking->order_number)
            ], 201);

        }
        catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Booking error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'errors' => ['error' => [$e->getMessage()]]
            ], 500);
        }
    }

    /**
     * Show payment page - API-first
     */
    public function payment($orderNumber)
    {
        $booking = $this->getBookingByOrder($orderNumber);
        $booking = $this->bookingService->autoHealBooking($booking, $this->midtransService);

        if ($booking->status !== Booking::STATUS_PENDING) {
            return response()->json([
                'success' => true,
                'message' => 'Booking sudah dibayar.',
                'redirect' => route('booking.success', $booking->order_number)
            ]);
        }

        $snapToken = null;
        $errorMessage = null;

        try {
            $result = $this->midtransService->createSnapToken($booking);
            $snapToken = $result['success'] ? $result['snap_token'] : null;
            $errorMessage = $result['success'] ? null : ($result['message'] ?? 'Gagal membuat pembayaran');
        }
        catch (\Exception $e) {
            $errorMessage = 'Layanan pembayaran tidak tersedia: ' . $e->getMessage();
        }

        return response()->json(compact('booking', 'snapToken', 'errorMessage'));
    }

    /**
     * Show booking success page - API-first
     */
    public function success($orderNumber)
    {
        $booking = $this->getBookingByOrder($orderNumber);

        if ($booking->status === Booking::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran belum dilakukan.',
                'redirect' => route('booking.payment', $booking->order_number)
            ], 400);
        }

        $booking->load(['destination.images']); // items, payment, tickets already loaded by getBookingByOrder()

        return response()->json(compact('booking'));
    }

    protected function getBookingByOrder($orderNumber)
    {
        $query = Booking::where('order_number', $orderNumber)
            ->with(['destination', 'items', 'payment', 'tickets']);

        if (auth()->check()) {
            $query->where('user_id', auth()->id());
        }

        return $query->firstOrFail();
    }

    /**
     * Download E-Ticket PDF - returns file download
     */
    public function downloadTicket($orderNumber)
    {
        try {
            $booking = $this->getBookingByOrder($orderNumber);

            if (!in_array($booking->status, [Booking::STATUS_CONFIRMED, 'used'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'E-Ticket hanya tersedia untuk pesanan yang sudah lunas.'
                ], 400);
            }

            $booking->load(['destination']); // tickets, items already loaded by getBookingByOrder()

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.ticket', compact('booking'));

            return $pdf->download('E-Ticket-TNLL-' . $booking->order_number . '.pdf');
        }
        catch (\Exception $e) {
            \Log::error('PDF Download Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download Invoice PDF - returns file download
     */
    public function downloadInvoice($orderNumber)
    {
        try {
            $booking = $this->getBookingByOrder($orderNumber);

            $booking->load(['destination']); // items, payment already loaded by getBookingByOrder()

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice', compact('booking'))
                ->setPaper([0, 0, 226.77, 600], 'portrait');

            return $pdf->download('Invoice-TNLL-' . $booking->order_number . '.pdf');
        }
        catch (\Exception $e) {
            \Log::error('Invoice PDF Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat invoice: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show edit form - API-first
     */
    public function edit($orderNumber)
    {
        $booking = $this->getBookingByOrder($orderNumber);

        if ($booking->status !== Booking::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'Booking yang sudah dibayar tidak dapat diubah.',
                'redirect' => route('booking.show', $orderNumber)
            ], 400);
        }

        $booking->load(['destination.prices' => fn($q) => $q->where('is_active', true), 'items']);

        $coupons = \App\Models\Coupon::valid()
            ->get()
            ->filter(fn($coupon) => $this->isCouponApplicable($coupon, $booking->destination))
            ->values();

        return response()->json([
            'booking' => $booking,
            'destination' => $booking->destination,
            'coupons' => $coupons,
        ]);
    }

    /**
     * Update pending booking - API-first
     */
    public function update(StoreBookingRequest $request, $orderNumber)
    {
        $booking = $this->getBookingByOrder($orderNumber);

        if ($booking->status !== Booking::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'Booking yang sudah dibayar tidak dapat diubah.'
            ], 400);
        }

        $destination = $booking->destination->load('prices');

        $validated = $request->validated();

        $calculation = $this->bookingService->calculateBookingItems(
            $validated['quantities'],
            $destination->prices
        );

        if ($calculation['total_visitors'] < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal 1 pengunjung diperlukan.',
                'errors' => ['quantities' => ['Minimal 1 pengunjung diperlukan.']]
            ], 422);
        }

        DB::beginTransaction();

        try {
            $serviceFee = 5000;
            $grossTotal = $calculation['subtotal'] + $serviceFee;

            $couponResult = $this->bookingService->applyCoupon(
                $validated['coupon_code'] ?? null,
                $grossTotal,
                $destination->id
            );

            $totalAmount = max(0, $grossTotal - $couponResult['discount']);

            $booking->update(array_merge([
                'visit_date' => $validated['visit_date'],
                'leader_name' => $validated['leader_name'],
                'leader_phone' => $validated['leader_phone'],
                'leader_email' => $validated['leader_email'],
                'total_visitors' => $calculation['total_visitors'],
                'subtotal' => $calculation['subtotal'],
                'service_fee' => $serviceFee,
                'discount' => $couponResult['discount'],
                'discount_code' => $couponResult['discount_code'],
                'total_amount' => $totalAmount,
            ], $calculation['summary']));

            $booking->items()->delete();
            foreach ($calculation['items'] as $item) {
                $booking->items()->create($item);
            }

            if ($totalAmount <= 0) {
                $booking->update([
                    'status' => Booking::STATUS_CONFIRMED,
                    'confirmed_at' => now(),
                ]);

                $booking->payments()->delete();
                $booking->payments()->create([
                    'order_id' => $booking->order_number,
                    'payment_type' => 'free',
                    'payment_channel' => 'coupon',
                    'gross_amount' => 0,
                    'status' => 'success',
                    'paid_at' => now(),
                ]);

                if ($couponResult['discount_code']) {
                    $coupon = \App\Models\Coupon::findByCode($couponResult['discount_code']);
                    if ($coupon && auth()->id()) {
                        $coupon->markAsUsed(auth()->id(), $booking->id);
                    }
                }

                app(\App\Services\TicketService::class)->generateTicketsForBooking($booking);

                DB::commit();

                $this->notificationService->notifyPaymentSuccess($booking);

                return response()->json([
                    'success' => true,
                    'message' => 'Booking berhasil diperbarui dan dikonfirmasi!',
                    'redirect' => route('booking.success', $booking->order_number)
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil diperbarui!',
                'redirect' => route('booking.payment', $booking->order_number)
            ]);

        }
        catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Booking update error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'errors' => ['error' => [$e->getMessage()]]
            ], 500);
        }
    }
}

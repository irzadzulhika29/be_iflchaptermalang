<?php

namespace App\Http\Controllers\Volunteer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\ReferralCode;
use Illuminate\Http\Request;

class ReferralCodeController extends Controller
{
    /**
     * Validasi kode referral sebelum submit (Legacy - for We Care Them 2025)
     * GET /api/v1/volunteer/referral-code/validate/{code}
     */
    public function validateReferralCodeLegacy(string $code)
    {
        $code = strtoupper(trim($code));

        $referralCode = ReferralCode::where('code', $code)
            ->where('event_name', 'We Care Them 2025')
            ->first();

        if (!$referralCode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Referral code not found',
                'valid' => false,
            ], 404);
        }

        $isValid = $referralCode->isValid();

        if (!$isValid) {
            return response()->json([
                'status' => 'error',
                'valid' => false,
                'message' => $referralCode->getInvalidReason(),
            ], 400);
        }

        // Calculate preview discount
        $originalPrice = 75000; // TODO: Change to event price
        $discountAmount = $referralCode->calculateDiscount($originalPrice);

        return response()->json([
            'status' => 'success',
            'valid' => true,
            'message' => 'Referral code is valid!',
            'data' => [
                'code' => $referralCode->code,
                'description' => $referralCode->description,
                'discount_type' => $referralCode->discount_type,
                'discount_value' => $referralCode->discount_value,
                'discount_text' => $referralCode->discount_text,
                'preview' => [
                    'original_price' => $originalPrice,
                    'discount_amount' => $discountAmount,
                    'final_price' => $originalPrice - $discountAmount,
                    'you_save' => $discountAmount,
                ],
                'remaining_usage' => $referralCode->remaining_usage,
                'valid_until' => $referralCode->valid_until?->format('d M Y H:i'),
            ],
        ]);
    }

    public function validateReferralCode(Request $request, string $eventId)
    {
        $request->validate([
            'code' => 'required|string|max:50',
        ]);

        $code = strtoupper(trim($request->code));
        $user = auth()->user();

        $event = Event::find($eventId);

        if (!$event) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event tidak ditemukan',
            ], 404);
        }

        if ($event->status !== 'open') {
            return response()->json([
                'status' => 'error',
                'message' => 'Event tidak dapat digunakan karena status tidak aktif',
            ], 400);
        }

        // Cek apakah user sudah pernah validasi/pakai referral code untuk event ini
        $existingUsage = \App\Models\ReferralCodeUsage::where('user_id', $user->id)
            ->where('event_id', $eventId)
            ->first();

        if ($existingUsage) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda sudah menggunakan kode referral untuk event ini',
                'data' => [
                    'used_code' => $existingUsage->referral_code,
                    'discount_received' => $existingUsage->discount_amount,
                    'status' => $existingUsage->status,
                ]
            ], 400);
        }

        $referralCode = ReferralCode::where('code', $code)
            ->where('event_id', $eventId)
            ->first();

        if (!$referralCode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode referral tidak valid atau sudah tidak berlaku',
            ], 400);
        }

        if (!$referralCode->isValid()) {
            return response()->json([
                'status' => 'error',
                'message' => $referralCode->getInvalidReason(),
            ], 400);
        }

        $originalPrice = (float) $event->price;

        if ($originalPrice <= 0) {
            $discountAmount = 0;
            $finalPrice = 0;
        } else {
            $discountAmount = $referralCode->calculateDiscount($originalPrice);
            $finalPrice = max(0, $originalPrice - $discountAmount);
        }

        // Buat record usage dan increment used_count
        \App\Models\ReferralCodeUsage::create([
            'user_id' => $user->id,
            'event_id' => $eventId,
            'referral_code_id' => $referralCode->id,
            'referral_code' => $referralCode->code,
            'discount_amount' => $discountAmount,
            'status' => \App\Models\ReferralCodeUsage::STATUS_VALIDATED,
            'validated_at' => now(),
        ]);

        $referralCode->incrementUsedCount();

        return response()->json([
            'status' => 'success',
            'valid' => true,
            'message' => 'Kode referral berhasil digunakan!',
            'data' => [
                'code' => $referralCode->code,
                'description' => $referralCode->description,
                'discount_info' => [
                    'type' => $referralCode->discount_type,
                    'value' => $referralCode->discount_value,
                    'text' => $referralCode->discount_text,
                ],
                'price_calculation' => [
                    'original_price' => $originalPrice,
                    'discount_amount' => $discountAmount,
                    'final_price' => $finalPrice,
                    'you_save' => $discountAmount,
                ],
                'remaining_usage' => $referralCode->remaining_usage - 1,
                'valid_until' => $referralCode->valid_until?->format('d M Y H:i'),
            ],
        ]);
    }

    /**
     * Get available referral codes for event
     * GET /api/v1/volunteer/events/{eventId}/referral-codes
     */
    public function getAvailableReferralCodes(string $eventId)
    {
        $user = auth()->user();

        $event = Event::find($eventId);

        if (!$event) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event tidak ditemukan',
            ], 404);
        }

        $userUsage = \App\Models\ReferralCodeUsage::where('user_id', $user->id)
            ->where('event_id', $eventId)
            ->first();

        $referralCodes = ReferralCode::where('event_id', $eventId)
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get();

        $availableCodes = $referralCodes->filter(function ($code) {
            return $code->isValid();
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Referral codes retrieved successfully',
            'data' => [
                'event' => [
                    'id' => $event->id,
                    'title' => $event->title,
                    'price' => $event->price,
                ],
                'user_has_used_code' => !is_null($userUsage),
                'used_code_info' => $userUsage ? [
                    'code' => $userUsage->referral_code,
                    'discount_amount' => $userUsage->discount_amount,
                    'status' => $userUsage->status,
                ] : null,
                'available_codes' => $availableCodes->map(function ($code) use ($event) {
                    $originalPrice = (float) $event->price;
                    $discountAmount = $code->calculateDiscount($originalPrice);

                    return [
                        'code' => $code->code,
                        'description' => $code->description,
                        'discount_info' => [
                            'type' => $code->discount_type,
                            'value' => $code->discount_value,
                            'text' => $code->discount_text,
                        ],
                        'preview' => [
                            'original_price' => $originalPrice,
                            'discount_amount' => $discountAmount,
                            'final_price' => max(0, $originalPrice - $discountAmount),
                            'you_save' => $discountAmount,
                        ],
                        'remaining_usage' => $code->remaining_usage,
                        'valid_until' => $code->valid_until?->format('d M Y H:i'),
                    ];
                })->values(),
            ],
        ]);
    }
}

<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'visit_date' => 'required|date|after_or_equal:today',
            'leader_name' => 'required|string|max:255',
            'leader_phone' => 'required|string|max:20',
            'leader_email' => 'required|email',
            'quantities' => 'required|array',
            'quantities.*' => 'integer|min:0',
            'coupon_code' => 'nullable|string|max:50',
        ];
    }
}

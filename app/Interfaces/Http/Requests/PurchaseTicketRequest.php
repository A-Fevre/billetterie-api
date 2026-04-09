<?php

namespace App\Interfaces\Http\Requests;

use App\Domain\Ticket\TicketType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'               => ['required', Rule::enum(TicketType::class)],
            'quantity'           => ['required', 'integer', 'min:1', 'max:10'],
            'payment_intent_id'  => ['required', 'string'],
        ];
    }
}

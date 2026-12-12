<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation stays channel-agnostic on purpose: "to" is an email for the
     * mail channel and a phone number for sms, so the channel owns its own
     * format rules. An unknown channel is rejected by the resolver, not here,
     * so adding a channel never means editing this file.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', 'string', 'max:50'],
            'provider' => ['nullable', 'string', 'max:50'],
            'to' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SignalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'    => ['required', 'string', 'in:offer,answer,ice-candidate'],
            'payload' => ['required', 'array', 'max:10'],
            // Older clients send SDP as a string; the current browser client
            // sends {type, sdp}. Both shapes are accepted and size-limited.
            // The browser sends RTCSessionDescription as {type, sdp}: without its type kept
            // here the other side cannot read the offer, and the call never connects.
            'payload.type' => ['sometimes', 'nullable', 'string', 'in:offer,answer,pranswer,rollback'],
            'payload.sdp' => ['nullable'],
            'payload.sdp.sdp' => ['sometimes', 'string', 'max:100000'],
            'payload.sdp.type' => ['sometimes', 'string', 'in:offer,answer,pranswer,rollback'],
            // RTCIceCandidate is normally sent as an object. Older clients
            // send the candidate string with sdpMid/index alongside it.
            'payload.candidate' => ['nullable'],
            'payload.sdpMid' => ['sometimes', 'nullable', 'string', 'max:255'],
            'payload.sdpMLineIndex' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $sdp = $this->input('payload.sdp');
            if (is_string($sdp) && strlen($sdp) > 100000) {
                $validator->errors()->add('payload.sdp', __('حجم بيانات SDP يتجاوز الحد المسموح.'));
            } elseif ($sdp !== null && ! is_string($sdp) && ! is_array($sdp)) {
                $validator->errors()->add('payload.sdp', __('بيانات SDP غير صالحة.'));
            }

            $candidate = $this->input('payload.candidate');
            if (is_string($candidate) && strlen($candidate) > 5000) {
                $validator->errors()->add('payload.candidate', __('حجم بيانات ICE يتجاوز الحد المسموح.'));
            } elseif ($candidate !== null && ! is_string($candidate) && ! is_array($candidate)) {
                $validator->errors()->add('payload.candidate', __('بيانات ICE غير صالحة.'));
            } elseif (is_array($candidate)) {
                if (isset($candidate['candidate']) && (! is_string($candidate['candidate']) || strlen($candidate['candidate']) > 5000)) {
                    $validator->errors()->add('payload.candidate.candidate', __('بيانات ICE غير صالحة.'));
                }
                if (isset($candidate['sdpMid']) && (! is_string($candidate['sdpMid']) || strlen($candidate['sdpMid']) > 255)) {
                    $validator->errors()->add('payload.candidate.sdpMid', __('بيانات ICE غير صالحة.'));
                }
                if (isset($candidate['sdpMLineIndex']) && (! is_int($candidate['sdpMLineIndex']) || $candidate['sdpMLineIndex'] < 0 || $candidate['sdpMLineIndex'] > 100)) {
                    $validator->errors()->add('payload.candidate.sdpMLineIndex', __('بيانات ICE غير صالحة.'));
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'type.required'    => __('نوع إشارة WebRTC مطلوب.'),
            'type.in'          => __('نوع الإشارة يجب أن يكون offer أو answer أو ice-candidate.'),
            'payload.required' => __('حمولة الإشارة (payload) مطلوبة.'),
            'payload.array'    => __('حمولة الإشارة يجب أن تكون مصفوفة بيانات صالحة.'),
        ];
    }
}

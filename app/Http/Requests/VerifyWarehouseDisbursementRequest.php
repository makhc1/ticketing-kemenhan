<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyWarehouseDisbursementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:disetujui,ditolak'],
            'old_part_status' => ['nullable', 'string', Rule::in(array_keys(config('service_hardware.old_part_statuses', [])))],
            'verification_note' => ['nullable', 'required_if:decision,ditolak', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan verifikasi wajib dipilih.',
            'decision.in' => 'Keputusan verifikasi harus disetujui atau ditolak.',
            'old_part_status.in' => 'Status barang bekas tidak valid.',
            'verification_note.required_if' => 'Catatan alasan penolakan wajib diisi.',
        ];
    }
}

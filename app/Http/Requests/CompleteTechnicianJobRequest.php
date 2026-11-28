<?php

namespace App\Http\Requests;

use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CompleteTechnicianJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $ticket = $this->route('ticket');

        if (! $user || ! $ticket instanceof Ticket) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isTechnician()) {
            return false;
        }

        $technicianId = Technician::where('user_id', $user->id)->value('id');
        if (! $technicianId) {
            return false;
        }

        if ((int) $ticket->primary_technician_id === (int) $technicianId) {
            return true;
        }

        return TicketAssignment::where('ticket_id', $ticket->id)
            ->where('technician_id', $technicianId)
            ->where('status', '!=', 'dibatalkan')
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $ticket = $this->route('ticket');
        $hasExistingProof = $ticket instanceof Ticket
            && $ticket->attachments()->where('category', 'completion_proof')->exists();

        return [
            'photos' => $hasExistingProof
                ? ['nullable', 'array', 'max:5']
                : ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'parts' => ['nullable', 'array', 'max:20'],
            'parts.*.category' => ['required', 'string', Rule::in(config('service_hardware.part_categories', []))],
            'parts.*.part_name' => ['required', 'string', 'max:180'],
            'parts.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'parts.*.old_part_status' => ['required', 'string', Rule::in(array_keys(config('service_hardware.old_part_statuses', [])))],
            'parts.*.note' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'Minimal 1 foto bukti hasil servis wajib diunggah sebelum menandai selesai.',
            'photos.min' => 'Minimal 1 foto bukti hasil servis wajib diunggah sebelum menandai selesai.',
            'photos.max' => 'Maksimal 5 foto bukti dalam sekali kirim.',
            'photos.*.image' => 'Berkas bukti harus berupa foto (JPG, PNG, atau WebP).',
            'photos.*.mimes' => 'Format foto yang didukung: jpg, jpeg, png, atau webp.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
            'parts.max' => 'Maksimal 20 baris komponen dalam satu kali pencatatan.',
            'parts.*.category.required' => 'Kategori barang wajib dipilih.',
            'parts.*.category.in' => 'Kategori barang tidak valid.',
            'parts.*.part_name.required' => 'Nama atau spesifikasi barang wajib diisi.',
            'parts.*.part_name.max' => 'Nama barang maksimal 180 karakter.',
            'parts.*.quantity.required' => 'Jumlah barang wajib diisi.',
            'parts.*.quantity.integer' => 'Jumlah barang harus berupa angka bulat.',
            'parts.*.quantity.min' => 'Jumlah barang minimal 1 unit.',
            'parts.*.quantity.max' => 'Jumlah barang maksimal 99 unit.',
            'parts.*.old_part_status.required' => 'Status barang bekas/lama wajib dipilih.',
            'parts.*.old_part_status.in' => 'Status barang bekas tidak valid.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $ticket = $this->route('ticket');
                if (! $ticket instanceof Ticket) {
                    return;
                }

                $ticket->loadMissing('status');
                $currentSlug = $ticket->status?->slug;

                if (! in_array($currentSlug, ['dalam_perbaikan', 'menunggu_sparepart'], true)) {
                    $validator->errors()->add(
                        'note',
                        'Tiket harus berada pada tahap Dikerjakan atau Menunggu Sparepart untuk setor bukti selesai.'
                    );
                }
            },
        ];
    }
}

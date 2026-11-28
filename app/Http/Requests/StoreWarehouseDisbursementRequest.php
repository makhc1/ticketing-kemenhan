<?php

namespace App\Http\Requests;

use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreWarehouseDisbursementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isTechnician());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source_type' => ['required', 'string', 'in:tiket,non_tiket'],
            'ticket_id' => ['nullable', 'required_if:source_type,tiket', 'exists:tickets,id'],
            'unit_id' => ['nullable', 'required_if:source_type,non_tiket', 'exists:units,id'],
            'room_name' => ['nullable', 'required_if:source_type,non_tiket', 'string', 'max:150'],
            'category' => ['required', 'string', Rule::in(config('service_hardware.part_categories', []))],
            'part_name' => ['required', 'string', 'max:180'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'old_part_status' => ['required', 'string', Rule::in(array_keys(config('service_hardware.old_part_statuses', [])))],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'source_type.required' => 'Sumber pengeluaran barang wajib dipilih.',
            'ticket_id.required_if' => 'Tiket servis terkait wajib dipilih.',
            'unit_id.required_if' => 'Satker / Unit penerima wajib dipilih untuk pengeluaran non-tiket.',
            'room_name.required_if' => 'Nama atau nomor ruangan wajib diisi untuk pengeluaran non-tiket.',
            'category.required' => 'Kategori barang wajib dipilih.',
            'category.in' => 'Kategori barang tidak valid.',
            'part_name.required' => 'Nama atau spesifikasi barang wajib diisi.',
            'quantity.required' => 'Jumlah barang wajib diisi.',
            'quantity.min' => 'Jumlah barang minimal 1 unit.',
            'quantity.max' => 'Jumlah barang maksimal 99 unit.',
            'old_part_status.required' => 'Status barang bekas/lama wajib dipilih.',
            'old_part_status.in' => 'Status barang bekas tidak valid.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();
                if (! $user || ! $user->isTechnician() || $this->string('source_type')->toString() !== 'tiket') {
                    return;
                }

                $ticketId = $this->integer('ticket_id');
                if ($ticketId <= 0) {
                    return;
                }

                $technicianId = Technician::where('user_id', $user->id)->value('id');
                $ticket = Ticket::find($ticketId);
                if (! $technicianId || ! $ticket) {
                    $validator->errors()->add('ticket_id', 'Tiket tidak valid atau profil teknisi tidak ditemukan.');

                    return;
                }

                $isAssigned = (int) $ticket->primary_technician_id === (int) $technicianId
                    || TicketAssignment::where('ticket_id', $ticket->id)
                        ->where('technician_id', $technicianId)
                        ->where('status', '!=', 'dibatalkan')
                        ->exists();

                if (! $isAssigned) {
                    $validator->errors()->add('ticket_id', 'Anda hanya dapat mengajukan barang keluar untuk tiket yang ditugaskan kepada Anda.');
                }
            },
        ];
    }
}

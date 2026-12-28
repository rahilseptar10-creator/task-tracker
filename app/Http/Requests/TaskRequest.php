<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    /**
     * Semua pengguna boleh mengakses form karena aplikasi berjalan lokal tanpa login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan spasi berlebih sebelum validasi dijalankan.
     */
    protected function prepareForValidation(): void
    {
        $catatan = is_string($this->input('catatan')) ? trim($this->input('catatan')) : null;

        $this->merge([
            'judul' => is_string($this->input('judul')) ? trim($this->input('judul')) : $this->input('judul'),
            'mata_kuliah' => is_string($this->input('mata_kuliah')) ? trim($this->input('mata_kuliah')) : $this->input('mata_kuliah'),
            'deadline' => is_string($this->input('deadline')) ? trim($this->input('deadline')) : $this->input('deadline'),
            'status' => is_string($this->input('status')) ? trim($this->input('status')) : Task::STATUS_BELUM,
            'catatan' => $catatan === '' ? null : $catatan,
        ]);
    }

    /**
     * Aturan validasi input tambah/ubah tugas.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:120'],
            'mata_kuliah' => ['required', 'string', 'max:80'],
            'deadline' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(array_keys(Task::LABEL_STATUS))],
            'catatan' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * Pesan kesalahan validasi dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul tugas wajib diisi.',
            'judul.max' => 'Judul tugas maksimal 120 karakter.',
            'mata_kuliah.required' => 'Mata kuliah wajib diisi.',
            'mata_kuliah.max' => 'Nama mata kuliah maksimal 80 karakter.',
            'deadline.required' => 'Pilih tanggal deadline yang valid.',
            'deadline.date_format' => 'Pilih tanggal deadline yang valid.',
            'status.required' => 'Status tugas wajib dipilih.',
            'status.in' => 'Status tugas tidak valid.',
            'catatan.max' => 'Catatan maksimal 300 karakter.',
        ];
    }
}

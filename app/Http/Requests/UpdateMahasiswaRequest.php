<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMahasiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nim' => ['sometimes', 'required', 'string', 'max:20',
                Rule::unique('mahasiswas', 'nim')->ignore($this->route('mahasiswa'))],
            'nama'     => ['sometimes', 'required', 'string', 'max:100'],
            'angkatan' => ['sometimes', 'required', 'integer', 'min:2000', 'max:'.date('Y')],
            'jurusan'  => ['sometimes', 'required', 'string', 'max:100'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\ClientType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clientId = $this->route('client')?->id;

        return [
            'raison_sociale' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ClientType::class)],
            'adresse' => ['nullable', 'string', 'max:500'],
            'ville' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable', 'email', 'max:255',
                Rule::unique('clients', 'email')->ignore($clientId),
            ],
            'telephone' => [
                'nullable', 'string', 'max:30',
                'regex:/^\+\d{7,15}$/',
                Rule::unique('clients', 'telephone')->ignore($clientId),
            ],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'raison_sociale.required' => 'La raison sociale est obligatoire.',
            'type.required' => 'Le type de client est obligatoire.',
            'email.unique' => 'Cet email est déjà utilisé par un autre client.',
            'telephone.regex' => 'Le téléphone doit être au format international (ex: +237698586208).',
            'telephone.unique' => 'Ce numéro de téléphone est déjà utilisé par un autre client.',
        ];
    }
}

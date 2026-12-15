<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Rules\AvailableOrganizerIdentity;
use App\Support\ErrorHandler;
use Illuminate\Validation\Rule;

/** Contrat d’entrée de POST /register, aligné sur les contraintes de utilisateur. */
class RegisterRequest extends AuthRequest
{
    protected $redirectRoute = 'register';

    /** Seul ce code demande une préinscription ; il n’attribue jamais le rôle directement. */
    public function wantsOrganizer(): bool
    {
        return $this->input('role') === Role::ORGANIZER_CODE;
    }

    /** @return array<string, array<mixed>> Le rôle choisi n’est qu’une intention, jamais une attribution. */
    public function rules(): array
    {
        // Une demande organisateur doit aussi éviter les identités déjà en file d’attente.
        $identity = fn (string $column, array $base) => $this->wantsOrganizer()
            ? ['bail', ...$base, new AvailableOrganizerIdentity($column)]
            : [...$base, 'unique:utilisateur,'.$column];

        return [
            'username' => $identity('nom_utilisateur', ['required', 'string', 'max:50']),
            'last_name' => ['nullable', 'string', 'max:50'],
            'first_name' => ['nullable', 'string', 'max:50'],
            'email' => $identity('email', ['required', 'string', 'email', 'max:100']),
            'phone' => ['required', 'string', 'max:10'],
            'birth_date' => ['required', 'date', 'before:today'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            // Le client choisit un parcours, pas un privilège : ORGANISATEUR passe par une demande.
            // role_id et est_actif restent volontairement ignorés en silence, comme avant.
            'role' => ['nullable', 'string', Rule::in([Role::USER_CODE, Role::ORGANIZER_CODE])],
        ];
    }

    /** @return array<string, string> Un parcours inconnu est refusé explicitement. */
    public function messages(): array
    {
        return [...parent::messages(), 'role.in' => ErrorHandler::message('AUTH_INVALID_ROLE_CHOICE')];
    }

    /** @return array<string, string> Libellé lisible du choix de parcours. */
    public function attributes(): array
    {
        return [...parent::attributes(), 'role' => 'type de compte'];
    }

    /** @return list<string> Le choix de parcours est réaffiché, jamais le mot de passe. */
    protected function oldInputFields(): array
    {
        return [...parent::oldInputFields(), 'role'];
    }
}

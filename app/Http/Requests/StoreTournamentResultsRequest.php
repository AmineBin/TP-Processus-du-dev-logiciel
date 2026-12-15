<?php

namespace App\Http\Requests;

use App\Models\RegistrationStatus;
use App\Models\TournamentRegistration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Un rang unique, de 1 au nombre de participants, pour chaque inscrit confirmé et lui seul. */
class StoreTournamentResultsRequest extends FormRequest
{
    /** L’accès organisateur/admin est vérifié dans le contrôleur, comme pour la liste des inscrits. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $participants = count($this->participantIds());

        return [
            'ranks' => ['required', 'array'],
            'ranks.*' => ['required', 'integer', 'min:1', 'max:'.max(1, $participants), 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ranks.required' => 'Aucun participant confirmé à classer.',
            'ranks.*.required' => 'Donne un rang à chaque participant.',
            'ranks.*.integer' => 'Chaque rang doit être un nombre entier.',
            'ranks.*.min' => 'Les rangs commencent à 1.',
            'ranks.*.max' => 'Un rang ne peut pas dépasser le nombre de participants.',
            'ranks.*.distinct' => 'Deux participants ne peuvent pas avoir le même rang.',
        ];
    }

    /** Refuse un joueur absent du tournoi comme un participant oublié. */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $submitted = array_map('intval', array_keys((array) $this->input('ranks', [])));
                $expected = $this->participantIds();
                sort($submitted);
                sort($expected);

                if ($submitted !== $expected) {
                    $validator->errors()->add('ranks', 'Les rangs doivent concerner exactement les participants confirmés.');
                }
            },
        ];
    }

    /** @return array<int, int> Rangs validés, indexés par ID de joueur. */
    public function ranks(): array
    {
        return array_map('intval', $this->validated('ranks'));
    }

    /** @return list<int> */
    private function participantIds(): array
    {
        return TournamentRegistration::query()
            ->where('tournoi_id', (int) $this->route('id'))
            ->whereHas('status', fn ($status) => $status->where('code', RegistrationStatus::CONFIRMED))
            ->pluck('utilisateur_id')->map(fn ($id) => (int) $id)->all();
    }
}

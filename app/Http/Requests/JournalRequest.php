<?php

namespace App\Http\Requests;

use App\Models\Journal;
use App\Services\Comptabilite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // L'accès est limité par les middlewares "auth" et "company".
    }

    protected function prepareForValidation(): void
    {
        // Ignore les lignes laissées entièrement vides dans le formulaire.
        if (is_array($this->lignes)) {
            $this->merge(['lignes' => array_values(array_filter(
                $this->lignes,
                fn ($l) => is_array($l) && (filled($l['compte_id'] ?? null) || filled($l['debit'] ?? null) || filled($l['credit'] ?? null))
            ))]);
        }
    }

    public function rules(): array
    {
        $montant = ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999'];

        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'libelle' => ['required', 'string', 'max:255'],
            'code_journal' => ['required', Rule::in(array_keys(Journal::CODES))],
            'lignes' => ['required', 'array', 'min:2', 'max:200'],
            'lignes.*.compte_id' => ['required', 'integer',
                Rule::exists('comptes', 'id')->where('company_id', $this->attributes->get('company')->id)],
            'lignes.*.debit' => $montant,
            'lignes.*.credit' => $montant,
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $debit = $credit = 0;
            foreach ($this->lignes as $i => $ligne) {
                $d = Comptabilite::centimes($ligne['debit'] ?? 0);
                $c = Comptabilite::centimes($ligne['credit'] ?? 0);
                if (($d > 0) === ($c > 0)) {
                    $validator->errors()->add("lignes.$i", __('Ligne :n : saisissez un montant soit au débit, soit au crédit.', ['n' => $i + 1]));
                }
                $debit += $d;
                $credit += $c;
            }

            if ($debit !== $credit) {
                $validator->errors()->add('lignes', __("L'écriture n'est pas équilibrée : débit :debit, crédit :credit.", [
                    'debit' => number_format($debit / 100, 2, ',', ' '),
                    'credit' => number_format($credit / 100, 2, ',', ' '),
                ]));
            }
        });
    }

    public function messages(): array
    {
        return [
            'lignes.required' => __('Une écriture doit contenir au moins deux lignes.'),
            'lignes.min' => __('Une écriture doit contenir au moins deux lignes.'),
            'lignes.*.compte_id.required' => __('Choisissez un compte pour chaque ligne.'),
            'lignes.*.compte_id.exists' => __("Un des comptes choisis n'existe pas dans cette entreprise."),
            'lignes.*.*.decimal' => __('Les montants acceptent deux décimales au maximum.'),
            'lignes.*.*.numeric' => __('Les montants doivent être des nombres.'),
            'lignes.*.*.min' => __('Les montants ne peuvent pas être négatifs.'),
            'lignes.*.*.max' => __('Un des montants est trop grand.'),
        ];
    }

    public function entete(): array
    {
        return $this->safe()->only(['date', 'libelle', 'code_journal']);
    }

    public function lignesValidees(): array
    {
        return array_map(fn ($l) => [
            'compte_id' => $l['compte_id'],
            'debit' => $l['debit'] ?? 0,
            'credit' => $l['credit'] ?? 0,
        ], $this->validated('lignes'));
    }
}

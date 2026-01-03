<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request pour la validation des années académiques.
 *
 * Cette classe centralise toutes les règles de validation pour
 * la création et la modification des années académiques.
 *
 * @package App\Http\Requests
 */
class AcademicYearRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête.
     *
     * La vérification des droits admin est gérée par le middleware,
     * donc on autorise la requête si elle arrive jusqu'ici.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de validation pour les données de l'année académique.
     *
     * Règles appliquées :
     * - name : obligatoire, unique (sauf pour l'année en cours de modification)
     * - start_date : optionnelle, mais requise si end_date est fournie
     * - end_date : optionnelle, doit être postérieure ou égale à start_date
     * - is_open : optionnel, booléen
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // Récupère l'ID de l'année en cours de modification (null si création)
        $yearId = $this->route('academicYear')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                // Unicité du nom, sauf pour l'enregistrement en cours
                Rule::unique('academic_years', 'name')->ignore($yearId),
            ],
            'start_date' => [
                'nullable',
                'date',
                'required_with:end_date', // Requis si end_date est fourni
            ],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date', // Doit être >= start_date
            ],
            'is_open' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * Messages d'erreur personnalisés pour la validation.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de l\'année académique est obligatoire.',
            'name.unique' => 'Une année académique avec ce nom existe déjà.',
            'name.max' => 'Le nom ne peut pas dépasser 100 caractères.',
            'start_date.date' => 'La date de début doit être une date valide.',
            'start_date.required_with' => 'La date de début est requise si une date de fin est spécifiée.',
            'end_date.date' => 'La date de fin doit être une date valide.',
            'end_date.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'is_open.boolean' => 'Le champ "ouvert" doit être vrai ou faux.',
        ];
    }

    /**
     * Noms personnalisés des attributs pour les messages d'erreur.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'start_date' => 'date de début',
            'end_date' => 'date de fin',
            'is_open' => 'ouvert',
        ];
    }
}

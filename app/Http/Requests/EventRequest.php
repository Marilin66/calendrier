<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request pour la validation des événements.
 *
 * Cette classe centralise toutes les règles de validation pour
 * la création et la modification des événements du calendrier.
 *
 * @package App\Http\Requests
 */
class EventRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête.
     *
     * Vérifie que l'utilisateur est connecté et possède les droits admin.
     * Cette double vérification (avec le middleware) assure une sécurité renforcée.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        // Double vérification de sécurité
        return $this->user() && $this->user()->is_admin;
    }

    /**
     * Règles de validation pour les données de l'événement.
     *
     * Règles appliquées :
     * - academic_year_id : obligatoire, doit exister dans la table academic_years
     * - title : obligatoire, max 255 caractères
     * - type : obligatoire, max 100 caractères
     * - description : optionnelle
     * - start_at : obligatoire, doit être une date valide
     * - end_at : optionnelle, doit être >= start_at
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
            ],
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'type' => [
                'required',
                'string',
                'max:100',
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000', // Limite raisonnable pour éviter les abus
            ],
            'start_at' => [
                'required',
                'date',
            ],
            'end_at' => [
                'nullable',
                'date',
                'after_or_equal:start_at',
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
            'academic_year_id.required' => 'L\'année académique est obligatoire.',
            'academic_year_id.exists' => 'L\'année académique sélectionnée n\'existe pas.',
            'title.required' => 'Le titre de l\'événement est obligatoire.',
            'title.max' => 'Le titre ne peut pas dépasser 255 caractères.',
            'type.required' => 'Le type d\'événement est obligatoire.',
            'type.max' => 'Le type ne peut pas dépasser 100 caractères.',
            'description.max' => 'La description ne peut pas dépasser 5000 caractères.',
            'start_at.required' => 'La date de début est obligatoire.',
            'start_at.date' => 'La date de début doit être une date valide.',
            'end_at.date' => 'La date de fin doit être une date valide.',
            'end_at.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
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
            'academic_year_id' => 'année académique',
            'title' => 'titre',
            'type' => 'type',
            'description' => 'description',
            'start_at' => 'date de début',
            'end_at' => 'date de fin',
        ];
    }
}

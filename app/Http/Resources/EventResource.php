<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API pour les événements.
 *
 * Cette classe transforme un modèle Event en réponse JSON
 * formatée et standardisée. Elle inclut la relation avec
 * l'année académique si celle-ci a été chargée.
 *
 * @package App\Http\Resources
 *
 * @property int $id
 * @property int $academic_year_id
 * @property string $title
 * @property string $type
 * @property string|null $description
 * @property \Carbon\Carbon $start_at
 * @property \Carbon\Carbon|null $end_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \App\Models\AcademicYear|null $academicYear
 */
class EventResource extends JsonResource
{
    /**
     * Transforme la ressource en tableau pour la réponse JSON.
     *
     * @param  Request  $request  La requête HTTP en cours
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Identifiant unique
            'id' => $this->id,

            // Référence à l'année académique
            'academic_year_id' => $this->academic_year_id,

            // Informations de l'événement
            'title' => $this->title,
            'type' => $this->type,
            'description' => $this->description,

            // Dates de l'événement (format ISO 8601)
            'start_at' => $this->start_at?->toIso8601String(),
            'end_at' => $this->end_at?->toIso8601String(),

            // Relation avec l'année académique (si chargée)
            // Utilise whenLoaded pour éviter les requêtes N+1
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),

            // Timestamps
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

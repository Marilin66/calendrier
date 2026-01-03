<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API pour les années académiques.
 *
 * Cette classe transforme un modèle AcademicYear en réponse JSON
 * formatée et standardisée. Elle contrôle exactement quels champs
 * sont exposés à l'API et leur format.
 *
 * @package App\Http\Resources
 *
 * @property int $id
 * @property string $name
 * @property \Carbon\Carbon|null $start_date
 * @property \Carbon\Carbon|null $end_date
 * @property bool $is_current
 * @property bool $is_open
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property int|null $events_count
 */
class AcademicYearResource extends JsonResource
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

            // Nom de l'année (ex: "2024-2025")
            'name' => $this->name,

            // Dates de l'année académique (format ISO 8601)
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),

            // Indicateurs de statut
            'is_current' => $this->is_current,
            'is_open' => $this->is_open,

            // Nombre d'événements (si chargé via loadCount)
            'events_count' => $this->whenCounted('events'),

            // Timestamps
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

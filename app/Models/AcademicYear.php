<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modèle AcademicYear - Représente une année académique.
 *
 * Une année académique est une période définie (ex: 2024-2025) durant
 * laquelle des événements peuvent être planifiés. Elle peut être :
 * - "en cours" (is_current) : l'année académique active actuellement
 * - "ouverte" (is_open) : accessible pour la consultation publique
 *
 * @property int $id Identifiant unique
 * @property string $name Nom de l'année (ex: "2024-2025")
 * @property \Carbon\Carbon|null $start_date Date de début de l'année
 * @property \Carbon\Carbon|null $end_date Date de fin de l'année
 * @property bool $is_current Indique si c'est l'année en cours
 * @property bool $is_open Indique si l'année est ouverte au public
 * @property \Carbon\Carbon $created_at Date de création
 * @property \Carbon\Carbon $updated_at Date de dernière modification
 *
 * @property-read \Illuminate\Database\Eloquent\Collection|Event[] $events Les événements de cette année
 *
 * @package App\Models
 */
class AcademicYear extends Model
{
    use HasFactory;

    /**
     * Les attributs pouvant être assignés en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_current',
        'is_open',
    ];

    /**
     * Définit les conversions de types pour les attributs.
     *
     * Les dates sont converties en objets Carbon pour faciliter
     * les manipulations et comparaisons de dates.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_current' => 'boolean',
        'is_open' => 'boolean',
    ];

    /**
     * Relation : Une année académique possède plusieurs événements.
     *
     * Cette relation permet d'accéder à tous les événements
     * planifiés durant cette année académique.
     *
     * @return HasMany<Event>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Scope : Filtre les années académiques ouvertes au public.
     *
     * Utilisé principalement pour les routes publiques afin de
     * ne pas exposer les années fermées.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOpen($query)
    {
        return $query->where('is_open', true);
    }

    /**
     * Scope : Récupère l'année académique actuellement en cours.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }
}

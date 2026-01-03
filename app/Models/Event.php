<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle Event - Représente un événement du calendrier académique.
 *
 * Un événement est associé à une année académique et possède un type
 * (Examen, Vacances, Inscription, etc.). Il peut s'étendre sur une
 * période définie par start_at et end_at.
 *
 * Utilise SoftDeletes pour permettre la restauration des événements
 * supprimés accidentellement.
 *
 * @property int $id Identifiant unique
 * @property int $academic_year_id ID de l'année académique associée
 * @property string $title Titre de l'événement
 * @property string $type Type d'événement (Examen, Vacances, etc.)
 * @property string|null $description Description détaillée
 * @property \Carbon\Carbon $start_at Date et heure de début
 * @property \Carbon\Carbon|null $end_at Date et heure de fin
 * @property \Carbon\Carbon $created_at Date de création
 * @property \Carbon\Carbon $updated_at Date de dernière modification
 * @property \Carbon\Carbon|null $deleted_at Date de suppression (soft delete)
 *
 * @property-read AcademicYear $academicYear L'année académique associée
 *
 * @package App\Models
 */
class Event extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Les attributs pouvant être assignés en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'title',
        'type',
        'description',
        'start_at',
        'end_at',
    ];

    /**
     * Définit les conversions de types pour les attributs.
     *
     * Les dates sont converties en objets Carbon pour faciliter
     * les manipulations et le formatage.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    /**
     * Colonnes autorisées pour le tri dynamique.
     *
     * Liste blanche des colonnes pouvant être utilisées pour le tri
     * afin d'éviter les injections SQL via le paramètre sort_by.
     *
     * @var list<string>
     */
    public const SORTABLE_COLUMNS = [
        'id',
        'title',
        'type',
        'start_at',
        'end_at',
        'created_at',
    ];

    /**
     * Relation : Un événement appartient à une année académique.
     *
     * @return BelongsTo<AcademicYear, Event>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Scope : Applique tous les filtres de recherche d'événements.
     *
     * Ce scope centralise la logique de filtrage utilisée à la fois
     * par les routes admin et publiques, évitant la duplication de code.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  array  $filters  Tableau associatif des filtres :
     *                          - academic_year_id : ID de l'année académique
     *                          - type : Type d'événement
     *                          - date : Date unique (événements de ce jour)
     *                          - start_date : Début de la plage de dates
     *                          - end_date : Fin de la plage de dates
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFilter($query, array $filters)
    {
        // Filtre par année académique
        $query->forAcademicYear($filters['academic_year_id'] ?? null);

        // Filtre par type d'événement
        $query->ofType($filters['type'] ?? null);

        // Filtre par date unique OU plage de dates
        if (!empty($filters['date'])) {
            $query->onDate($filters['date']);
        } elseif (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $query->betweenDates($filters['start_date'], $filters['end_date']);
        }

        return $query;
    }

    /**
     * Scope : Filtre les événements par année académique.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int|null  $yearId  ID de l'année académique
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForAcademicYear($query, $yearId)
    {
        if ($yearId) {
            return $query->where('academic_year_id', $yearId);
        }

        return $query;
    }

    /**
     * Scope : Filtre les événements par type.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string|null  $type  Type d'événement (ex: "Examen", "Vacances")
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfType($query, $type)
    {
        if ($type) {
            return $query->where('type', $type);
        }

        return $query;
    }

    /**
     * Scope : Filtre les événements qui touchent une plage de dates.
     *
     * Retourne les événements qui :
     * - Commencent dans la plage OU
     * - Finissent dans la plage OU
     * - Englobent entièrement la plage
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string|null  $startDate  Date de début de la plage (format Y-m-d)
     * @param  string|null  $endDate    Date de fin de la plage (format Y-m-d)
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        if ($startDate && $endDate) {
            return $query->where(function ($q) use ($startDate, $endDate) {
                // L'événement commence dans la plage
                $q->whereBetween('start_at', [$startDate, $endDate])
                    // OU l'événement finit dans la plage
                    ->orWhereBetween('end_at', [$startDate, $endDate])
                    // OU l'événement englobe la plage
                    ->orWhere(function ($q2) use ($startDate, $endDate) {
                        $q2->where('start_at', '<=', $startDate)
                            ->where('end_at', '>=', $endDate);
                    });
            });
        }

        return $query;
    }

    /**
     * Scope : Filtre les événements actifs à une date précise.
     *
     * Retourne les événements qui sont en cours à la date spécifiée,
     * c'est-à-dire ceux dont start_at <= date ET (end_at >= date OU end_at est null).
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string|null  $date  Date à vérifier (format Y-m-d)
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOnDate($query, $date)
    {
        if ($date) {
            return $query->whereDate('start_at', '<=', $date)
                ->where(function ($q) use ($date) {
                    $q->whereDate('end_at', '>=', $date)
                        ->orWhereNull('end_at');
                });
        }

        return $query;
    }

    /**
     * Scope : Filtre les événements dont l'année académique est ouverte.
     *
     * Utilisé pour les routes publiques afin de ne pas exposer
     * les événements d'années fermées.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFromOpenYear($query)
    {
        return $query->whereHas('academicYear', function ($q) {
            $q->where('is_open', true);
        });
    }
}

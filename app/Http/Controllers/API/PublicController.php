<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\AcademicYearResource;
use App\Http\Resources\EventResource;
use App\Models\AcademicYear;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Contrôleur des endpoints publics.
 *
 * Ce contrôleur expose les données du calendrier académique au public
 * sans nécessiter d'authentification. Seules les années académiques
 * "ouvertes" (is_open = true) sont accessibles.
 *
 * Ces endpoints sont destinés à être consommés par le frontend public
 * (affichage du calendrier pour les étudiants, parents, etc.).
 *
 * @package App\Http\Controllers\API
 */
class PublicController extends Controller
{
    /**
     * Liste les années académiques ouvertes au public.
     *
     * Retourne uniquement les années marquées comme "ouvertes"
     * (is_open = true), triées par date de début décroissante.
     *
     * @return AnonymousResourceCollection
     *
     * @response 200 {"data": [...]}
     */
    public function years(): AnonymousResourceCollection
    {
        $years = AcademicYear::open()
            ->orderBy('start_date', 'desc')
            ->get();

        return AcademicYearResource::collection($years);
    }

    /**
     * Liste les événements publics avec filtrage et pagination.
     *
     * Retourne les événements des années académiques ouvertes uniquement.
     * Supporte les mêmes filtres que l'endpoint admin.
     *
     * @param  Request  $request  La requête HTTP avec les filtres
     * @return AnonymousResourceCollection
     *
     * @queryParam academic_year_id int Filtre par année académique
     * @queryParam type string Filtre par type d'événement
     * @queryParam date string Événements actifs à cette date (Y-m-d)
     * @queryParam start_date string Début de plage (Y-m-d)
     * @queryParam end_date string Fin de plage (Y-m-d)
     * @queryParam per_page int Nombre d'éléments par page (défaut: 50)
     *
     * @response 200 {"data": [...], "links": {...}, "meta": {...}}
     */
    public function events(Request $request): AnonymousResourceCollection
    {
        $perPage = $request->query('per_page', 50);

        $events = Event::with('academicYear')
            ->fromOpenYear() // Filtre les années ouvertes uniquement
            ->filter($request->only([
                'academic_year_id',
                'type',
                'date',
                'start_date',
                'end_date',
            ]))
            ->orderBy('start_at', 'asc')
            ->paginate($perPage);

        return EventResource::collection($events);
    }

    /**
     * Exporte les événements au format CSV.
     *
     * Génère un fichier CSV téléchargeable contenant tous les événements
     * correspondant aux filtres. Utilise le streaming pour optimiser
     * la mémoire avec de grands volumes de données.
     *
     * Le fichier inclut un BOM UTF-8 pour assurer la compatibilité
     * avec Microsoft Excel.
     *
     * @param  Request  $request  La requête HTTP avec les filtres
     * @return StreamedResponse
     *
     * @queryParam academic_year_id int Filtre par année académique
     * @queryParam type string Filtre par type d'événement
     * @queryParam date string Événements actifs à cette date (Y-m-d)
     * @queryParam start_date string Début de plage (Y-m-d)
     * @queryParam end_date string Fin de plage (Y-m-d)
     *
     * @response 200 Fichier CSV téléchargeable
     */
    public function eventsCsv(Request $request): StreamedResponse
    {
        // Construction de la requête avec les mêmes filtres
        $query = Event::with('academicYear')
            ->fromOpenYear()
            ->filter($request->only([
                'academic_year_id',
                'type',
                'date',
                'start_date',
                'end_date',
            ]))
            ->orderBy('start_at', 'asc');

        // Nom du fichier avec timestamp pour éviter le cache
        $filename = 'evenements-' . now()->format('Y-m-d_His') . '.csv';

        // En-têtes du CSV
        $columns = [
            'ID',
            'Titre',
            'Type',
            'Description',
            'Date de début',
            'Date de fin',
            'Année académique',
        ];

        // Fonction de callback pour le streaming
        $callback = function () use ($query, $columns) {
            $handle = fopen('php://output', 'w');

            // BOM UTF-8 pour compatibilité Excel
            fwrite($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Écriture des en-têtes
            fputcsv($handle, $columns, ';');

            // Écriture des données par chunks pour optimiser la mémoire
            $query->chunk(200, function ($events) use ($handle) {
                foreach ($events as $event) {
                    fputcsv($handle, [
                        $event->id,
                        $event->title,
                        $event->type,
                        strip_tags($event->description ?? ''),
                        $event->start_at?->format('d/m/Y H:i'),
                        $event->end_at?->format('d/m/Y H:i'),
                        $event->academicYear?->name ?? '',
                    ], ';');
                }
            });

            fclose($handle);
        };

        // Headers HTTP pour le téléchargement
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return new StreamedResponse($callback, 200, $headers);
    }
}

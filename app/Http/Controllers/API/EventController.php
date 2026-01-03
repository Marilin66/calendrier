<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Contrôleur de gestion des événements (admin).
 *
 * Ce contrôleur gère toutes les opérations CRUD sur les événements
 * du calendrier académique. Il est accessible uniquement aux
 * administrateurs authentifiés.
 *
 * @package App\Http\Controllers\API
 */
class EventController extends Controller
{
    /**
     * Liste les événements avec filtrage et pagination.
     *
     * Supporte plusieurs filtres combinables :
     * - academic_year_id : filtre par année académique
     * - type : filtre par type d'événement
     * - date : événements actifs à cette date
     * - start_date + end_date : événements dans cette plage
     *
     * Le tri est sécurisé via une liste blanche de colonnes.
     *
     * @param  Request  $request  La requête HTTP avec les filtres
     * @return AnonymousResourceCollection
     *
     * @queryParam academic_year_id int Filtre par année académique
     * @queryParam type string Filtre par type (ex: "Examen")
     * @queryParam date string Événements actifs à cette date (Y-m-d)
     * @queryParam start_date string Début de plage (Y-m-d)
     * @queryParam end_date string Fin de plage (Y-m-d)
     * @queryParam sort_by string Colonne de tri (start_at, title, type, etc.)
     * @queryParam sort_dir string Direction du tri (asc, desc)
     * @queryParam per_page int Nombre d'éléments par page (défaut: 15)
     *
     * @response 200 {"data": [...], "links": {...}, "meta": {...}}
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $request->query('per_page', 15);

        // Construction de la requête avec les filtres
        $query = Event::with('academicYear')
            ->filter($request->only([
                'academic_year_id',
                'type',
                'date',
                'start_date',
                'end_date',
            ]));

        // Application du tri sécurisé
        $query = $this->applySorting($query, $request);

        $events = $query->paginate($perPage);

        return EventResource::collection($events);
    }

    /**
     * Crée un nouvel événement.
     *
     * @param  EventRequest  $request  Requête validée
     * @return EventResource
     *
     * @response 201 {"data": {...}}
     */
    public function store(EventRequest $request): EventResource
    {
        $event = Event::create($request->validated());

        // Charge la relation pour la réponse
        $event->load('academicYear');

        return new EventResource($event);
    }

    /**
     * Affiche les détails d'un événement.
     *
     * @param  Event  $event  L'événement (injection automatique)
     * @return EventResource
     *
     * @response 200 {"data": {...}}
     * @response 404 {"message": "Not found"}
     */
    public function show(Event $event): EventResource
    {
        $event->load('academicYear');

        return new EventResource($event);
    }

    /**
     * Met à jour un événement existant.
     *
     * @param  EventRequest  $request  Requête validée
     * @param  Event         $event    L'événement à modifier
     * @return EventResource
     *
     * @response 200 {"data": {...}}
     */
    public function update(EventRequest $request, Event $event): EventResource
    {
        $event->update($request->validated());
        $event->load('academicYear');

        return new EventResource($event);
    }

    /**
     * Supprime un événement (soft delete).
     *
     * L'événement n'est pas réellement supprimé de la base de données,
     * il est marqué comme supprimé et peut être restauré si nécessaire.
     *
     * @param  Event  $event  L'événement à supprimer
     * @return JsonResponse
     *
     * @response 200 {"message": "Événement supprimé"}
     */
    public function destroy(Event $event): JsonResponse
    {
        $event->delete();

        return response()->json([
            'message' => 'Événement supprimé'
        ]);
    }

    /**
     * Applique le tri à la requête de manière sécurisée.
     *
     * Utilise une liste blanche de colonnes pour éviter les injections SQL
     * via le paramètre sort_by. Si la colonne demandée n'est pas autorisée,
     * le tri par défaut (start_at ASC) est appliqué.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query   La requête en cours
     * @param  Request                                $request La requête HTTP
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function applySorting($query, Request $request)
    {
        $sortBy = $request->query('sort_by');
        $sortDir = $request->query('sort_dir', 'asc');

        // Validation de la direction du tri
        $sortDir = strtolower($sortDir) === 'desc' ? 'desc' : 'asc';

        // Vérification que la colonne est dans la liste blanche
        if ($sortBy && in_array($sortBy, Event::SORTABLE_COLUMNS, true)) {
            return $query->orderBy($sortBy, $sortDir);
        }

        // Tri par défaut : date de début croissante
        return $query->orderBy('start_at', 'asc');
    }
}

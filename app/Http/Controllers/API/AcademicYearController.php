<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicYearRequest;
use App\Http\Resources\AcademicYearResource;
use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Contrôleur de gestion des années académiques.
 *
 * Ce contrôleur gère toutes les opérations CRUD sur les années
 * académiques ainsi que les actions spéciales comme la définition
 * de l'année en cours et l'ouverture/fermeture au public.
 *
 * Toutes les routes de ce contrôleur sont protégées par le middleware
 * d'authentification Sanctum et le middleware admin.
 *
 * @package App\Http\Controllers\API
 */
class AcademicYearController extends Controller
{
    /**
     * Liste toutes les années académiques avec pagination.
     *
     * Les années sont triées par date de début décroissante
     * (les plus récentes en premier).
     *
     * @param  Request  $request  La requête HTTP
     * @return AnonymousResourceCollection
     *
     * @queryParam per_page int Nombre d'éléments par page (défaut: 15)
     *
     * @response 200 {
     *   "data": [...],
     *   "links": {...},
     *   "meta": {...}
     * }
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $request->query('per_page', 15);

        $years = AcademicYear::orderBy('start_date', 'desc')
            ->paginate($perPage);

        return AcademicYearResource::collection($years);
    }

    /**
     * Crée une nouvelle année académique.
     *
     * @param  AcademicYearRequest  $request  Requête validée
     * @return AcademicYearResource
     *
     * @response 201 {"data": {...}}
     */
    public function store(AcademicYearRequest $request): AcademicYearResource
    {
        $year = AcademicYear::create($request->validated());

        return new AcademicYearResource($year);
    }

    /**
     * Affiche les détails d'une année académique.
     *
     * Inclut le nombre d'événements associés pour information.
     *
     * @param  AcademicYear  $academicYear  L'année académique (injection automatique)
     * @return AcademicYearResource
     *
     * @response 200 {"data": {...}}
     * @response 404 {"message": "Not found"}
     */
    public function show(AcademicYear $academicYear): AcademicYearResource
    {
        // Charge le compte des événements pour enrichir la réponse
        $academicYear->loadCount('events');

        return new AcademicYearResource($academicYear);
    }

    /**
     * Met à jour une année académique existante.
     *
     * @param  AcademicYearRequest  $request      Requête validée
     * @param  AcademicYear         $academicYear L'année à modifier
     * @return AcademicYearResource
     *
     * @response 200 {"data": {...}}
     */
    public function update(AcademicYearRequest $request, AcademicYear $academicYear): AcademicYearResource
    {
        $academicYear->update($request->validated());

        return new AcademicYearResource($academicYear);
    }

    /**
     * Supprime une année académique.
     *
     * ATTENTION : Cette action supprimera également tous les événements
     * associés à cette année (cascade delete défini en base).
     *
     * @param  AcademicYear  $academicYear  L'année à supprimer
     * @return JsonResponse
     *
     * @response 200 {"message": "Année académique supprimée"}
     */
    public function destroy(AcademicYear $academicYear): JsonResponse
    {
        $academicYear->delete();

        return response()->json([
            'message' => 'Année académique supprimée'
        ]);
    }

    /**
     * Définit une année académique comme année en cours.
     *
     * Cette action retire automatiquement le statut "en cours"
     * de toute autre année académique (une seule peut être en cours).
     *
     * Utilise une transaction pour garantir la cohérence des données.
     *
     * @param  AcademicYear  $academicYear  L'année à définir comme courante
     * @return JsonResponse
     *
     * @response 200 {
     *   "message": "Année définie comme année en cours",
     *   "data": {...}
     * }
     */
    public function setCurrent(AcademicYear $academicYear): JsonResponse
    {
        // Transaction pour éviter les états incohérents
        DB::transaction(function () use ($academicYear) {
            // Retire le flag des autres années
            AcademicYear::where('is_current', true)
                ->where('id', '!=', $academicYear->id)
                ->update(['is_current' => false]);

            // Définit cette année comme courante
            $academicYear->update(['is_current' => true]);
        });

        return response()->json([
            'message' => 'Année définie comme année en cours',
            'data' => new AcademicYearResource($academicYear->fresh()),
        ]);
    }

    /**
     * Bascule l'état d'ouverture d'une année académique.
     *
     * Une année ouverte (is_open = true) est visible publiquement.
     * Une année fermée n'est accessible qu'aux administrateurs.
     *
     * @param  AcademicYear  $academicYear  L'année à basculer
     * @return JsonResponse
     *
     * @response 200 {
     *   "message": "Année ouverte" | "Année fermée",
     *   "data": {...}
     * }
     */
    public function toggleOpen(AcademicYear $academicYear): JsonResponse
    {
        $academicYear->update([
            'is_open' => !$academicYear->is_open
        ]);

        $status = $academicYear->is_open ? 'ouverte' : 'fermée';

        return response()->json([
            'message' => "Année {$status}",
            'data' => new AcademicYearResource($academicYear),
        ]);
    }
}

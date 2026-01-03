<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Contrôleur d'authentification API.
 *
 * Gère la connexion et la déconnexion des administrateurs
 * via l'API REST. Utilise Laravel Sanctum pour la gestion
 * des tokens d'authentification.
 *
 * @package App\Http\Controllers\API
 */
class AuthController extends Controller
{
    /**
     * Authentifie un administrateur et génère un token d'accès.
     *
     * Cette méthode vérifie les identifiants fournis, s'assure que
     * l'utilisateur possède les droits d'administration, puis génère
     * un token Sanctum pour les requêtes API ultérieures.
     *
     * @param  Request  $request  La requête contenant email et password
     * @return JsonResponse
     *
     * @response 200 {
     *   "user": {"id": 1, "name": "Admin", "email": "admin@example.com"},
     *   "token": "1|abc123..."
     * }
     * @response 401 {"message": "Identifiants incorrects"}
     * @response 403 {"message": "Accès non autorisé"}
     */
    public function login(Request $request): JsonResponse
    {
        // Validation des champs requis
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Recherche de l'utilisateur par email
        $user = User::where('email', $request->email)->first();

        // Vérification des identifiants
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Identifiants incorrects'
            ], 401);
        }

        // Vérification des droits administrateur
        if (!$user->is_admin) {
            return response()->json([
                'message' => 'Accès non autorisé. Droits administrateur requis.'
            ], 403);
        }

        // Génération du token d'accès
        // Le nom 'admin-token' permet d'identifier la source du token
        $token = $user->createToken('admin-token')->plainTextToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'token' => $token,
        ]);
    }

    /**
     * Déconnecte l'administrateur en révoquant son token actuel.
     *
     * Cette méthode supprime uniquement le token utilisé pour la
     * requête en cours, permettant à l'utilisateur de conserver
     * d'autres sessions actives sur d'autres appareils.
     *
     * @param  Request  $request  La requête authentifiée
     * @return JsonResponse
     *
     * @response 200 {"message": "Déconnexion réussie"}
     */
    public function logout(Request $request): JsonResponse
    {
        // Récupère et supprime le token actuel
        $token = $request->user()->currentAccessToken();

        if ($token) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Déconnexion réussie'
        ]);
    }

    /**
     * Retourne les informations de l'utilisateur authentifié.
     *
     * Permet au frontend de vérifier l'état de connexion
     * et de récupérer les données de l'utilisateur actuel.
     *
     * @param  Request  $request  La requête authentifiée
     * @return JsonResponse
     *
     * @response 200 {
     *   "id": 1,
     *   "name": "Admin",
     *   "email": "admin@example.com",
     *   "is_admin": true
     * }
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => $user->is_admin,
        ]);
    }
}

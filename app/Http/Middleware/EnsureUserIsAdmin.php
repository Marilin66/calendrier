<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de vérification des droits administrateur.
 *
 * Ce middleware s'assure que l'utilisateur authentifié possède
 * les droits d'administration (is_admin = true) avant d'accéder
 * aux routes protégées de l'espace admin.
 *
 * @package App\Http\Middleware
 */
class EnsureUserIsAdmin
{
    /**
     * Traite la requête entrante.
     *
     * Vérifie que l'utilisateur est authentifié ET qu'il possède
     * le flag is_admin. Retourne une erreur 403 si ce n'est pas le cas.
     *
     * @param  Request  $request  La requête HTTP entrante
     * @param  Closure  $next     Le prochain middleware dans la chaîne
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Vérifie si l'utilisateur est connecté et est administrateur
        if (!$request->user() || !$request->user()->is_admin) {
            return response()->json([
                'message' => 'Accès non autorisé. Droits administrateur requis.'
            ], 403);
        }

        return $next($request);
    }
}

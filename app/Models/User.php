<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Modèle User - Représente un utilisateur du système.
 *
 * Ce modèle gère les utilisateurs pouvant accéder à l'administration
 * du calendrier académique. Utilise Laravel Sanctum pour l'authentification
 * API via tokens.
 *
 * @property int $id Identifiant unique de l'utilisateur
 * @property string $name Nom complet de l'utilisateur
 * @property string $email Adresse email (unique, utilisée pour la connexion)
 * @property string $password Mot de passe hashé
 * @property bool $is_admin Indique si l'utilisateur a les droits admin
 * @property \Carbon\Carbon|null $email_verified_at Date de vérification de l'email
 * @property \Carbon\Carbon $created_at Date de création
 * @property \Carbon\Carbon $updated_at Date de dernière modification
 *
 * @package App\Models
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Les attributs pouvant être assignés en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
    ];

    /**
     * Les attributs masqués lors de la sérialisation JSON.
     *
     * Ces champs ne seront jamais exposés dans les réponses API
     * pour des raisons de sécurité.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Définit les conversions de types pour les attributs.
     *
     * - email_verified_at : Converti en objet Carbon pour manipulation des dates
     * - password : Hashé automatiquement lors de l'assignation
     * - is_admin : Converti en booléen pour éviter les comparaisons ambiguës
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }
}

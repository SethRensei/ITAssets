<?php

namespace App\Security;

use App\Entity\Asset;
use App\Entity\SimCard;
use App\Entity\User;
use App\Enum\UserRole;

/**
 * Centralise les droits d'accès par service pour les ressources métiers.
 *
 * Dans un contrôleur, utiliser canAccess() pour protéger une ressource précise
 * et hasGlobalAccess() pour déterminer si une liste ou une synchronisation
 * doit inclure tous les services.
 *
 * Pour ajouter une entité, l'ajouter au type accepté par canAccess() et
 * s'assurer qu'elle expose getCreatedBy()->getService()->getId(). Ajouter
 * également le filtre du service du créateur aux requêtes de liste et de
 * synchronisation de son dépôt.
 */
final class ServiceScopeAccess
{
    private const GLOBAL_ROLES = [
        UserRole::IT_ADMIN->value,
        UserRole::ASSET_MANAGER->value,
    ];

    /** Indique si l'un des rôles configurés autorise l'accès à tous les services. */
    public function hasGlobalAccess(User $user): bool
    {
        return array_intersect(self::GLOBAL_ROLES, $user->getRoles()) !== [];
    }

    /** Vérifie l'accès global ou l'appartenance de l'utilisateur au service du créateur. */
    public function canAccess(User $user, Asset|SimCard $resource): bool
    {
        if ($this->hasGlobalAccess($user)) {
            return true;
        }

        $userServiceId = $user->getService()?->getId();
        $creatorServiceId = $resource->getCreatedBy()?->getService()?->getId();

        return $userServiceId !== null && $creatorServiceId !== null && $userServiceId === $creatorServiceId;
    }
}
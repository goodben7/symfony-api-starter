<?php

declare(strict_types=1);

use App\Activity\Entity\Activity;
use App\Profile\Entity\Profile;
use App\User\Entity\User;
use App\Model\Permission;
use App\Model\Ressource;

return [
    'resources' => static function (): iterable {
        yield Ressource::new('user', User::class, 'US', true);
        yield Ressource::new('profile', Profile::class, 'PR', true);
        yield Ressource::new('activity', Activity::class, 'AC', true);
    },
    'permissions' => static function (): iterable {
        yield Permission::new('ROLE_USER_CREATE', 'Créer un utilisateur');
        yield Permission::new('ROLE_USER_LOCK', 'Verrouiller / déverrouiller un utilisateur');
        yield Permission::new('ROLE_USER_CHANGE_PWD', "Changer le mot de passe d'un utilisateur");
        yield Permission::new('ROLE_USER_DETAILS', 'Voir un utilisateur');
        yield Permission::new('ROLE_USER_LIST', 'Lister les utilisateurs');
        yield Permission::new('ROLE_USER_EDIT', 'Modifier un utilisateur');
        yield Permission::new('ROLE_USER_DELETE', 'Supprimer un utilisateur');
        yield Permission::new('ROLE_USER_SET_PROFILE', 'Définir le profil utilisateur');

        yield Permission::new('ROLE_PROFILE_CREATE', 'Créer un profil');
        yield Permission::new('ROLE_PROFILE_LIST', 'Lister les profils');
        yield Permission::new('ROLE_PROFILE_UPDATE', 'Modifier un profil');
        yield Permission::new('ROLE_PROFILE_DETAILS', 'Voir un profil');

        yield Permission::new('ROLE_ACTIVITY_LIST', 'Lister les activités');
        yield Permission::new('ROLE_ACTIVITY_VIEW', 'Voir une activité');
    },
];

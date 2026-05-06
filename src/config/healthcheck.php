<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Route path
    |--------------------------------------------------------------------------
    | URI de l'endpoint healthcheck. Peut être surchargé via la variable
    | d'environnement HEALTHCHECK_PATH.
    */
    'path' => env('HEALTHCHECK_PATH', '/health'),

    /*
    |--------------------------------------------------------------------------
    | Connexions DB à tester
    |--------------------------------------------------------------------------
    | Liste des noms de connexions Eloquent à sonder. Séparer par une virgule
    | dans .env : HEALTHCHECK_DB_CONNECTIONS=extranetbase,mysql_nga_1001base
    |
    | Mettre à [] pour désactiver le check base de données.
    */
    'db_connections' => array_filter(
        explode(',', env('HEALTHCHECK_DB_CONNECTIONS', ''))
    ),

    /*
    |--------------------------------------------------------------------------
    | Checks activés
    |--------------------------------------------------------------------------
    | Permet de désactiver individuellement un check si le service n'est pas
    | disponible dans l'environnement cible.
    */
    'checks' => [
        'app'     => true,
        'db'      => true,
        'cache'   => true,
        'storage' => true,
    ],

];


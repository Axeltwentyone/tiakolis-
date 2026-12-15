<?php

// Vitrine statique : plus de Laravel en ligne (ni base de données, ni back office).
// Le serveur affiche simplement la page générée par « php artisan vitrine:generer ».
readfile(__DIR__.'/index.html');

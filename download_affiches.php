<?php

$apiKey = 'ffa48d07590e62b242735981baec4d7d';
$dossierDestination = __DIR__ . '/public/IMG/affiche film'; // Adapte le chemin si besoin

if (!is_dir($dossierDestination)) {
    mkdir($dossierDestination, 0777, true);
}

$films = [
    ['inception.jpg', 'Inception', 2010],
    ['interstellar.jpg', 'Interstellar', 2014],
    ['oppenheimer.jpg', 'Oppenheimer', 2023],
    ['the_dark_knight.jpg', 'The Dark Knight', 2008],
    ['jurassic_park.jpg', 'Jurassic Park', 1993],
    ['arche_perdue.jpg', 'Raiders of the Lost Ark', 1981],
    ['liste_schindler.jpg', "Schindler's List", 1993],
    ['pulp_fiction.jpg', 'Pulp Fiction', 1994],
    ['django_unchained.jpg', 'Django Unchained', 2012],
    ['inglourious_basterds.jpg', 'Inglourious Basterds', 2009],
    ['loup_wall_street.jpg', 'The Wolf of Wall Street', 2013],
    ['shutter_island.jpg', 'Shutter Island', 2010],
    ['les_affranchis.jpg', 'Goodfellas', 1990],
    ['gladiator.jpg', 'Gladiator', 2000],
    ['seul_sur_mars.jpg', 'The Martian', 2015],
    ['alien.jpg', 'Alien', 1979],
    ['se7en.jpg', 'Se7en', 1995],
    ['fight_club.jpg', 'Fight Club', 1999],
    ['gone_girl.jpg', 'Gone Girl', 2014],
    ['voyage_chihiro.jpg', 'Spirited Away', 2001],
    ['princesse_mononoke.jpg', 'Princess Mononoke', 1997],
    ['chateau_ambulant.jpg', "Howl's Moving Castle", 2004],
    ['your_name.jpg', 'Your Name.', 2016],
    ['suzume.jpg', 'Suzume', 2022],
    ['parasite.jpg', 'Parasite', 2019],
    ['snowpiercer.jpg', 'Snowpiercer', 2013],
    ['get_out.jpg', 'Get Out', 2017],
    ['nope.jpg', 'Nope', 2022],
    ['sda_communaute.jpg', 'The Lord of the Rings: The Fellowship of the Ring', 2001],
    ['sda_retour_roi.jpg', 'The Lord of the Rings: The Return of the King', 2003],
    ['forrest_gump.jpg', 'Forrest Gump', 1994],
    ['retour_vers_le_futur.jpg', 'Back to the Future', 1985],
    ['matrix.jpg', 'The Matrix', 1999],
    ['mad_max_fury_road.jpg', 'Mad Max: Fury Road', 2015],
    ['whiplash.jpg', 'Whiplash', 2014],
    ['la_la_land.jpg', 'La La Land', 2016],
    ['barbie.jpg', 'Barbie', 2023],
    ['filles_docteur_march.jpg', 'Little Women', 2019],
    ['grand_budapest_hotel.jpg', 'The Grand Budapest Hotel', 2014],
    ['fantastic_mr_fox.jpg', 'Fantastic Mr. Fox', 2009],
    ['labyrinthe_de_pan.jpg', "Pan's Labyrinth", 2006],
    ['forme_de_leau.jpg', 'The Shape of Water', 2017],
    ['conjuring.jpg', 'The Conjuring', 2013],
    ['saw.jpg', 'Saw', 2004],
    ['heredite.jpg', 'Hereditary', 2018],
    ['midsommar.jpg', 'Midsommar', 2019],
    ['intouchables.jpg', 'Intouchables', 2011],
    ['sens_de_la_fete.jpg', 'Le Sens de la fête', 2017],
    ['auberge_espagnole.jpg', "L'Auberge espagnole", 2002],
    ['en_corps.jpg', 'En corps', 2022],
    ['amelie_poulain.jpg', "Le Fabuleux Destin d'Amélie Poulain", 2001],
    ['la_haine.jpg', 'La Haine', 1995],
    ['anatomie_chute.jpg', "Anatomie d'une chute", 2023],
    ['portrait_jeune_fille.jpg', 'Portrait de la jeune fille en feu', 2019],
    ['regne_animal.jpg', 'Le Règne animal', 2023],
    ['monte_cristo.jpg', 'Le Comte de Monte-Cristo', 2024],
    ['top_gun_maverick.jpg', 'Top Gun: Maverick', 2022],
    ['f1.jpg', 'F1', 2025],
    ['le_mans_66.jpg', 'Ford v Ferrari', 2019],
    ['logan.jpg', 'Logan', 2017],
    ['vice_versa.jpg', 'Inside Out', 2015],
    ['la_haut.jpg', 'Up', 2009],
    ['soul.jpg', 'Soul', 2020],
    ['ratatouille.jpg', 'Ratatouille', 2007],
    ['indestructibles.jpg', 'The Incredibles', 2004],
    ['wall_e.jpg', 'WALL-E', 2008],
    ['monde_de_nemo.jpg', 'Finding Nemo', 2003],
    ['spiderman_new_gen.jpg', 'Spider-Man: Into the Spider-Verse', 2018],
    ['snatch.jpg', 'Snatch', 2000],
    ['the_gentlemen.jpg', 'The Gentlemen', 2019],
    ['baby_driver.jpg', 'Baby Driver', 2017],
    ['shaun_of_the_dead.jpg', 'Shaun of the Dead', 2004],
    ['1917.jpg', '1917', 2019],
    ['skyfall.jpg', 'Skyfall', 2012],
    ['slumdog_millionaire.jpg', 'Slumdog Millionaire', 2008],
    ['28_jours_plus_tard.jpg', '28 Days Later', 2002],
    ['harry_potter_1.jpg', "Harry Potter and the Philosopher's Stone", 2001],
    ['gravity.jpg', 'Gravity', 2013],
    ['fils_de_lhomme.jpg', 'Children of Men', 2006],
    ['ca.jpg', 'It', 2017],
];

function httpGet(string $url): string|false {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 15,
    ]);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

$ok = 0;
$erreurs = [];

foreach ($films as [$fichier, $titre, $annee]) {
    $chemin = $dossierDestination . '/' . $fichier;
    if (file_exists($chemin)) {
        echo "[SKIP] $fichier\n";
        $ok++;
        continue;
    }

    $url = 'https://api.themoviedb.org/3/search/movie?api_key=' . urlencode($apiKey)
         . '&language=fr-FR&query=' . urlencode($titre)
         . '&year=' . $annee;

    $data = json_decode(httpGet($url), true);

    if (empty($data['results'][0]['poster_path'])) {
        $urlFallback = 'https://api.themoviedb.org/3/search/movie?api_key=' . urlencode($apiKey)
                     . '&language=fr-FR&query=' . urlencode($titre);
        $data = json_decode(httpGet($urlFallback), true);
    }

    $posterPath = $data['results'][0]['poster_path'] ?? null;

    if ($posterPath) {
        $imgUrl = 'https://image.tmdb.org/t/p/w500' . $posterPath;
        $imgData = httpGet($imgUrl);
        if ($imgData !== false) {
            file_put_contents($chemin, $imgData);
            echo "[OK] $fichier\n";
            $ok++;
            continue;
        }
    }

    echo "[ERREUR] $fichier ($titre)\n";
    $erreurs[] = $fichier;
}

echo "\nTermine : $ok / " . count($films) . " affiches telechargees.\n";
if (!empty($erreurs)) {
    echo "Echecs : " . implode(', ', $erreurs) . "\n";
}
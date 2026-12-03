<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CinemaCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $directors = [
            [1, 'Lawrence', 'Francis', '1971-03-26', 'Réalisateur américain célèbre pour la saga Hunger Games et Je suis une légende.', 'Constantine 2'],
            [2, 'Veerasunthorn', 'Fawn', '1980-04-12', 'Réalisatrice et scénariste d’animation reconnue pour Wish.', 'Projet original Disney'],
            [3, 'Saldanha', 'Carlos', '1965-01-24', 'Cinéaste brésilien créateur des sagas L’Âge de glace et Rio.', 'Film d’animation en préparation'],
            [4, 'Vanderbilt', 'James', '1975-11-17', 'Scénariste de Zodiac et réalisateur spécialisé dans les drames historiques.', 'Thriller politique'],
            [5, 'Gozlan', 'Yann', '1977-03-28', 'Réalisateur français maître du thriller contemporain (Boîte noire, Visions).', 'Polar parisien'],
            [6, 'Gerwig', 'Greta', '1983-08-04', 'Réalisatrice et actrice américaine oscarisée (Barbie, Les Filles du docteur March).', 'Narnia : Le Lion, la Sorcière blanche'],
            [7, 'Nakache', 'Olivier', '1973-04-15', 'Co-réalisateur français de comédies humaines à succès (Intouchables, Hors normes).', 'Nouvelle comédie sociale'],
            [8, 'Villeneuve', 'Denis', '1967-10-03', 'Cinéaste québécois acclamé pour Dune, Blade Runner 2049 et Premier Contact.', 'Rendez-vous avec Rama'],
            [9, 'Øvredal', 'André', '1973-05-06', 'Réalisateur norvégien spécialisé dans le cinéma fantastique et d’horreur.', 'Projet SF nordique'],
            [10, 'Sciamma', 'Céline', '1978-11-12', 'Scénariste et réalisatrice française primée à Cannes (Portrait de la jeune fille en feu).', 'Drame historique'],
        ];

        foreach ($directors as [$id, $lastName, $firstName, $dateOfBirth, $presentation, $nextRelease]) {
            DB::table('realisateur')->updateOrInsert(
                ['id_real' => $id],
                [
                    'nom_real' => $lastName,
                    'pre_real' => $firstName,
                    'date_naissance_real' => $dateOfBirth,
                    'presentation_real' => $presentation,
                    'prochaine_sortie_real' => $nextRelease,
                ],
            );
        }

        $films = [
            [1, 'Hunger Games : Lever de soleil sur la moisson', 'hg_lever_soleil.jpg', '2026-11-18', 'Vingt-quatre ans avant Katniss Everdeen, le jeune Haymitch Abernathy est tiré au sort pour les 50e Hunger Games.', 'Action / Science-Fiction', 158, 'Américaine', 'Avertissement', 'Français (VF) / VOSTFR', 1],
            [2, 'Billie à la croisée des mondes', 'billie_mondes.jpg', '2026-11-25', 'Une adolescente rebelle découvre un portail vers Hexe, un monde où la magie menace de s’effondrer.', 'Animation / Fantastique', 109, 'Américaine', 'Tous publics', 'Français (VF)', 2],
            [3, 'L’Âge de glace : Le Réveil du volcan', 'age_glace_6.jpg', '2027-02-03', 'Manny, Sid et Diego doivent empêcher une éruption cataclysmique dans le monde souterrain des dinosaures.', 'Animation / Comédie', 103, 'Américaine', 'Tous publics', 'Français (VF)', 3],
            [4, 'Nuremberg : Le Procès du siècle', 'nuremberg_2026.jpg', '2026-12-09', 'Un psychiatre américain évalue la santé mentale des dignitaires nazis avant l’ouverture du procès historique.', 'Drame / Historique', 132, 'Américaine', 'Tous publics', 'VOSTFR', 4],
            [5, 'L’Ombre du verre', 'ombre_verre.jpg', '2026-12-16', 'À Paris, une restauratrice d’art découvre un message codé dissimulé derrière un vitrail du XIXe siècle.', 'Thriller / Mystère', 118, 'Française', 'Interdit -12 ans', 'Français', 5],
            [6, 'Les Chroniques de Narnia : Le Neveu du magicien', 'narnia_neveu.jpg', '2026-12-23', 'Digory et Polly voyagent entre les mondes grâce à des anneaux magiques et assistent à la création de Narnia.', 'Aventure / Fantastique', 125, 'Américaine / Britannique', 'Tous publics', 'Français (VF) / VOSTFR', 6],
            [7, 'Un hiver à Chamonix', 'hiver_chamonix.jpg', '2027-01-06', 'Trois générations d’une même famille se retrouvent bloquées dans un chalet après une avalanche.', 'Comédie dramatique', 96, 'Française', 'Tous publics', 'Français', 7],
            [8, 'Dune : Le Messie', 'dune_messie.jpg', '2027-01-13', 'Douze ans après son accession au trône impérial, Paul Atréides fait face aux complots qui menacent Arrakis.', 'Science-Fiction / Drame', 165, 'Américaine / Canadienne', 'Tous publics', 'Français (VF) / VOSTFR', 8],
            [9, 'Le Dernier Signal', 'dernier_signal.jpg', '2027-01-27', 'L’équipage d’une station polaire isolée capte une fréquence radio provenant de sous la calotte glaciaire.', 'Épouvante-horreur', 112, 'Norvégienne / Américaine', 'Interdit -16 ans', 'VOSTFR', 9],
            [10, 'Camille Claudel, la flamme et le marbre', 'camille_claudel_2027.jpg', '2027-02-10', 'Le parcours passionné et tourmenté de la célèbre sculptrice française au tournant du XXe siècle.', 'Biopic / Drame', 138, 'Française', 'Tous publics', 'Français', 10],
        ];

        foreach ($films as [$id, $title, $poster, $releaseDate, $synopsis, $genre, $duration, $country, $restriction, $language, $directorId]) {
            DB::table('film')->updateOrInsert(
                ['id_film' => $id],
                [
                    'titre_film' => $title,
                    'affiche_film' => $poster,
                    'date_sortie' => $releaseDate,
                    'synopsis' => $synopsis,
                    'genre' => $genre,
                    'duree' => $duration,
                    'nationalite' => $country,
                    'restriction' => $restriction,
                    'langue_film' => $language,
                    'id_real' => $directorId,
                ],
            );
        }

        $actors = [
            [1, 'Zegler', 'Rachel', 'Américaine', 'Actrice et chanteuse révélée dans West Side Story et Hunger Games.'],
            [2, 'DeBose', 'Ariana', 'Américaine', 'Actrice oscarisée prêtant sa voix aux plus grandes productions animées.'],
            [3, 'Romano', 'Ray', 'Américain', 'Comédien emblématique prêtant sa voix à Manny le mammouth.'],
            [4, 'Crowe', 'Russell', 'Néo-Zélandais', 'Acteur oscarisé pour Gladiator, habitué des grands rôles historiques.'],
            [5, 'Niney', 'Pierre', 'Français', 'Acteur césarisé reconnu pour ses rôles intenses dans le cinéma français.'],
            [6, 'Ronan', 'Saoirse', 'Irlandaise', 'Actrice nommée quatre fois aux Oscars, collaboratrice fidèle de Greta Gerwig.'],
            [7, 'Sy', 'Omar', 'Français', 'Acteur français de renommée internationale, César du meilleur acteur.'],
            [8, 'Chalamet', 'Timothée', 'Franco-Américain', 'Tête d’affiche mondiale incarnant Paul Atréides dans la saga Dune.'],
            [9, 'Hivju', 'Kristofer', 'Norvégien', 'Acteur scandinave connu pour Game of Thrones et Force Majeure.'],
            [10, 'Exarchopoulos', 'Adèle', 'Française', 'Actrice césarisée et Palme d’or à Cannes.'],
        ];

        foreach ($actors as [$id, $lastName, $firstName, $country, $presentation]) {
            DB::table('acteur')->updateOrInsert(
                ['id_acteur' => $id],
                [
                    'nom_acteur' => $lastName,
                    'pre_acteur' => $firstName,
                    'pays_acteur' => $country,
                    'presentation_acteur' => $presentation,
                ],
            );

            DB::table('film_acteur')->insertOrIgnore([
                'id_film' => $id,
                'id_acteur' => $id,
            ]);
        }

        $cinemas = [
            [1, 'Ciné Lumière Bellecour', 'Lyon', '12 Rue de la République', 5, '10:00:00', '00:30:00', 1, '69002', 'Complexe moderne au cœur de la presqu’île avec technologie IMAX.', '0478123456', 1, 'Accès PMR complet, boucles magnétiques'],
            [2, 'Pathé Vaise', 'Lyon', '43 Rue des Docks', 3, '11:00:00', '23:45:00', 1, '69009', 'Cinéma familial en bord de Saône avec parking gratuit.', '0478654321', 1, 'Accès PMR, audiodescription'],
            [3, 'UGC Ciné Cité Part-Dieu', 'Lyon', '17 Rue du Docteur Bouchut', 2, '09:30:00', '01:00:00', 1, '69003', 'Multiplexe grand public proposant une programmation variée en VO et VF.', '0472112233', 1, 'Accès PMR toutes salles'],
        ];

        foreach ($cinemas as [$id, $name, $city, $street, $roomCount, $open, $close, $isOpen, $postalCode, $description, $phone, $accessible, $accessibilityDescription]) {
            DB::table('cinema')->updateOrInsert(
                ['id_cinema' => $id],
                [
                    'nom_cinema' => $name,
                    'ville_cinema' => $city,
                    'rue_cinema' => $street,
                    'nombre_salles' => $roomCount,
                    'heure_ouverture' => $open,
                    'heure_fermeture' => $close,
                    'ouvert_ferme' => $isOpen,
                    'code_postal' => $postalCode,
                    'presentation_cinema' => $description,
                    'tel_cinema' => $phone,
                    'accessibilite' => $accessible,
                    'description_accessibilite' => $accessibilityDescription,
                ],
            );
        }

        $rooms = [
            [1, 'Salle 1 - IMAX Laser', 420, 1],
            [2, 'Salle 2 - Dolby Atmos', 280, 1],
            [3, 'Salle 3 - Horizon', 190, 1],
            [4, 'Salle 4 - Lumière', 150, 1],
            [5, 'Salle 5 - Studio', 95, 1],
            [6, 'Salle 6 - Prestige', 210, 2],
            [7, 'Salle 7 - Panoramique', 310, 2],
            [8, 'Salle 8 - Intime', 80, 2],
            [9, 'Salle 9 - 4DX', 140, 3],
            [10, 'Salle 10 - Grand Rex', 500, 3],
        ];

        foreach ($rooms as [$id, $name, $capacity, $cinemaId]) {
            DB::table('salle')->updateOrInsert(
                ['id_salle' => $id],
                [
                    'numero_salle' => $name,
                    'nbr_places' => $capacity,
                    'id_cinema' => $cinemaId,
                ],
            );
        }

        $offers = [
            [1, 'Plein Tarif', 13.50],
            [2, 'Tarif Étudiant', 8.90],
            [3, 'Tarif Moins de 14 ans', 6.50],
            [4, 'Tarif Matin (avant 12h)', 7.90],
            [5, 'Tarif Senior (+65 ans)', 9.50],
            [6, 'Pass Duo Week-end', 22.00],
            [7, 'Tarif Famille (4 places)', 32.00],
            [8, 'Tarif Ciné-Club', 7.50],
            [9, 'Supplément IMAX 3D', 16.50],
            [10, 'Tarif Réduit Demandeur d’emploi', 8.50],
        ];

        foreach ($offers as [$id, $label, $price]) {
            DB::table('offre')->updateOrInsert(
                ['id_offre' => $id],
                ['libelle_offre' => $label, 'tarif' => $price],
            );
        }

        $showtimes = [
            [1, '2026-11-18', '20:30:00', 158, 310, 'CB, Espèces, Pass Culture'],
            [2, '2026-11-25', '14:00:00', 109, 220, 'CB, Chèque Cinéma'],
            [3, '2027-02-03', '16:15:00', 103, 145, 'CB, Espèces, Pass Culture'],
            [4, '2026-12-09', '21:00:00', 132, 110, 'CB uniquement'],
            [5, '2026-12-16', '19:45:00', 118, 75, 'CB, Espèces'],
            [6, '2026-12-23', '15:30:00', 125, 180, 'CB, Pass Culture, Chèque Cinéma'],
            [7, '2027-01-06', '18:15:00', 96, 260, 'CB, Espèces'],
            [8, '2027-01-13', '20:00:00', 165, 40, 'CB, Pass Culture'],
            [9, '2027-01-27', '22:15:00', 112, 115, 'CB uniquement'],
            [10, '2027-02-10', '19:00:00', 138, 410, 'CB, Espèces, Pass Culture'],
        ];

        foreach ($showtimes as [$id, $date, $time, $duration, $seats, $payment]) {
            DB::table('seance')->updateOrInsert(
                ['id_seance' => $id],
                [
                    'date_seance' => $date,
                    'heure_seance' => $time,
                    'duree_seance' => $duration,
                    'places_disponibles' => $seats,
                    'moyen_paiement' => $payment,
                    'id_salle' => $id,
                    'id_offre' => $id,
                ],
            );

            DB::table('film_seance')->insertOrIgnore([
                'id_film' => $id,
                'id_seance' => $id,
            ]);
        }

        $reviews = [
            [1, 4.7, 'Une claque visuelle et émotionnelle, le meilleur préquel de la saga !', '2026-11-19'],
            [2, 4.2, 'Très belle animation, les enfants ont adoré l’univers magique.', '2026-11-26'],
            [3, 4.8, 'Retour triomphal de la franchise, humour et émotion au rendez-vous.', '2027-02-04'],
            [4, 3.9, 'De l’action non-stop, parfait pour une soirée pop-corn.', '2026-12-10'],
            [5, 4.5, 'Un thriller psychologique haletant jusqu’à la dernière seconde.', '2026-12-18'],
            [6, 4.6, 'La magie opère toujours autant, une bande-son magnifique.', '2026-12-24'],
            [7, 4.1, 'Une comédie française pétillante et très bien écrite.', '2027-01-08'],
            [8, 4.9, 'Chef-d’œuvre de science-fiction, la mise en scène est grandiose.', '2027-01-16'],
            [9, 3.8, 'Ambiance sombre et oppressante très réussie pour les fans d’horreur.', '2027-01-29'],
            [10, 4.4, 'Un biopic poignant porté par une performance d’acteur magistrale.', '2027-02-12'],
        ];

        foreach ($reviews as [$id, $rating, $review, $date]) {
            DB::table('avisnote')->updateOrInsert(
                ['id_avis' => $id],
                [
                    'note_spectateur' => $rating,
                    'avis_spectateur' => $review,
                    'date_avis' => $date,
                    'id_film' => $id,
                    'id_compte' => null,
                ],
            );
        }
    }
}

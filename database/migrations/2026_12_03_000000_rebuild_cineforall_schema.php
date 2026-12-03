<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remplace l'ancien schéma incohérent par le schéma normalisé CineForAll.
     *
     * Corrections apportées par rapport à Donne.txt et aux anciennes migrations :
     * - Suppression de la table doublon `films` (en anglais) et des tables de jointure 1-N redondantes.
     * - Normalisation des noms de colonnes sans accents ni fautes d'orthographe
     *   (`ouvert_ferme`, `accessibilite`, `duree`, `nationalite`, `actualites`).
     * - Clés primaires `VARCHAR(36)` permettant de cohabiter avec les identifiants `Donne.txt`
     *   (`cin-0001`, `flm-0001`...) et les identifiants CNC de `Cinema en france.txt` (`35`, `720551`...).
     * - Typage numérique propre : `tarif` en `DECIMAL(6,2)`, `duree` en minutes (`unsignedSmallInteger`).
     * - Contraintes de clés étrangères et index de recherche sur ville, code postal, titre et genre.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'film_acteur',
            'film_realisateur',
            'film_seance',
            'seance_film',
            'seance_salle',
            'seance_admin',
            'reservation_compte',
            'reservation_offre',
            'reservation_seance',
            'avisnote_compte',
            'avisnote_film',
            'cinema_salle',
            'avisnote',
            'reservation',
            'seance',
            'offre',
            'salle',
            'cinema',
            'admin',
            'compte',
            'film',
            'films',
            'acteur',
            'realisateur',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();

        Schema::create('cinema', function (Blueprint $table) {
            $table->string('id_cinema', 36)->primary();
            $table->string('nom_cinema', 255)->index();
            $table->string('ville_cinema', 255)->index();
            $table->string('rue_cinema', 255)->nullable();
            $table->unsignedSmallInteger('nombre_salles')->default(1);
            $table->string('heure_ouverture', 10)->nullable();
            $table->string('heure_fermeture', 10)->nullable();
            $table->boolean('ouvert_ferme')->default(true)->index();
            $table->string('code_postal', 10)->default('')->index();
            $table->text('presentation_cinema')->nullable();
            $table->string('tel_cinema', 30)->nullable();
            $table->string('accessibilite', 255)->nullable();
        });

        Schema::create('salle', function (Blueprint $table) {
            $table->string('id_salle', 36)->primary();
            $table->string('id_cinema', 36)->index();
            $table->string('numero_salle', 100);
            $table->unsignedSmallInteger('nbr_places')->default(120);

            $table->unique(['id_cinema', 'numero_salle']);
            $table->foreign('id_cinema')
                ->references('id_cinema')
                ->on('cinema')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('compte', function (Blueprint $table) {
            $table->string('id_compte', 36)->primary();
            $table->string('mail_compte', 255)->unique();
            $table->string('mdp_compte', 255);
            $table->string('nom_client', 255);
            $table->string('pre_client', 255);
            $table->string('adresse_client', 255)->nullable();
            $table->string('ville_client', 255)->nullable();
            $table->string('cp_client', 10)->nullable();
            $table->string('portable_client', 30)->nullable();
            $table->date('date_naissance_client')->nullable();
            $table->boolean('actualites')->default(false);
        });

        Schema::create('admin', function (Blueprint $table) {
            $table->string('id_admin', 36)->primary();
            $table->string('nom_admin', 255);
            $table->string('pre_admin', 255);
            $table->string('mail_admin', 255);
            $table->string('portable_admin', 30)->nullable();
            $table->string('identifiant_admin', 100)->unique();
            $table->string('mdp_admin', 255);

            $table->foreign('id_admin')
                ->references('id_compte')
                ->on('compte')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('film', function (Blueprint $table) {
            $table->string('id_film', 36)->primary();
            $table->string('titre_film', 255)->index();
            $table->string('affiche_film', 255)->nullable();
            $table->date('date_sortie')->nullable()->index();
            $table->text('synopsis')->nullable();
            $table->string('genre', 255)->nullable()->index();
            $table->unsignedSmallInteger('duree')->default(120);
            $table->string('nationalite', 255)->nullable();
            $table->string('restriction', 100)->nullable();
            $table->string('langue_film', 100)->nullable();
            $table->boolean('publie')->default(true)->index();
        });

        Schema::create('realisateur', function (Blueprint $table) {
            $table->string('id_real', 36)->primary();
            $table->string('nom_real', 255);
            $table->string('pre_real', 255);
            $table->date('date_naissance_real')->nullable();
            $table->text('presentation_real')->nullable();
            $table->string('prochaine_sortie_real', 255)->nullable();
        });

        Schema::create('acteur', function (Blueprint $table) {
            $table->string('id_acteur', 36)->primary();
            $table->string('nom_acteur', 255);
            $table->string('pre_acteur', 255);
            $table->string('pays_acteur', 100)->nullable();
            $table->text('presentation_acteur')->nullable();
        });

        Schema::create('film_realisateur', function (Blueprint $table) {
            $table->string('id_film', 36);
            $table->string('id_real', 36)->index();

            $table->primary(['id_film', 'id_real']);
            $table->foreign('id_film')
                ->references('id_film')
                ->on('film')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_real')
                ->references('id_real')
                ->on('realisateur')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('film_acteur', function (Blueprint $table) {
            $table->string('id_film', 36);
            $table->string('id_acteur', 36)->index();

            $table->primary(['id_film', 'id_acteur']);
            $table->foreign('id_film')
                ->references('id_film')
                ->on('film')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_acteur')
                ->references('id_acteur')
                ->on('acteur')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('offre', function (Blueprint $table) {
            $table->string('id_offre', 36)->primary();
            $table->string('libelle_offre', 255);
            $table->string('condition_offre', 255)->nullable();
            $table->decimal('tarif', 6, 2);
        });

        Schema::create('seance', function (Blueprint $table) {
            $table->string('id_seance', 36)->primary();
            $table->string('id_film', 36)->index();
            $table->string('id_salle', 36)->index();
            $table->string('id_admin', 36)->nullable()->index();
            $table->date('date_seance')->index();
            $table->string('heure_seance', 10);
            $table->unsignedSmallInteger('duree_seance')->nullable();
            $table->string('version', 20)->default('VF');
            $table->unsignedSmallInteger('nbr_places_disponibles')->default(100);

            $table->index(['id_film', 'date_seance']);
            $table->index(['id_salle', 'date_seance']);
            $table->foreign('id_film')
                ->references('id_film')
                ->on('film')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_salle')
                ->references('id_salle')
                ->on('salle')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_admin')
                ->references('id_admin')
                ->on('admin')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('reservation', function (Blueprint $table) {
            $table->string('id_reservation', 36)->primary();
            $table->string('reference_reservation', 30)->unique();
            $table->string('id_compte', 36)->index();
            $table->string('id_seance', 36)->index();
            $table->string('id_offre', 36)->index();
            $table->date('date_reservation');
            $table->unsignedSmallInteger('nbr_places_reservation');
            $table->string('statut', 30)->default('Confirmée');
            $table->string('moyen_paiement', 50);

            $table->foreign('id_compte')
                ->references('id_compte')
                ->on('compte')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_seance')
                ->references('id_seance')
                ->on('seance')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_offre')
                ->references('id_offre')
                ->on('offre')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('avisnote', function (Blueprint $table) {
            $table->string('id_avis', 36)->primary();
            $table->string('id_film', 36)->index();
            $table->string('id_compte', 36)->index();
            $table->unsignedTinyInteger('note_spectateur');
            $table->text('avis_spectateur');
            $table->date('date_avis');

            $table->foreign('id_film')
                ->references('id_film')
                ->on('film')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_compte')
                ->references('id_compte')
                ->on('compte')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'avisnote',
            'reservation',
            'seance',
            'offre',
            'film_acteur',
            'film_realisateur',
            'acteur',
            'realisateur',
            'film',
            'admin',
            'compte',
            'salle',
            'cinema',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }
};

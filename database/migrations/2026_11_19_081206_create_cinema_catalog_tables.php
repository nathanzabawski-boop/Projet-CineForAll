<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realisateur', function (Blueprint $table) {
            $table->unsignedInteger('id_real')->primary();
            $table->string('nom_real', 80);
            $table->string('pre_real', 80)->nullable();
            $table->date('date_naissance_real')->nullable();
            $table->text('presentation_real')->nullable();
            $table->string('prochaine_sortie_real', 150)->nullable();
        });

        Schema::create('acteur', function (Blueprint $table) {
            $table->unsignedInteger('id_acteur')->primary();
            $table->string('nom_acteur', 80);
            $table->string('pre_acteur', 80)->nullable();
            $table->string('pays_acteur', 60)->nullable();
            $table->text('presentation_acteur')->nullable();
        });

        Schema::create('film', function (Blueprint $table) {
            $table->unsignedInteger('id_film')->primary();
            $table->string('titre_film', 150);
            $table->string('affiche_film')->nullable();
            $table->date('date_sortie');
            $table->text('synopsis')->nullable();
            $table->string('genre', 60)->nullable();
            $table->unsignedInteger('duree');
            $table->string('nationalite', 60)->nullable();
            $table->string('restriction', 40)->nullable();
            $table->string('langue_film', 40)->nullable();
            $table->unsignedInteger('id_real')->nullable()->index();
        });

        Schema::create('film_acteur', function (Blueprint $table) {
            $table->unsignedInteger('id_film');
            $table->unsignedInteger('id_acteur');
            $table->primary(['id_film', 'id_acteur']);
            $table->index('id_acteur');
        });

        Schema::create('cinema', function (Blueprint $table) {
            $table->unsignedInteger('id_cinema')->primary();
            $table->string('nom_cinema', 100);
            $table->string('ville_cinema', 80);
            $table->string('rue_cinema', 150)->nullable();
            $table->unsignedInteger('nombre_salles');
            $table->time('heure_ouverture')->nullable();
            $table->time('heure_fermeture')->nullable();
            $table->boolean('ouvert_ferme')->default(true);
            $table->string('code_postal', 10)->nullable();
            $table->text('presentation_cinema')->nullable();
            $table->string('tel_cinema', 20)->nullable();
            $table->boolean('accessibilite')->default(true);
            $table->text('description_accessibilite')->nullable();
        });

        Schema::create('salle', function (Blueprint $table) {
            $table->unsignedInteger('id_salle')->primary();
            $table->string('numero_salle', 255);
            $table->unsignedInteger('nbr_places');
            $table->unsignedInteger('id_cinema');
            $table->unique(['id_cinema', 'numero_salle']);
        });

        Schema::create('offre', function (Blueprint $table) {
            $table->unsignedInteger('id_offre')->primary();
            $table->string('libelle_offre', 100);
            $table->decimal('tarif', 6, 2);
        });

        Schema::create('seance', function (Blueprint $table) {
            $table->unsignedInteger('id_seance')->primary();
            $table->date('date_seance');
            $table->time('heure_seance');
            $table->unsignedInteger('duree_seance');
            $table->unsignedInteger('places_disponibles');
            $table->string('moyen_paiement', 80)->nullable();
            $table->unsignedInteger('id_salle')->index();
            $table->unsignedInteger('id_offre')->index();
        });

        Schema::create('film_seance', function (Blueprint $table) {
            $table->unsignedInteger('id_film');
            $table->unsignedInteger('id_seance')->unique();
            $table->primary(['id_film', 'id_seance']);
        });

        Schema::create('avisnote', function (Blueprint $table) {
            $table->unsignedInteger('id_avis')->primary();
            $table->decimal('note_spectateur', 2, 1);
            $table->text('avis_spectateur')->nullable();
            $table->date('date_avis');
            $table->unsignedInteger('id_film')->index();
            $table->unsignedInteger('id_compte')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisnote');
        Schema::dropIfExists('film_seance');
        Schema::dropIfExists('seance');
        Schema::dropIfExists('offre');
        Schema::dropIfExists('salle');
        Schema::dropIfExists('cinema');
        Schema::dropIfExists('film_acteur');
        Schema::dropIfExists('film');
        Schema::dropIfExists('acteur');
        Schema::dropIfExists('realisateur');
    }
};

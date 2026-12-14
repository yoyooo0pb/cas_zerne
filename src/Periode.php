<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Collection.php';
require_once __DIR__ . '/Pompier.php';

class Periode
{
    private string $laDate;          // la date, au format AAAA-MM-JJ
    private int $laTranche;          // 1 = nuit, 2 = matinée, 3 = après-midi, 4 = soirée
    private Collection $enMission;   // collection : pompiers déjà partis en intervention
    private Collection $auTravail;   // collection : pompiers de garde, chez leur employeur
    private Collection $disponible;  // collection : pompiers de garde, chez eux

    // Constructeur : crée la période et remplit les boîtes depuis la base
    public function __construct(string $uneDate, int $uneTranche)
    {
        // On retient la date et la tranche
        $this->laDate = $uneDate;
        $this->laTranche = $uneTranche;

        // On crée les 3 collections vides
        $this->enMission = new Collection();
        $this->auTravail = new Collection();
        $this->disponible = new Collection();

        // Requête SQL : les pompiers de garde (deGarde = 1) pour cette date et cette tranche
        // ORDER BY nbGardes : ceux qui ont fait le moins de gardes passent en premier
        $sql = "SELECT v.nom, v.prenom, v.numeroBip, a.idDisponibilite
                FROM avoir_activite a
                JOIN volontaire v ON v.id = a.idVolontaire
                WHERE a.datePeriode = :d AND a.idTranche = :t AND a.deGarde = 1
                ORDER BY v.nbGardes ASC";

        // On prépare la requête, puis on l'exécute avec la date et la tranche
        $st = Database::getConnexion()->prepare($sql);
        $st->execute([':d' => $uneDate, ':t' => $uneTranche]);

        // Pour chaque ligne trouvée (= un pompier de garde)
        foreach ($st->fetchAll() as $l) {
            // On crée l'objet Pompier
            $p = new Pompier($l['nom'], $l['prenom'], (string)$l['numeroBip']);

            // On le range dans la bonne boîte selon sa disponibilité
            if ((int)$l['idDisponibilite'] === 3) { 
                $this->disponible->Ajouter($p);   
            } elseif ((int)$l['idDisponibilite'] === 2) { 
                $this->auTravail->Ajouter($p);    
                // $this = objet courant, donc $this->auTravail = la collection "auTravail" de cette période
                // -> = accède à la méthode de la collection
            }
            // 1 = indisponible : on ne le range nulle part
        }
    }

    // Retourne le statut d'un pompier : 'm' mission, 't' travail, 'd' disponible
    public function GetStatut(Pompier $unPompier): string
    {
        if ($this->enMission->Contient($unPompier)) return 'm';
        if ($this->auTravail->Contient($unPompier)) return 't';
        if ($this->disponible->Contient($unPompier)) return 'd';
        return '';   // pompier inconnu pour cette période
    }

    // Met un pompier en mission : il change de boîte
    public function Missionner(Pompier $unPompier): void
    {
        if ($this->disponible->Contient($unPompier)) {
            $this->disponible->Enlever($unPompier);    // il sort de "disponible"
        } elseif ($this->auTravail->Contient($unPompier)) {
            $this->auTravail->Enlever($unPompier);     // ou il sort de "auTravail"
        } else {
            return;   // déjà en mission ou inconnu : on ne fait rien
        }
        $this->enMission->Ajouter($unPompier);         // il entre dans "enMission"
    }

    // Choisit au maximum $nbPompiers pompiers, sans changer leur statut
    public function SelectEquipe(int $nbPompiers): Collection
    {
        $equipe = new Collection();   // l'équipe, vide au départ

        // On prend d'abord les disponibles, tant que l'équipe n'est pas pleine
        for ($i = 0; $i < $this->disponible->Cardinal() && $equipe->Cardinal() < $nbPompiers; $i++) {
            $equipe->Ajouter($this->disponible->Extraire($i));
        }

        // S'il en manque, on complète avec ceux qui sont au travail
        for ($i = 0; $i < $this->auTravail->Cardinal() && $equipe->Cardinal() < $nbPompiers; $i++) {
            $equipe->Ajouter($this->auTravail->Extraire($i));
        }

        return $equipe;   // peut être incomplète s'il n'y a pas assez de pompiers
    }

    // Retourne la date de la période
    public function GetDate(): string  { return $this->laDate; }

    // Retourne la tranche de la période
    public function GetTranche(): int  { return $this->laTranche; }
}
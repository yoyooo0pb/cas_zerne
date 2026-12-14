<?php

require_once __DIR__ . '/Periode.php';

class Caserne
{
    private Collection $lesPompiers;

    public function __construct()
    {
        // On crée une collection
        $this->lesPompiers = new Collection();
    }

    // Simule l'appel d'un pompier sur son bip
    private function Appeler(string $numeroBip): void
    {
        echo "Appel du bip n°" . $numeroBip . "<br>";
    }

    // Appelle une équipe et retourne combien de pompiers ont été appelés
    public function AppelEquipe(Periode $unePeriode, int $nbPompiers): int
    {
        // La période choisit les pompiers (disponibles d'abord)
        $equipe = $unePeriode->SelectEquipe($nbPompiers);

        // Pour chaque pompier choisi
        foreach ($equipe as $pompier) {
            $pompier->Missionner($unePeriode);       // on le met en mission
            $this->Appeler($pompier->GetNumeroBip()); // puis on sonne son bip
        }

        // 3. On retourne le nombre de pompiers appelés
        return $equipe->Cardinal();
    }
}
<?php

class Pompier
{
    
    private string $nom;
    private string $prenom;
    private string $numeroBip;

  
    // Il range les informations reçues dans l'objet
    public function __construct(string $nom, string $prenom, string $numeroBip)
    {
        $this->nom = $nom;             // $this = ce pompier
        $this->prenom = $prenom;
        $this->numeroBip = $numeroBip;
    }

    // Retourne son numéro de bip
    public function GetNumeroBip(): string
    {
        return $this->numeroBip;
    }

    // Retourne "prénom nom"
    public function GetNomComplet(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }

    // Retourne son statut pour une période : 'm', 't' ou 'd'
    // C'est la période qui connaît la réponse, on lui demande
    public function GetStatut(Periode $unePeriode): string
    {
        return $unePeriode->GetStatut($this);
    }

    // Se met en mission pour une période
    // C'est la période qui change les boîtes, on lui demande
    public function Missionner(Periode $unePeriode): void
    {
        $unePeriode->Missionner($this);
    }
}
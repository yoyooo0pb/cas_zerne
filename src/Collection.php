<?php

// "implements IteratorAggregate" permet d'utiliser foreach sur la collection
class Collection implements IteratorAggregate
{
    // Le tableau PHP qui contient réellement les objets
    private array $elements = []; 

    // Retourne le nombre d'objets dans la collection
    public function Cardinal(): int
    {
        return count($this->elements);
    }

    // Vrai si l'objet est dans la collection et sinon faux
    public function Contient($unObjet): bool 
    {
        return in_array($unObjet, $this->elements, true);
    }

    // Retourne la position de l'objet (0 = premier), ou -1 s'il n'y est pas
    public function Index($unObjet): int 
    {
        $i = array_search($unObjet, $this->elements, true);
        return $i === false ? -1 : $i;
    }

    // Retourne l'objet qui est à la position demandée
    public function Extraire(int $unIndex)
    {
        return $this->elements[$unIndex];
    }

    // Ajoute l'objet à la fin de la collection
    public function Ajouter($unObjet): void
    {
        $this->elements[] = $unObjet;
    }

    // Retire l'objet de la collection (s'il y est)
    public function Enlever($unObjet): void
    {
        $i = $this->Index($unObjet);   // on cherche sa position
        if ($i !== -1) {               // s'il est bien dans la collection
            array_splice($this->elements, $i, 1); // on le retire et on décale les suivants
        }
    }

    // Permet de faire : foreach ($collection as $element)
    public function getIterator(): Iterator
    {
        return new ArrayIterator($this->elements);
    }
}
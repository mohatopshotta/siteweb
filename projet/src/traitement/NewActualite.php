<?php

class NewActualite extends NewTraitement
{
    private ?int $idActualite = null;
    private string $titre = '';
    private string $contenu = '';
    private ?string $datePublication = null;

    /** Renvoie '' si le formulaire est correct, sinon le message d'erreur. */
    public static function validerFormulaire(array $post): string
    {
        $titre = trim($post['titre'] ?? '');
        if ($titre === '' || trim($post['contenu'] ?? '') === '') {
            return 'Le titre et le contenu sont obligatoires.';
        }
        if (mb_strlen($titre) > 150) {
            return 'Le titre ne doit pas dépasser 150 caractères.';
        }
        return '';
    }

    public function getExtrait(int $longueur = 140): string
    {
        return mb_strimwidth($this->contenu, 0, $longueur, '…', 'UTF-8');
    }

    public function getDateFormatee(): string
    {
        return $this->datePublication ? date('d/m/Y', strtotime($this->datePublication)) : '';
    }

    public function getIdActualite(): ?int { return $this->idActualite; }
    public function getTitre(): string { return $this->titre; }
    public function getContenu(): string { return $this->contenu; }

    public function setIdActualite(?int $id): void { $this->idActualite = $id; }
    public function setTitre(string $titre): void { $this->titre = $titre; }
    public function setContenu(string $contenu): void { $this->contenu = $contenu; }
    public function setDatePublication(?string $date): void { $this->datePublication = $date; }
}

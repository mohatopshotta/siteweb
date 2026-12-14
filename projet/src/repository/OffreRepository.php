<?php

class OffreRepository extends Repository
{
    private const SELECT_COMPLET = "
        SELECT o.*, COALESCE(e.nom, 'Groupe hospitalier GDH') AS entreprise,
               u.nom AS auteur_nom, u.prenom AS auteur_prenom, u.email AS auteur_email
        FROM offre o
        LEFT JOIN entreprise e ON e.id_entreprise = o.id_entreprise
        JOIN utilisateur u ON u.id_utilisateur = o.id_auteur
    ";

    public function listerOuvertes(?string $type = null, ?int $limite = null): array
    {
        $sql = self::SELECT_COMPLET . ' WHERE o.etat = ?';
        $params = [NewOffre::OUVERT];

        if (in_array($type, NewOffre::TYPES, true)) {
            $sql .= ' AND o.type_offre = ?';
            $params[] = $type;
        }
        $sql .= ' ORDER BY o.date_publication DESC';
        if ($limite !== null) {
            $sql .= ' LIMIT ' . (int)$limite;
        }

        $req = $this->pdo->prepare($sql);
        $req->execute($params);
        return $this->hydraterListe($req->fetchAll(), NewOffre::class);
    }

    public function listerParEntreprise(int $idEntreprise): array
    {
        $req = $this->pdo->prepare(self::SELECT_COMPLET . ' WHERE o.id_entreprise = ? ORDER BY o.date_publication DESC');
        $req->execute([$idEntreprise]);
        return $this->hydraterListe($req->fetchAll(), NewOffre::class);
    }

    public function trouverParId(int $idOffre): ?NewOffre
    {
        $req = $this->pdo->prepare(self::SELECT_COMPLET . ' WHERE o.id_offre = ?');
        $req->execute([$idOffre]);
        $ligne = $req->fetch();
        return $ligne ? new NewOffre($ligne) : null;
    }

    public function creer(NewOffre $offre): int
    {
        $req = $this->pdo->prepare(
            'INSERT INTO offre (id_auteur, id_entreprise, titre, description, missions, salaire, type_offre)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $req->execute([
            $offre->getIdAuteur(),
            $offre->getIdEntreprise(),
            $offre->getTitre(),
            $offre->getDescription(),
            $offre->getMissions(),
            $offre->getSalaire(),
            $offre->getTypeOffre(),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function listerToutes(): array
    {
        $lignes = $this->pdo->query(self::SELECT_COMPLET . ' ORDER BY o.date_publication DESC')->fetchAll();
        return $this->hydraterListe($lignes, NewOffre::class);
    }

    // Modification réservée à l'auteur : la condition id_auteur est dans la requête elle-même
    public function modifier(int $idOffre, int $idAuteur, array $champs): bool
    {
        $req = $this->pdo->prepare(
            'UPDATE offre
             SET titre = ?, description = ?, missions = ?, salaire = ?, type_offre = ?
             WHERE id_offre = ? AND id_auteur = ?'
        );
        $req->execute([
            $champs['titre'],
            $champs['description'],
            $champs['missions'],
            $champs['salaire'],
            $champs['type_offre'],
            $idOffre,
            $idAuteur,
        ]);
        return $req->rowCount() > 0;
    }

    // $idAuteur = null : suppression sans contrôle d'auteur (réservé au gestionnaire)
    public function supprimer(int $idOffre, ?int $idAuteur = null): bool
    {
        $sql = 'DELETE FROM offre WHERE id_offre = ?';
        $params = [$idOffre];
        if ($idAuteur !== null) {
            $sql .= ' AND id_auteur = ?';
            $params[] = $idAuteur;
        }
        $req = $this->pdo->prepare($sql);
        $req->execute($params);
        return $req->rowCount() > 0;
    }

    /** Modifie une offre. Seul son auteur peut le faire (la condition est dans la requête). */
    public function modifier(NewOffre $offre, int $idAuteur): void
    {
        $req = $this->pdo->prepare(
            'UPDATE offre SET titre = ?, description = ?, missions = ?, salaire = ?, type_offre = ?
             WHERE id_offre = ? AND id_auteur = ?'
        );
        $req->execute([
            $offre->getTitre(),
            $offre->getDescription(),
            $offre->getMissions(),
            $offre->getSalaire(),
            $offre->getTypeOffre(),
            $offre->getIdOffre(),
            $idAuteur,
        ]);
    }

    /** Supprime une offre de son auteur. Les candidatures liées sont supprimées avec (ON DELETE CASCADE). */
    public function supprimerParAuteur(int $idOffre, int $idAuteur): void
    {
        $req = $this->pdo->prepare('DELETE FROM offre WHERE id_offre = ? AND id_auteur = ?');
        $req->execute([$idOffre, $idAuteur]);
    }

    public function changerEtat(int $idOffre, string $etat, int $idAuteur): void
    {
        if (!in_array($etat, [NewOffre::OUVERT, NewOffre::CLOTURE], true)) {
            return;
        }
        $req = $this->pdo->prepare('UPDATE offre SET etat = ? WHERE id_offre = ? AND id_auteur = ?');
        $req->execute([$etat, $idOffre, $idAuteur]);
    }
}
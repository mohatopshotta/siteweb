<?php

class EntrepriseRepository extends Repository
{
    public function listerTous(): array
    {
        $lignes = $this->pdo->query('SELECT * FROM entreprise ORDER BY nom')->fetchAll();
        return $this->hydraterListe($lignes, NewEntreprise::class);
    }

    /** Entreprises avec leur nombre de partenaires et d'offres (page de gestion du gestionnaire). */
    public function listerAvecCompteurs(): array
    {
        return $this->pdo->query(
            'SELECT e.id_entreprise, e.nom, e.adresse, e.site_web,
                    (SELECT COUNT(*) FROM partenaire p WHERE p.id_entreprise = e.id_entreprise) AS nb_partenaires,
                    (SELECT COUNT(*) FROM offre o WHERE o.id_entreprise = e.id_entreprise) AS nb_offres
             FROM entreprise e ORDER BY e.nom'
        )->fetchAll();
    }

    /** Une entreprise porte-t-elle déjà ce nom (sans tenir compte des majuscules ni des espaces autour) ? */
    public function trouverParNom(string $nom): ?string
    {
        $req = $this->pdo->prepare('SELECT nom FROM entreprise WHERE LOWER(TRIM(nom)) = LOWER(TRIM(?)) LIMIT 1');
        $req->execute([$nom]);
        $trouve = $req->fetchColumn();
        return $trouve === false ? null : (string)$trouve;
    }

    /**
     * Supprime une entreprise en doublon : d'abord les comptes partenaires qui lui sont rattachés
     * (ils sont recréés sur la bonne entreprise), puis l'entreprise ; ses offres partent avec (ON DELETE CASCADE).
     * Renvoie le nombre de comptes supprimés, ou -1 si l'entreprise n'existe pas.
     */
    public function supprimerAvecPartenaires(int $idEntreprise): int
    {
        $req = $this->pdo->prepare('SELECT COUNT(*) FROM entreprise WHERE id_entreprise = ?');
        $req->execute([$idEntreprise]);
        if ((int)$req->fetchColumn() === 0) {
            return -1;
        }

        $req = $this->pdo->prepare('SELECT id_utilisateur FROM partenaire WHERE id_entreprise = ?');
        $req->execute([$idEntreprise]);
        $utilisateurs = new UtilisateurRepository();
        $supprimes = 0;
        foreach ($req->fetchAll(PDO::FETCH_COLUMN) as $idUtilisateur) {
            if ($utilisateurs->supprimer((int)$idUtilisateur)) {
                $supprimes++;
            }
        }

        $req = $this->pdo->prepare('DELETE FROM entreprise WHERE id_entreprise = ?');
        $req->execute([$idEntreprise]);
        return $supprimes;
    }

    public function trouverParId(int $idEntreprise): ?NewEntreprise
    {
        $req = $this->pdo->prepare('SELECT * FROM entreprise WHERE id_entreprise = ?');
        $req->execute([$idEntreprise]);
        $ligne = $req->fetch();
        return $ligne ? new NewEntreprise($ligne) : null;
    }

    /** Le nom et le site web ne changent pas : le site sert à éviter les doublons. */
    public function modifierPresentation(int $idEntreprise, string $adresse, string $description): void
    {
        $req = $this->pdo->prepare('UPDATE entreprise SET adresse = ?, description = ? WHERE id_entreprise = ?');
        $req->execute([$adresse, $description, $idEntreprise]);
    }

    public function trouverOuCreer(NewEntreprise $entreprise): int
    {
        $req = $this->pdo->prepare('SELECT id_entreprise FROM entreprise WHERE site_web = ?');
        $req->execute([$entreprise->getSiteWeb()]);
        $id = $req->fetchColumn();
        if ($id) {
            return (int)$id;
        }

        $req = $this->pdo->prepare('INSERT INTO entreprise (nom, adresse, site_web) VALUES (?, ?, ?)');
        $req->execute([$entreprise->getNom(), $entreprise->getAdresse(), $entreprise->getSiteWeb()]);
        return (int)$this->pdo->lastInsertId();
    }
}
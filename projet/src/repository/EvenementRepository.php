<?php

class EvenementRepository extends Repository
{
    private const SELECT_AVEC_PLACES = "
        SELECT e.*, COUNT(ie.id_utilisateur) AS places_prises
        FROM evenement e
        LEFT JOIN inscription_evenement ie
               ON ie.id_evenement = e.id_evenement AND ie.organiser = 0
    ";

    /** Événements à venir (les plus proches d'abord). Sert à l'accueil. */
    public function listerTous(?int $limite = null): array
    {
        return $this->rechercher(null, null, false, $limite, 'date', false);
    }

    public function rechercher(?string $mot = null, ?string $type = null, bool $inclurePasses = false, ?int $limite = null, string $tri = 'date', bool $inclureAnnules = true, bool $inclureNonValides = false): array
    {
        // Liste blanche : on ne met jamais $tri directement dans le SQL
        $ordres = [
            'date'   => 'e.date_evenement IS NULL, e.date_evenement ASC, e.id_evenement DESC',
            'places' => '(e.nombre_places - COUNT(ie.id_utilisateur)) DESC, e.date_evenement ASC',
            'titre'  => 'e.titre ASC',
        ];
        $ordre = $ordres[$tri] ?? $ordres['date'];
        $conditions = [];
        $params = [];

        if ($mot !== null && trim($mot) !== '') {
            $conditions[] = '(e.titre LIKE ? OR e.description LIKE ? OR e.lieu LIKE ?)';
            $like = '%' . trim($mot) . '%';
            array_push($params, $like, $like, $like);
        }
        if ($type !== null && $type !== '') {
            $conditions[] = 'e.type_evenement = ?';
            $params[] = $type;
        }
        if (!$inclurePasses) {
            $conditions[] = '(e.date_evenement IS NULL OR COALESCE(e.date_fin, e.date_evenement) >= NOW())';
        }
        if (!$inclureAnnules) {
            $conditions[] = 'e.annule = 0';
        }
        if (!$inclureNonValides) {
            $conditions[] = 'e.valide = 1';   // les événements proposés par des étudiants restent cachés tant qu'ils ne sont pas validés
        }

        $sql = self::SELECT_AVEC_PLACES
            . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
            . ' GROUP BY e.id_evenement'
            . ' ORDER BY ' . $ordre;
        if ($limite !== null) {
            $sql .= ' LIMIT ' . (int)$limite;
        }

        $req = $this->pdo->prepare($sql);
        $req->execute($params);
        return $this->hydraterListe($req->fetchAll(), NewEvenement::class);
    }

    public function listerTypes(): array
    {
        return $this->pdo->query('SELECT DISTINCT type_evenement FROM evenement ORDER BY type_evenement')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Événements d'un utilisateur (inscrit ou organisateur), passés compris. */
    public function listerPourUtilisateur(int $idUtilisateur): array
    {
        $req = $this->pdo->prepare(
            'SELECT e.*, ie_moi.organiser AS est_organisateur,
                    (SELECT COUNT(*) FROM inscription_evenement x
                      WHERE x.id_evenement = e.id_evenement AND x.organiser = 0) AS places_prises
             FROM evenement e
             JOIN inscription_evenement ie_moi
               ON ie_moi.id_evenement = e.id_evenement AND ie_moi.id_utilisateur = ?
             ORDER BY e.date_evenement IS NULL, e.date_evenement ASC, e.id_evenement DESC'
        );
        $req->execute([$idUtilisateur]);
        return $this->hydraterListe($req->fetchAll(), NewEvenement::class);
    }

    public function supprimer(int $idEvenement): void
    {
        // Les inscriptions partent avec (clé étrangère ON DELETE CASCADE).
        $req = $this->pdo->prepare('DELETE FROM evenement WHERE id_evenement = ?');
        $req->execute([$idEvenement]);
    }

    public function trouverParId(int $idEvenement): ?NewEvenement
    {
        $req = $this->pdo->prepare(self::SELECT_AVEC_PLACES . ' WHERE e.id_evenement = ? GROUP BY e.id_evenement');
        $req->execute([$idEvenement]);
        $ligne = $req->fetch();
        return $ligne ? new NewEvenement($ligne) : null;
    }

    public function creer(NewEvenement $evenement, int $idOrganisateur, bool $valide = true): int
    {
        $this->pdo->beginTransaction();
        try {
            $req = $this->pdo->prepare(
                'INSERT INTO evenement (type_evenement, titre, description, lieu, date_evenement, date_fin, elements_requis, nombre_places, valide)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $req->execute([
                $evenement->getTypeEvenement(),
                $evenement->getTitre(),
                $evenement->getDescription(),
                $evenement->getLieu(),
                $evenement->getDateEvenement(),
                $evenement->getDateFin(),
                $evenement->getElementsRequis(),
                $evenement->getNombrePlaces(),
                $valide ? 1 : 0,
            ]);
            $id = (int)$this->pdo->lastInsertId();

            $req = $this->pdo->prepare(
                'INSERT INTO inscription_evenement (id_utilisateur, id_evenement, organiser) VALUES (?, ?, 1)'
            );
            $req->execute([$idOrganisateur, $id]);

            $this->pdo->commit();
            return $id;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function modifier(NewEvenement $evenement): void
    {
        $req = $this->pdo->prepare(
            'UPDATE evenement
             SET type_evenement = ?, titre = ?, description = ?, lieu = ?, date_evenement = ?, date_fin = ?, elements_requis = ?, nombre_places = ?
             WHERE id_evenement = ?'
        );
        $req->execute([
            $evenement->getTypeEvenement(),
            $evenement->getTitre(),
            $evenement->getDescription(),
            $evenement->getLieu(),
            $evenement->getDateEvenement(),
            $evenement->getDateFin(),
            $evenement->getElementsRequis(),
            $evenement->getNombrePlaces(),
            $evenement->getIdEvenement(),
        ]);
    }

    /** Valide un événement proposé par un étudiant (il devient visible pour tout le monde). */
    public function definirValide(int $idEvenement, bool $valide): void
    {
        $req = $this->pdo->prepare('UPDATE evenement SET valide = ? WHERE id_evenement = ?');
        $req->execute([$valide ? 1 : 0, $idEvenement]);
    }

    /** Événements proposés qui attendent encore une validation (les plus anciens d'abord). */
    public function listerAValider(): array
    {
        $req = $this->pdo->query(self::SELECT_AVEC_PLACES . ' WHERE e.valide = 0 GROUP BY e.id_evenement ORDER BY e.id_evenement');
        return $this->hydraterListe($req->fetchAll(), NewEvenement::class);
    }

    /** Nom des organisateurs d'un événement, pour l'affichage. */
    public function nomsOrganisateurs(int $idEvenement): array
    {
        $req = $this->pdo->prepare(
            'SELECT u.prenom, u.nom FROM inscription_evenement ie
             JOIN utilisateur u ON u.id_utilisateur = ie.id_utilisateur
             WHERE ie.id_evenement = ? AND ie.organiser = 1 ORDER BY u.nom'
        );
        $req->execute([$idEvenement]);
        return array_map(fn($l) => trim($l['prenom'] . ' ' . $l['nom']), $req->fetchAll());
    }

    /** Annule (ou rétablit) un événement sans le supprimer : les inscrits le voient marqué « Annulé ». */
    public function definirAnnule(int $idEvenement, bool $annule): void
    {
        $req = $this->pdo->prepare('UPDATE evenement SET annule = ? WHERE id_evenement = ?');
        $req->execute([$annule ? 1 : 0, $idEvenement]);
    }

    public function trouverInscription(int $idUtilisateur, int $idEvenement): ?NewInscriptionEvenement
    {
        $req = $this->pdo->prepare('SELECT * FROM inscription_evenement WHERE id_utilisateur = ? AND id_evenement = ?');
        $req->execute([$idUtilisateur, $idEvenement]);
        $ligne = $req->fetch();
        return $ligne ? new NewInscriptionEvenement($ligne) : null;
    }

    public function estOrganisateur(int $idUtilisateur, int $idEvenement): bool
    {
        $inscription = $this->trouverInscription($idUtilisateur, $idEvenement);
        return $inscription !== null && $inscription->estOrganisateur();
    }

    public function inscrire(int $idUtilisateur, NewEvenement $evenement): string
    {
        if ($this->trouverInscription($idUtilisateur, $evenement->getIdEvenement()) !== null) {
            return 'Tu es déjà inscrit(e) à cet événement.';
        }
        if ($evenement->estAnnule()) {
            return 'Cet événement est annulé.';
        }
        if (!$evenement->estValide()) {
            return 'Cet événement n\'est pas encore validé.';
        }
        if ($evenement->estComplet()) {
            return 'Cet événement est complet.';
        }
        $req = $this->pdo->prepare('INSERT INTO inscription_evenement (id_utilisateur, id_evenement, organiser) VALUES (?, ?, 0)');
        $req->execute([$idUtilisateur, $evenement->getIdEvenement()]);
        return '';
    }

    /**
     * Ajoute un organisateur (médecin ou partenaire validé) à un événement, à partir de son email.
     * S'il était déjà inscrit comme participant, il passe organisateur. Renvoie '' ou un message d'erreur.
     */
    public function ajouterOrganisateur(string $email, int $idEvenement): string
    {
        $utilisateur = (new UtilisateurRepository())->trouverParEmail(trim($email));
        if ($utilisateur === null || !$utilisateur->isValide()) {
            return 'Aucun compte validé avec cet email.';
        }
        if (!in_array($utilisateur->getRole(), ['medecin', 'partenaire'], true)) {
            return 'Seuls un médecin ou un partenaire peuvent organiser un événement.';
        }

        $id = $utilisateur->getIdUtilisateur();
        $inscription = $this->trouverInscription($id, $idEvenement);
        if ($inscription !== null && $inscription->estOrganisateur()) {
            return 'Cette personne organise déjà cet événement.';
        }
        if ($inscription !== null) {
            $req = $this->pdo->prepare('UPDATE inscription_evenement SET organiser = 1 WHERE id_utilisateur = ? AND id_evenement = ?');
        } else {
            $req = $this->pdo->prepare('INSERT INTO inscription_evenement (id_utilisateur, id_evenement, organiser) VALUES (?, ?, 1)');
        }
        $req->execute([$id, $idEvenement]);

        // Un médecin parmi les organisateurs valide l'événement automatiquement
        if ($utilisateur->getRole() === 'medecin') {
            $this->definirValide($idEvenement, true);
        }
        return '';
    }

    /**
     * Organisateurs d'un événement avec leur rôle (page « Gérer »).
     * @return array<int, array{id_utilisateur:int, nom:string, prenom:string, role:string}>
     */
    public function listerOrganisateurs(int $idEvenement): array
    {
        $req = $this->pdo->prepare(
            "SELECT u.id_utilisateur, u.nom, u.prenom,
                    CASE WHEN m.id_utilisateur IS NOT NULL THEN 'Médecin'
                         WHEN p.id_utilisateur IS NOT NULL THEN 'Partenaire'
                         ELSE 'Étudiant' END AS role
             FROM inscription_evenement ie
             JOIN utilisateur u ON u.id_utilisateur = ie.id_utilisateur
             LEFT JOIN medecin m ON m.id_utilisateur = u.id_utilisateur
             LEFT JOIN partenaire p ON p.id_utilisateur = u.id_utilisateur
             WHERE ie.id_evenement = ? AND ie.organiser = 1
             ORDER BY u.nom, u.prenom"
        );
        $req->execute([$idEvenement]);
        return array_map(fn($o) => ['id_utilisateur' => (int)$o['id_utilisateur']] + $o, $req->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Médecins et partenaires validés qui n'organisent pas encore cet événement (liste déroulante de « Gérer »).
     */
    public function listerOrganisateursPossibles(int $idEvenement): array
    {
        $req = $this->pdo->prepare(
            "SELECT u.id_utilisateur, u.nom, u.prenom,
                    IF(m.id_utilisateur IS NOT NULL, 'Médecin', 'Partenaire') AS role
             FROM utilisateur u
             LEFT JOIN medecin m ON m.id_utilisateur = u.id_utilisateur
             LEFT JOIN partenaire p ON p.id_utilisateur = u.id_utilisateur
             WHERE u.valide = 1
               AND (m.id_utilisateur IS NOT NULL OR p.id_utilisateur IS NOT NULL)
               AND u.id_utilisateur NOT IN (
                   SELECT id_utilisateur FROM inscription_evenement WHERE id_evenement = ? AND organiser = 1
               )
             ORDER BY u.nom, u.prenom"
        );
        $req->execute([$idEvenement]);
        return array_map(fn($o) => ['id_utilisateur' => (int)$o['id_utilisateur']] + $o, $req->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Ajoute un organisateur choisi dans la liste déroulante.
     * Passe par ajouterOrganisateur() : mêmes règles (et validation automatique si c'est un médecin).
     */
    public function ajouterOrganisateurParId(int $idUtilisateur, int $idEvenement): string
    {
        $utilisateur = (new UtilisateurRepository())->trouverParId($idUtilisateur);
        if ($utilisateur === null) {
            return 'Choisis un médecin ou un partenaire dans la liste.';
        }
        return $this->ajouterOrganisateur($utilisateur->getEmail(), $idEvenement);
    }

    /**
     * Retire un organisateur. Un événement garde toujours au moins un organisateur.
     */
    public function retirerOrganisateur(int $idUtilisateur, int $idEvenement): string
    {
        if (count($this->listerOrganisateurs($idEvenement)) <= 1) {
            return 'Un événement doit garder au moins un organisateur.';
        }
        $req = $this->pdo->prepare(
            'DELETE FROM inscription_evenement WHERE id_utilisateur = ? AND id_evenement = ? AND organiser = 1'
        );
        $req->execute([$idUtilisateur, $idEvenement]);
        return $req->rowCount() > 0 ? '' : "Cette personne n'organise pas cet événement.";
    }

    public function retirerParticipant(int $idUtilisateur, int $idEvenement): void
    {
        $req = $this->pdo->prepare(
            'DELETE FROM inscription_evenement WHERE id_utilisateur = ? AND id_evenement = ? AND organiser = 0'
        );
        $req->execute([$idUtilisateur, $idEvenement]);
    }

    public function listerInscrits(int $idEvenement): array
    {
        $req = $this->pdo->prepare(
            'SELECT ie.*, u.nom, u.prenom, u.email
             FROM inscription_evenement ie
             JOIN utilisateur u ON u.id_utilisateur = ie.id_utilisateur
             WHERE ie.id_evenement = ?
             ORDER BY ie.organiser DESC, u.nom'
        );
        $req->execute([$idEvenement]);
        return $this->hydraterListe($req->fetchAll(), NewInscriptionEvenement::class);
    }
}
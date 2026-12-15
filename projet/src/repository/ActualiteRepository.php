<?php

class ActualiteRepository extends Repository
{
    /** Les plus récentes d'abord. */
    public function lister(?int $limite = null): array
    {
        $sql = 'SELECT * FROM actualite ORDER BY date_publication DESC, id_actualite DESC';
        if ($limite !== null) {
            $sql .= ' LIMIT ' . $limite;
        }
        return $this->hydraterListe($this->pdo->query($sql)->fetchAll(), NewActualite::class);
    }

    public function trouverParId(int $id): ?NewActualite
    {
        $req = $this->pdo->prepare('SELECT * FROM actualite WHERE id_actualite = ?');
        $req->execute([$id]);
        $ligne = $req->fetch();
        return $ligne ? new NewActualite($ligne) : null;
    }

    public function creer(int $idAuteur, string $titre, string $contenu): void
    {
        $req = $this->pdo->prepare('INSERT INTO actualite (id_auteur, titre, contenu) VALUES (?, ?, ?)');
        $req->execute([$idAuteur, $titre, $contenu]);
    }

    public function modifier(int $id, string $titre, string $contenu): void
    {
        $req = $this->pdo->prepare('UPDATE actualite SET titre = ?, contenu = ? WHERE id_actualite = ?');
        $req->execute([$titre, $contenu, $id]);
    }

    public function supprimer(int $id): void
    {
        $req = $this->pdo->prepare('DELETE FROM actualite WHERE id_actualite = ?');
        $req->execute([$id]);
    }
}

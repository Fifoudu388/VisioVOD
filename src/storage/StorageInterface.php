<?php
declare(strict_types=1);

/**
 * Pilote de stockage des segments HLS et des affiches.
 * Deux mises en œuvre : LocalStorage (développement, disque du serveur)
 * et TeraboxStorage (stockage réel, accès direct à TeraBox).
 */
interface StorageInterface
{
    /** Envoie un fichier local vers $remotePath. Retourne le chemin stocké. */
    public function put(string $localPath, string $remotePath): string;

    /** Supprime un fichier distant (silencieux si absent). */
    public function delete(string $remotePath): void;

    /** Chemin local lisible, ou null si le pilote ne peut pas en fournir. */
    public function localPath(string $remotePath): ?string;

    /** Lien de téléchargement direct temporaire, ou null si indisponible. */
    public function downloadLink(string $remotePath): ?string;
}

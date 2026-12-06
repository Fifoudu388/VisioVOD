<?php
declare(strict_types=1);

final class LocalStorage implements StorageInterface
{
    private string $baseDir;

    public function __construct(string $baseDir)
    {
        $this->baseDir = rtrim($baseDir, '/');
    }

    public function put(string $localPath, string $remotePath): string
    {
        $dest = $this->fullPath($remotePath);
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0775, true);
        }
        if (!copy($localPath, $dest)) {
            throw new RuntimeException('Copie impossible vers le stockage local : ' . $remotePath);
        }
        return $remotePath;
    }

    public function delete(string $remotePath): void
    {
        $path = $this->fullPath($remotePath);
        if (is_file($path)) {
            unlink($path);
        }
        // Retire les dossiers devenus vides (qualité, puis vidéo) : sans ça,
        // chaque vidéo supprimée laissait son arborescence fantôme.
        $dir = dirname($path);
        while ($dir !== $this->baseDir && str_starts_with($dir, $this->baseDir . '/')) {
            if (!@rmdir($dir)) {
                break;
            }
            $dir = dirname($dir);
        }
    }

    public function localPath(string $remotePath): ?string
    {
        $path = $this->fullPath($remotePath);
        return is_file($path) ? $path : null;
    }

    public function downloadLink(string $remotePath): ?string
    {
        return null; // le relais sert le fichier directement
    }

    public function downloadLinks(array $remotePaths): array
    {
        return array_fill_keys($remotePaths, null); // idem, en lot
    }

    private function fullPath(string $remotePath): string
    {
        $clean = str_replace(['..', '\\'], ['', '/'], ltrim($remotePath, '/'));
        return $this->baseDir . '/' . $clean;
    }
}

<?php
declare(strict_types=1);

/**
 * Accès direct à TeraBox, sans OpenList.
 *
 * Pilote écrit pour l'API web (non officielle) de TeraBox, authentifiée
 * par le cookie du compte du service (variable TERABOX_COOKIE du .env,
 * jamais dans le code). Découpage de l'envoi en blocs de 4 Mo, comme le
 * client web : precreate -> superfile2 (un appel par bloc) -> create.
 *
 * ATTENTION — squelette à valider sur un compte de test : ces points
 * d'accès ne sont pas documentés par TeraBox, ils peuvent changer ou
 * déclencher des contrôles anti-robot. Chaque étape lève une exception
 * avec le code retourné, pour isoler vite le maillon qui casse.
 */
final class TeraboxStorage implements StorageInterface
{
    private const APP_ID = '250528';
    private const BLOCK_SIZE = 4194304; // 4 Mo

    private string $cookie;
    private string $root;
    private ?string $jsToken = null;
    private ?string $bdstoken = null;
    /** Liens directs déjà résolus dans cette requête (chemin complet => lien). */
    private array $linkCache = [];

    public function __construct(string $cookie, string $root = '/visiovod')
    {
        if (trim($cookie) === '') {
            throw new RuntimeException('TERABOX_COOKIE manquant : pilote TeraBox inutilisable.');
        }
        $this->cookie = trim($cookie);
        $this->root = '/' . trim($root, '/');
    }

    public function put(string $localPath, string $remotePath): string
    {
        $remote = $this->root . '/' . ltrim($remotePath, '/');
        $size = filesize($localPath);
        if ($size === false) {
            throw new RuntimeException('Fichier local illisible : ' . $localPath);
        }

        // 1. Empreintes MD5 de chaque bloc.
        $blocks = [];
        $handle = fopen($localPath, 'rb');
        while (!feof($handle)) {
            $chunk = fread($handle, self::BLOCK_SIZE);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $blocks[] = ['md5' => md5($chunk), 'data' => null]; // data relu à l'envoi
        }
        fclose($handle);
        $blockList = array_column($blocks, 'md5');

        // 2. precreate : le serveur dit quels blocs lui manquent.
        $pre = $this->api('POST', 'https://www.terabox.com/api/precreate', [], [
            'path'        => $remote,
            'target_path' => dirname($remote),
            'size'        => (string) $size,
            'isdir'       => '0',
            'autoinit'    => '1',
            'block_list'  => json_encode($blockList),
            'local_mtime' => (string) filemtime($localPath),
        ]);
        if (($pre['errno'] ?? -1) !== 0) {
            throw new RuntimeException('TeraBox precreate, errno=' . ($pre['errno'] ?? '?'));
        }
        if (($pre['return_type'] ?? 1) === 2) {
            return $remotePath; // envoi instantané : fichier déjà présent
        }
        $uploadId = $pre['uploadid'] ?? null;
        if ($uploadId === null) {
            throw new RuntimeException('TeraBox precreate : uploadid absent.');
        }
        $toUpload = $pre['block_list'] ?? array_keys($blockList);

        // 3. Envoi des blocs manquants, un par un.
        $handle = fopen($localPath, 'rb');
        foreach ($toUpload as $seq) {
            fseek($handle, $seq * self::BLOCK_SIZE);
            $data = fread($handle, self::BLOCK_SIZE);
            $tmp = tempnam(sys_get_temp_dir(), 'tbpart');
            file_put_contents($tmp, $data);
            try {
                $this->uploadPart($uploadId, $remote, (int) $seq, $tmp);
            } finally {
                unlink($tmp);
            }
        }
        fclose($handle);

        // 4. create : assemblage côté TeraBox.
        $created = $this->api('POST', 'https://www.terabox.com/api/create', [], [
            'path'        => $remote,
            'target_path' => dirname($remote),
            'size'        => (string) $size,
            'isdir'       => '0',
            'uploadid'    => $uploadId,
            'block_list'  => json_encode($blockList),
            'local_mtime' => (string) filemtime($localPath),
        ]);
        if (($created['errno'] ?? -1) !== 0) {
            throw new RuntimeException('TeraBox create, errno=' . ($created['errno'] ?? '?'));
        }
        return $remotePath;
    }

    public function delete(string $remotePath): void
    {
        $remote = $this->root . '/' . ltrim($remotePath, '/');
        try {
            $this->api('POST', 'https://www.terabox.com/api/filemanager', ['opera' => 'delete'], [
                'async'     => '2',
                'onnest'    => 'fail',
                'filelist'  => json_encode([$remote]),
                'bdstoken'  => $this->bdstoken(),
            ]);
        } catch (Throwable) {
            // Suppression silencieuse : un segment déjà absent n'est pas une erreur.
        }
    }

    public function localPath(string $remotePath): ?string
    {
        return null;
    }

    public function downloadLink(string $remotePath): ?string
    {
        $remote = $this->root . '/' . ltrim($remotePath, '/');
        if (isset($this->linkCache[$remote])) {
            return $this->linkCache[$remote];
        }
        $fsId = $this->findFsId($remote);
        if ($fsId === null) {
            return null;
        }
        $res = $this->api('GET', 'https://www.terabox.com/api/download', [
            'fidlist' => json_encode([$fsId]),
        ]);
        $link = $res['dlink'][0]['dlink'] ?? null;
        if (is_string($link)) {
            $this->linkCache[$remote] = $link;
        }
        return $link;
    }

    /**
     * Liens directs en lot, pensés pour une liste de lecture entière :
     * un listage par dossier (paginé), puis un appel download par paquet
     * de 100 identifiants. Tout échec laisse le lien à null — l'appelant
     * retombe alors sur l'adresse signée du segment.
     */
    public function downloadLinks(array $remotePaths): array
    {
        $result = [];
        $byDir = []; // dossier distant => [chemin complet => chemin d'origine]
        foreach ($remotePaths as $path) {
            $remote = $this->root . '/' . ltrim($path, '/');
            $result[$path] = $this->linkCache[$remote] ?? null;
            if ($result[$path] === null) {
                $byDir[dirname($remote)][$remote] = $path;
            }
        }
        foreach ($byDir as $dir => $items) {
            try {
                $fidToRemote = [];
                $page = 1;
                do {
                    $res = $this->api('GET', 'https://www.terabox.com/api/list', [
                        'dir'   => $dir,
                        'order' => 'name',
                        'num'   => '1000',
                        'page'  => (string) $page,
                    ]);
                    $list = $res['list'] ?? [];
                    foreach ($list as $item) {
                        if (isset($items[$item['path'] ?? ''])) {
                            $fidToRemote[(int) $item['fs_id']] = $item['path'];
                        }
                    }
                    $page++;
                } while (count($list) === 1000 && count($fidToRemote) < count($items) && $page <= 20);
                foreach (array_chunk(array_keys($fidToRemote), 100) as $chunk) {
                    try {
                        $dl = $this->api('GET', 'https://www.terabox.com/api/download', [
                            'fidlist' => json_encode($chunk),
                        ]);
                        foreach ($dl['dlink'] ?? [] as $entry) {
                            $fid = isset($entry['fs_id']) ? (int) $entry['fs_id'] : null;
                            $link = $entry['dlink'] ?? null;
                            if ($fid !== null && isset($fidToRemote[$fid]) && is_string($link)) {
                                $remote = $fidToRemote[$fid];
                                $this->linkCache[$remote] = $link;
                                $result[$items[$remote]] = $link;
                            }
                        }
                    } catch (Throwable) {
                        // Paquet ignoré : ces segments retomberont sur l'adresse signée.
                    }
                }
            } catch (Throwable) {
                // Dossier ignoré : même repli.
            }
        }
        return $result;
    }

    // -- Interne -----------------------------------------------------------

    private function findFsId(string $remote): ?int
    {
        $res = $this->api('GET', 'https://www.terabox.com/api/list', [
            'dir'   => dirname($remote),
            'order' => 'name',
            'num'   => '1000',
            'page'  => '1',
        ]);
        foreach ($res['list'] ?? [] as $item) {
            if (($item['path'] ?? null) === $remote) {
                return (int) $item['fs_id'];
            }
        }
        return null;
    }

    private function uploadPart(string $uploadId, string $remote, int $seq, string $chunkFile): void
    {
        $url = 'https://pcs.baidu.com/rest/2.0/pcs/superfile2?' . http_build_query([
            'method'   => 'upload',
            'app_id'   => self::APP_ID,
            'path'     => $remote,
            'uploadid' => $uploadId,
            'partseq'  => (string) $seq,
        ]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Cookie: ' . $this->cookie],
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            CURLOPT_POSTFIELDS     => ['file' => new CURLFile($chunkFile)],
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $json = is_string($body) ? json_decode($body, true) : null;
        if ($code !== 200 || !isset($json['md5'])) {
            throw new RuntimeException("TeraBox superfile2 bloc $seq, HTTP $code");
        }
    }

    /** Appel à l'API web TeraBox avec jsToken ; retourne le JSON décodé. */
    private function api(string $method, string $url, array $query, array $fields = []): array
    {
        $query += [
            'app_id'    => self::APP_ID,
            'web'       => '1',
            'channel'   => 'dubox',
            'clienttype' => '0',
            'jsToken'   => $this->jsToken(),
            'bdstoken'  => $this->bdstoken(),
        ];
        $full = $url . '?' . http_build_query($query);
        $ch = curl_init($full);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            // Délais stricts : un TeraBox qui ne répond pas ne doit pas
            // bloquer la génération d'une liste de lecture — l'appelant
            // retombe sur les adresses signées.
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER     => [
                'Cookie: ' . $this->cookie,
                'Referer: https://www.terabox.com/',
            ],
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $fields;
        }
        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $json = is_string($body) ? json_decode($body, true) : null;
        if (!is_array($json)) {
            throw new RuntimeException("TeraBox API illisible ($url, HTTP $code) — cookie expiré ?");
        }
        return $json;
    }

    /** jsToken et bdstoken sont publiés dans la page principale du compte. */
    private function loadTokens(): void
    {
        if ($this->jsToken !== null) {
            return;
        }
        $ch = curl_init('https://www.terabox.com/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => ['Cookie: ' . $this->cookie],
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ]);
        $html = curl_exec($ch);
        curl_close($ch);
        if (!is_string($html) || !preg_match('/"jsToken":"?([a-f0-9]+)"?/i', $html, $m)) {
            throw new RuntimeException('TeraBox : jsToken introuvable — cookie invalide ou contrôle anti-robot.');
        }
        $this->jsToken = $m[1];
        $this->bdstoken = preg_match('/"bdstoken":"([a-f0-9]+)"/i', $html, $b) ? $b[1] : '';
    }

    private function jsToken(): string
    {
        $this->loadTokens();
        return (string) $this->jsToken;
    }

    private function bdstoken(): string
    {
        $this->loadTokens();
        return (string) $this->bdstoken;
    }
}

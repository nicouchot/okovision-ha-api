<?php

declare(strict_types=1);

/*
* Projet : Okovision - Supervision chaudiere OeKofen
* Version courante et vérification (lecture seule) des nouvelles versions.
*
* v2.7 : plus de téléchargement ni d'exécution de code distant (ancien AutoUpdate,
* supprimé) et plus d'envoi du token à un serveur tiers. La vérification interroge
* uniquement la dernière release publique du dépôt GitHub du projet ; la mise à jour
* se fait par « git pull » sur le serveur.
*/
class AdminUpdate extends connectDb
{
    private const RELEASE_API = 'https://api.github.com/repos/nicouchot/okovision-ha-api/releases/latest';

    public function __construct()
    {
        parent::__construct();
    }

    public function __destruct()
    {
        parent::__destruct();
    }

    public function getVersion(): void
    {
        $this->sendResponse(self::getCurrentVersion());
    }

    public static function getCurrentVersion(): string
    {
        return trim((string) file_get_contents('_include/version.json'));
    }

    public function checkUpdate(): void
    {
        $r       = ['newVersion' => false, 'information' => ''];
        $release = $this->fetchLatestRelease();

        if ($release === null) {
            $r['information'] = session::getInstance()->getLabel('lang.error.maj.information');
        } elseif (version_compare(ltrim((string) $release['tag_name'], 'vV'), self::getCurrentVersion(), '>')) {
            $r['newVersion'] = true;
            $r['list']       = [[
                'version'   => (string) $release['tag_name'],
                'date'      => substr((string) ($release['published_at'] ?? ''), 0, 10),
                'changelog' => (string) ($release['body'] ?? ''),
            ]];
        } else {
            $r['information'] = session::getInstance()->getLabel('lang.valid.maj.information');
        }

        $this->sendResponse($r);
    }

    /** Dernière release publiée (hors brouillons et préversions), ou null si indisponible. */
    private function fetchLatestRelease(): ?array
    {
        $curl = curl_init(self::RELEASE_API);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_USERAGENT      => 'Okovision',
            CURLOPT_HTTPHEADER     => ['Accept: application/vnd.github+json'],
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
        ]);
        $raw  = curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($raw === false || $code !== 200) {
            return null;
        }

        $data = json_decode((string) $raw, true);

        return (is_array($data) && isset($data['tag_name'])) ? $data : null;
    }
}

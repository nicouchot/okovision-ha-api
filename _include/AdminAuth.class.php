<?php

declare(strict_types=1);

/*
* Projet : Okovision - Supervision chaudiere OeKofen
* Gestion de l'authentification (login / logout / changement de mot de passe).
* Extrait de administration.class.php — Phase 5 sous-commit 2.
*
* v2.7 : mots de passe hachés (argon2id, sinon bcrypt) avec migration transparente
* des anciens sha1 à la première connexion réussie ; verrouillage temporaire après
* échecs répétés ; session régénérée à la connexion ; changement imposé tant que le
* mot de passe d'installation par défaut est en place.
*/
class AdminAuth extends connectDb
{
    /** Échecs tolérés par identifiant et adresse IP sur la fenêtre ci-dessous. */
    private const MAX_FAILURES = 5;
    /** Fenêtre de comptage et durée du verrouillage, en secondes (jamais définitif). */
    private const WINDOW = 900;
    private const MIN_PASSWORD_LENGTH = 8;
    /** Empreinte factice : mêmes délais pour un identifiant inconnu. */
    private const DUMMY_HASH = '$2y$12$fsirA9MX4PSwD2xLofvS3eKPe0BWxtQo1JhKaqst/6dGMvFpcBPo6';
    /** sha1 du mot de passe fourni par install/install.sql (public dans le dépôt). */
    private const DEFAULT_SHA1 = '97f108bdeaad841227830678c7ecec6dc541bab3';

    public function __construct()
    {
        parent::__construct();
    }

    public function __destruct()
    {
        parent::__destruct();
    }

    public static function hashPassword(string $pass): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;

        return password_hash($pass, $algo);
    }

    /**
     * Vérifie un mot de passe contre l'empreinte stockée (sha1 historique ou password_hash).
     * $legacy est mis à true quand l'empreinte doit être recalculée.
     */
    private function verify(string $pass, string $stored, bool &$legacy): bool
    {
        $legacy = false;

        if (preg_match('/^[0-9a-f]{40}$/D', $stored) === 1) {
            $legacy = true;

            return hash_equals($stored, sha1($pass));
        }

        if (!password_verify($pass, $stored)) {
            return false;
        }

        $algo   = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $legacy = password_needs_rehash($stored, $algo);

        return true;
    }

    private function clientIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    }

    /**
     * Nombre d'échecs récents pour cet identifiant depuis cette adresse.
     * Sans table de verrouillage (migrate_v3.php pas encore lancé), pas de verrouillage.
     */
    private function recentFailures(string $user, string $ip): int
    {
        try {
            $res = $this->prepare(
                'SELECT count(*) AS nb FROM oko_login_attempt WHERE user=? AND ip=? AND attempted_at > ?',
                [substr($user, 0, 64), $ip, time() - self::WINDOW]
            );

            return $res ? (int) $res->fetch_object()->nb : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function recordFailure(string $user, string $ip): void
    {
        try {
            $this->prepare('INSERT INTO oko_login_attempt (user, ip, attempted_at) VALUES (?,?,?)', [substr($user, 0, 64), $ip, time()]);
            $this->prepare('DELETE FROM oko_login_attempt WHERE attempted_at < ?', [time() - 86400]);
        } catch (\Throwable $e) {
            // table absente : pas de verrouillage
        }
    }

    private function clearFailures(string $user, string $ip): void
    {
        try {
            $this->prepare('DELETE FROM oko_login_attempt WHERE user=? AND ip=?', [substr($user, 0, 64), $ip]);
        } catch (\Throwable $e) {
        }
    }

    public function login(string $user, string $pass): void
    {
        $ip = $this->clientIp();

        if ($this->recentFailures($user, $ip) >= self::MAX_FAILURES) {
            $this->log->error('Class '.__CLASS__.' | '.__FUNCTION__.' | connexion verrouillée pour un identifiant depuis '.$ip);
            $this->sendResponse(['response' => false, 'locked' => true]);

            return;
        }

        $result = $this->prepare('SELECT id, type, pass FROM oko_user WHERE user=?', [$user]);
        $r      = ['response' => false];
        $ok     = false;
        $row    = $result ? $result->fetch_object() : null;

        if ($row) {
            $legacy = false;
            $ok     = $this->verify($pass, (string) $row->pass, $legacy);

            if ($ok && $legacy) {
                $this->prepare('UPDATE oko_user SET pass=? WHERE id=?', [self::hashPassword($pass), (int) $row->id]);
            }
        } else {
            // même coût de calcul qu'un identifiant valide, pour ne pas révéler son existence
            password_verify($pass, self::DUMMY_HASH);
        }

        if ($ok) {
            session_regenerate_id(true);
            $this->clearFailures($user, $ip);
            $r['response'] = true;
            session::getInstance()->setVar('typeUser', $row->type);
            session::getInstance()->setVar('logged', true);
            session::getInstance()->setVar('userId', $row->id);

            if (hash_equals(self::DEFAULT_SHA1, sha1($pass))) {
                session::getInstance()->setVar('mustChangePass', true);
                $r['mustChange'] = true;
            }
        } else {
            $this->recordFailure($user, $ip);
            $this->log->info('Class '.__CLASS__.' | '.__FUNCTION__.' | échec de connexion depuis '.$ip);
        }

        $this->sendResponse($r);
    }

    public function logout(): void
    {
        session::getInstance()->deleteVar('logged');
        session::getInstance()->deleteVar('typeUser');
        session::getInstance()->deleteVar('userId');
        session::getInstance()->deleteVar('mustChangePass');
        session_regenerate_id(true);
        $this->sendResponse(['response' => true]);
    }

    public function changePassword(string $pass): void
    {
        $userId = session::getInstance()->getVar('userId');

        if (mb_strlen($pass) < self::MIN_PASSWORD_LENGTH || hash_equals(self::DEFAULT_SHA1, sha1($pass))) {
            $this->sendResponse(['response' => false, 'reason' => 'weak']);

            return;
        }

        $ok = (bool) $this->prepare('UPDATE oko_user SET pass=? WHERE id=?', [self::hashPassword($pass), (int) $userId]);

        if ($ok) {
            session::getInstance()->deleteVar('mustChangePass');
        }

        $this->sendResponse(['response' => $ok]);
    }
}

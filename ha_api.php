<?php
/*
 * OkoVision – Home Assistant REST API
 *
 * Endpoint dédié à l'intégration Home Assistant (polling REST / HACS). Les calculs sont
 * dans _include/HaApi.class.php ; ce fichier ne fait qu'authentifier et router.
 *
 * Authentification : les 12 premiers caractères de TOKEN (même valeur que api.php),
 * de préférence dans l'en-tête  X-Okovision-Token.  Le paramètre ?token= (ou POST token)
 * reste accepté pendant la transition : il apparaît dans les journaux d'accès du serveur
 * et chaque usage est signalé dans le journal PHP.
 *
 * Actions :
 *   ?action=today                       synthèse d'hier (repli si absente) + silo, cendrier, maintenance
 *   ?action=daily&date=YYYY-MM-DD       résumé d'une journée
 *   ?action=monthly&month=MM&year=YYYY  tableau journalier du mois + totaux
 *   ?action=status                      silo, cendrier, maintenance
 *   ?action=live                        dernier instantané temps réel stocké en base
 */

include_once 'config.php';

// Réponses JSON pures : un avertissement PHP dans le corps casserait les clients.
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

/* ── Authentification ─────────────────────────────────────────────────────── */

function ha_is_valid(): bool
{
    $apiToken = substr(TOKEN, 0, 12);
    $provided = '';

    if (isset($_SERVER['HTTP_X_OKOVISION_TOKEN'])) {
        $provided = (string) $_SERVER['HTTP_X_OKOVISION_TOKEN'];
    } elseif (isset($_GET['token']) || isset($_POST['token'])) {
        $provided = (string) ($_GET['token'] ?? $_POST['token']);
        error_log('[okovision ha_api] jeton reçu dans l\'URL (déprécié) : utiliser l\'en-tête X-Okovision-Token');
    }

    return $provided !== '' && hash_equals($apiToken, $provided);
}

if (!ha_is_valid()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized', 'code' => 401]);
    exit;
}

/* ── Routing ──────────────────────────────────────────────────────────────── */

$action = isset($_GET['action']) ? trim($_GET['action']) : '';

if (empty($action)) {
    http_response_code(400);
    echo json_encode([
        'error'             => 'Missing action parameter',
        'available_actions' => ['today', 'daily', 'monthly', 'status', 'live'],
    ]);
    exit;
}

$ha = new HaApi();

switch ($action) {
    /* ── today ──────────────────────────────────────────────────────────── */
    // L'application ne connaît jamais les données du jour courant (import ~6h).
    // "today" retourne donc la synthèse d'hier avec fallback si absent.
    case 'today':
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $dayData   = $ha->getResumeDayWithFallback($yesterday);

        echo json_encode(array_merge($dayData, [
            'silo'        => $ha->getSiloData(),
            'ashtray'     => $ha->getAshtrayData(),
            'maintenance' => $ha->getMaintenanceData(),
        ]), JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);
        break;

    /* ── daily ───────────────────────────────────────────────────────────── */
    case 'daily':
        if (empty($_GET['date'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing date parameter (YYYY-MM-DD)']);
            exit;
        }

        $date = preg_replace('/[^0-9\-]/', '', $_GET['date']);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid date format, expected YYYY-MM-DD']);
            exit;
        }

        $today     = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        if ($date >= $yesterday) {
            // Aujourd'hui ou hier : fallback si synthèse absente
            $data = $ha->getResumeDayWithFallback($yesterday);
        } else {
            // Jour passé : données archivées uniquement
            $data = $ha->getResumeDay($date);
            if ($data === null) {
                http_response_code(404);
                echo json_encode(['error' => 'No data found for ' . $date]);
                exit;
            }
            $data['is_new'] = true;
        }

        echo json_encode($data, JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);
        break;

    /* ── monthly ─────────────────────────────────────────────────────────── */
    case 'monthly':
        $month = isset($_GET['month']) ? (int) $_GET['month'] : (int) date('m');
        $year  = isset($_GET['year'])  ? (int) $_GET['year']  : (int) date('Y');

        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid month or year']);
            exit;
        }

        echo json_encode($ha->getMonthData($month, $year), JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);
        break;

    /* ── status ──────────────────────────────────────────────────────────── */
    case 'status':
        echo json_encode([
            'silo'        => $ha->getSiloData(),
            'ashtray'     => $ha->getAshtrayData(),
            'maintenance' => $ha->getMaintenanceData(),
        ], JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);
        break;

    /* ── live ───────────────────────────────────────────────────────────── */
    case 'live':
        $snapshot = $ha->getLiveSnapshot();
        if ($snapshot === null) {
            http_response_code(404);
            echo json_encode(['error' => 'No live data available yet']);
            exit;
        }
        echo json_encode($snapshot, JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);
        break;

    default:
        http_response_code(400);
        echo json_encode([
            'error'             => 'Unknown action: ' . $action,
            'available_actions' => ['today', 'daily', 'monthly', 'status', 'live'],
        ]);
        break;
}

<?php
/**
 * src/Controllers/DownloadController.php
 * Controller for dispatching and managing downloadable files for consoles and games.
 */

declare(strict_types=1);

namespace Vault\Controllers;

use Vault\Repositories\DownloadRepository;
use Vault\Services\DownloadHelper;
use Vault\Services\Response;
use Vault\Auth\Auth;
use InvalidArgumentException;
use Throwable;

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

final class DownloadController
{
    private DownloadRepository $repo;
    private DownloadHelper $helper;

    public function __construct(?DownloadRepository $repo = null, ?DownloadHelper $helper = null)
    {
        $this->repo = $repo ?? new DownloadRepository();
        $this->helper = $helper ?? new DownloadHelper($this->repo);
    }

    /**
     * Frontend download trigger endpoint: /download/{id}
     * Automatically resolves provider (external or blackblaze), increments metrics,
     * and serves the file directly or returns JSON if requested.
     *
     * @param array<string, mixed> $request
     * @return never
     */
    public function download(array $request): void
    {
        $id = (int)($request['params']['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid file ID provided.', 400);
        }

        // Ensure user is authenticated to track downloads
        if (!Auth::check()) {
            Response::redirect('/login');
        }

        $playerId = Auth::id();
        $isStream = !empty($request['query']['stream']);
        $forceDirect = !empty($request['query']['direct']);

        try {
            $result = $this->helper->processDownload($id, $playerId, $isStream, $forceDirect);
            $record = $result['record'];
            $url    = $result['url'];
            $downloadMode = $this->helper->getDownloadMode();

            // Check if caller explicitly requested JSON response (e.g. AJAX / fetch)
            $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
            $wantsJson = (!empty($request['query']['json']) && $request['query']['json'] === '1')
                || str_contains($accept, 'application/json');

            if ($wantsJson) {
                Response::json([
                    'id'               => $record['id'],
                    'display_name'     => $record['display_name'],
                    'storage_provider' => $record['storage_provider'],
                    'download_mode'    => $downloadMode,
                    'url'              => $url,
                    'download_count'   => (int)$record['download_count'] + 1,
                ]);
            }

            // Resolve clean download filename with extension fallback from file_key_or_url
            $downloadFilename = trim((string)($record['display_name'] ?? ''));
            $fileKey = trim((string)($record['file_key_or_url'] ?? ''));
            if ($downloadFilename === '') {
                $downloadFilename = basename(parse_url($fileKey, PHP_URL_PATH) ?: 'download.bin');
            } elseif (!str_contains($downloadFilename, '.') && $fileKey !== '') {
                $ext = pathinfo(parse_url($fileKey, PHP_URL_PATH) ?: $fileKey, PATHINFO_EXTENSION);
                if ($ext !== '') {
                    $downloadFilename .= '.' . $ext;
                }
            }

            // Explicit ?stream=1 (e.g., external ROMs or forced direct stream in Web Player)
            if ($isStream) {
                $this->helper->streamFile($url, $downloadFilename);
                return;
            }

            // Backblaze downloads: handle 'cloudflare', 'cloudflare_fallback', and 'backblaze' modes
            if (($record['storage_provider'] ?? '') === 'blackblaze') {
                if (!$forceDirect && $downloadMode === 'cloudflare') {
                    $separator = str_contains($url, '?') ? '&' : '?';
                    $workerUrl = $url . $separator . 'dl=1&fn=' . rawurlencode($downloadFilename);
                    header('X-Vault-Route: cloudflare');
                    Response::redirect($workerUrl, 302);
                }

                if (!$forceDirect && $downloadMode === 'cloudflare_fallback') {
                    if ($this->helper->isCloudflareWorkerHealthy($url)) {
                        $separator = str_contains($url, '?') ? '&' : '?';
                        $workerUrl = $url . $separator . 'dl=1&fn=' . rawurlencode($downloadFilename);
                        header('X-Vault-Route: cloudflare');
                        Response::redirect($workerUrl, 302);
                    }
                    // Fallback to direct Backblaze stream when Worker is unavailable or over quota
                    header('X-Vault-Route: backblaze-fallback');
                    $url = $this->helper->resolveDownloadUrl($record, true);
                } else {
                    header('X-Vault-Route: backblaze-direct');
                }

                $this->helper->streamFile($url, $downloadFilename);
                return;
            }

            // Direct browser trigger for external URLs: redirect to download URL
            Response::redirect($url, 302);
        } catch (InvalidArgumentException $e) {
            Response::error($e->getMessage(), 404);
        } catch (Throwable $e) {
            Response::error('Download error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API download trigger endpoint: /api/download/{id}
     * Always returns JSON with the resolved download URL and file metadata.
     *
     * @param array<string, mixed> $request
     * @return never
     */
    public function apiDownload(array $request): void
    {
        $id = (int)($request['params']['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid file ID provided.', 400);
        }

        if (!Auth::check()) {
            Response::error('Unauthorized: Please log in to download files.', 401);
        }

        $playerId = Auth::id();
        $isStream = !empty($request['query']['stream']);
        $forceDirect = !empty($request['query']['direct']);

        try {
            $result = $this->helper->processDownload($id, $playerId, $isStream, $forceDirect);
            $record = $result['record'];
            $url    = $result['url'];

            // Check if client requested direct binary stream (e.g. web arcade player to avoid browser CORS)
            if ($isStream) {
                $this->helper->streamFile($url, $record['display_name']);
                return;
            }

            Response::json([
                'id'               => $record['id'],
                'display_name'     => $record['display_name'],
                'storage_provider' => $record['storage_provider'],
                'download_mode'    => $this->helper->getDownloadMode(),
                'url'              => $url,
                'download_count'   => (int)$record['download_count'] + 1,
            ]);
        } catch (InvalidArgumentException $e) {
            Response::error($e->getMessage(), 404);
        } catch (Throwable $e) {
            Response::error('Download error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Lists downloadable files for a specific console: /api/downloads/console/{id}
     *
     * @param array<string, mixed> $request
     * @return never
     */
    public function byConsole(array $request): void
    {
        $consoleId = (int)($request['params']['id'] ?? 0);
        if ($consoleId <= 0) {
            Response::error('Invalid console ID.', 400);
        }

        $files = $this->repo->getByConsoleId($consoleId);
        Response::json($files);
    }

    /**
     * Lists downloadable files for a specific game: /api/downloads/game/{id}
     *
     * @param array<string, mixed> $request
     * @return never
     */
    public function byGame(array $request): void
    {
        $gameId = (int)($request['params']['id'] ?? 0);
        if ($gameId <= 0) {
            Response::error('Invalid game ID.', 400);
        }

        $files = $this->repo->getByGameId($gameId);
        Response::json($files);
    }

    /**
     * Reports a broken link for a downloadable file: POST /api/download/{id}/report-broken
     *
     * @param array<string, mixed> $request
     * @return never
     */
    public function reportBroken(array $request): void
    {
        $body = $request['body'] ?? [];
        $fileId = (int)($request['params']['id'] ?? ($body['file_id'] ?? 0));
        if ($fileId <= 0) {
            Response::json(['success' => false, 'error' => 'Invalid file ID.'], 400);
        }

        $userId = Auth::id();
        $success = $this->repo->reportBrokenLink($fileId, $userId);

        if ($success) {
            Response::json(['success' => true, 'message' => 'Broken link report submitted. Thank you!']);
        } else {
            Response::json(['success' => false, 'error' => 'Downloadable file not found.'], 404);
        }
    }
}

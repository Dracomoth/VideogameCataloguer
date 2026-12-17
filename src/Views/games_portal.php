<?php
/**
 * src/Views/games_portal.php
 * Games Portal - Read-only discovery catalog for video game titles, boxart archives, and taxonomies.
 *
 * Variables provided by route / View::render():
 * @var string|null $pageTitle
 * @var string|null $activeNav
 * @var array<int, array<string, mixed>>|null $games
 * @var array<int, array<string, mixed>>|null $consoles
 * @var array<int, array<string, mixed>>|null $categories
 * @var array<int, array<string, mixed>>|null $subcategories
 * @var array<int, array<string, mixed>>|null $languages
 * @var int|null $initialGameId
 * @var array<string, mixed>|null $initialDetail
 * @var string|null $initialLetter
 */

declare(strict_types=1);

use Vault\Repositories\CategoryRepository;
use Vault\Repositories\ConsoleRepository;
use Vault\Repositories\GameRepository;
use Vault\Repositories\LanguageRepository;
use Vault\Repositories\SubcategoryRepository;
use Vault\Services\View;

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

$portalPlayerId = (int)(\Vault\Auth\Auth::id() ?? 1);
$canAccessPublishers = \Vault\Auth\Auth::canRead('publishers_portal');
$canAccessConsoles   = \Vault\Auth\Auth::canRead('consoles_portal');
$canWriteGames       = \Vault\Auth\Auth::canWrite('games_portal');
$canAccessPlayer     = \Vault\Auth\Auth::canRead('player');
$userUseAnalytics    = (new \Vault\Repositories\PlayerGameRepository())->isAnalyticsEnabled($portalPlayerId);

// 1. Ensure repository data is available self-contained
$gameRepo = new GameRepository();

if (!isset($consoles) || !is_array($consoles)) {
    $conRepo = new ConsoleRepository();
    $consoles = $conRepo->getAll();
}

if (!isset($categories) || !is_array($categories)) {
    $catRepo = new CategoryRepository();
    $categories = $catRepo->getAll();
}

if (!isset($subcategories) || !is_array($subcategories)) {
    $subcatRepo = new SubcategoryRepository();
    $subcategories = $subcatRepo->getAll();
}

if (!isset($languages) || !is_array($languages)) {
    $langRepo = new LanguageRepository();
    $languages = $langRepo->getAll();
}

// Initial detail resolution if deep-linked
$initialGId = (int)($_GET['id'] ?? ($_GET['game_id'] ?? ($initialGameId ?? 0)));
$initialDet = $initialDetail ?? null;
if ($initialGId > 0 && $initialDet === null) {
    $initialDet = $gameRepo->getGamePortalDetail($initialGId, $portalPlayerId);
}

// Initial URL filters
$initialLet = strtoupper(trim((string)($_GET['letter'] ?? ($initialLetter ?? ''))));

$initialCon = 0;
if (!empty($_GET['console_id']) && is_numeric($_GET['console_id'])) {
    $initialCon = (int)$_GET['console_id'];
} elseif (!empty($_GET['console'])) {
    if (is_numeric($_GET['console'])) {
        $initialCon = (int)$_GET['console'];
    } else {
        $conName = trim((string)$_GET['console']);
        foreach ($consoles as $c) {
            if (strcasecmp((string)($c['name'] ?? ''), $conName) === 0) {
                $initialCon = (int)$c['id'];
                break;
            }
        }
    }
}

$initialCat = 0;
if (!empty($_GET['category_id']) && is_numeric($_GET['category_id'])) {
    $initialCat = (int)$_GET['category_id'];
} elseif (!empty($_GET['category']) && is_numeric($_GET['category'])) {
    $initialCat = (int)$_GET['category'];
}

$initialSub = 0;
if (!empty($_GET['subcategory_id']) && is_numeric($_GET['subcategory_id'])) {
    $initialSub = (int)$_GET['subcategory_id'];
} elseif (!empty($_GET['subcategory']) && is_numeric($_GET['subcategory'])) {
    $initialSub = (int)$_GET['subcategory'];
}

$initialLan = 0;
if (!empty($_GET['language_id']) && is_numeric($_GET['language_id'])) {
    $initialLan = (int)$_GET['language_id'];
} elseif (!empty($_GET['language'])) {
    if (is_numeric($_GET['language'])) {
        $initialLan = (int)$_GET['language'];
    } else {
        $lanName = trim((string)$_GET['language']);
        foreach ($languages as $l) {
            if (strcasecmp((string)($l['name'] ?? ''), $lanName) === 0) {
                $initialLan = (int)$l['id'];
                break;
            }
        }
    }
}

$initialQ = trim((string)($_GET['q'] ?? ($_GET['publisher'] ?? '')));
if ($initialQ === '' && !empty($_GET['publisher_id'])) {
    $targetPubId = (int)$_GET['publisher_id'];
    $pRepo = new \Vault\Repositories\PublisherRepository();
    $pObj = $pRepo->getById($targetPubId);
    if ($pObj && !empty($pObj['name'])) {
        $initialQ = (string)$pObj['name'];
    }
}

$initialOrd = strtolower(trim((string)($_GET['order'] ?? 'asc')));
$initialStatus = strtolower(trim((string)($_GET['status'] ?? ($_GET['collection'] ?? 'all'))));
$initialBacklog     = (!empty($_GET['in_backlog']) && (string)$_GET['in_backlog'] !== '0') || $initialStatus === 'backlog';
$initialDownloaded  = (!empty($_GET['downloaded']) && (string)$_GET['downloaded'] !== '0') || $initialStatus === 'downloaded';
$initialWebEmulated = (!empty($_GET['web_emulated']) && (string)$_GET['web_emulated'] !== '0') || $initialStatus === 'web_emulated';
$initialTranslation = !empty($_GET['translation']) && (string)$_GET['translation'] !== '0';

$initialPage = max(1, (int)($_GET['page'] ?? 1));
$initialLimit = (int)($_GET['limit'] ?? 24);
if (!in_array($initialLimit, [24, 48, 96], true)) {
    $initialLimit = 24;
}

$initialFilters = [
    'letter'         => $initialLet !== '' ? $initialLet : 'ALL',
    'q'              => $initialQ,
    'console_id'     => $initialCon,
    'category_id'    => $initialCat,
    'subcategory_id' => $initialSub,
    'language_id'    => $initialLan,
    'in_backlog'     => $initialBacklog,
    'downloaded'     => $initialDownloaded,
    'web_emulated'   => $initialWebEmulated,
    'translation'    => $initialTranslation,
];

$pagedResult = $gameRepo->getGamePortalPaginated(
    $portalPlayerId,
    $initialPage,
    $initialLimit,
    $initialFilters,
    $initialOrd !== 'desc'
);
$letterCounts = $gameRepo->getGamePortalLetterCounts($portalPlayerId, $initialFilters);

$safeGamesJson         = json_encode($pagedResult['data'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$safePaginationJson    = json_encode([
    'page'          => $pagedResult['page'],
    'limit'         => $pagedResult['limit'],
    'total'         => $pagedResult['total'],
    'total_pages'   => $pagedResult['total_pages'],
    'library_total' => $pagedResult['library_total'],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$safeLetterCountsJson  = json_encode($letterCounts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$safeConsolesJson      = json_encode($consoles, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$safeCategoriesJson    = json_encode($categories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$safeSubcategoriesJson = json_encode($subcategories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$safeLanguagesJson     = json_encode($languages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$safeInitialDetailJson = json_encode($initialDet, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>

<style>
/* --------------------------------------------------------------------------
   Games Portal Scoped Styles (Modern UI / UX Glassmorphic System)
   -------------------------------------------------------------------------- */
.game-portal-wrapper {
  max-width: 1440px;
  width: 100%;
  margin: 0 auto;
  padding: 16px 20px 48px;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
  gap: 16px;
  color: var(--text-main, #f8fafc);
  overflow-x: hidden;
}

/* Master Header */
.game-portal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  padding-bottom: 4px;
}
.game-portal-title {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -0.02em;
  color: #fff;
}
.game-portal-title span.icon {
  font-size: 24px;
  filter: drop-shadow(0 2px 8px rgba(56, 189, 248, 0.4));
}
.game-portal-subtitle {
  font-size: 13px;
  color: var(--text-muted, #94a3b8);
  font-weight: 400;
  margin-top: 2px;
}

/* 1. Filter Bar (Always visible in both List and Detail modes) */
.game-filter-bar {
  background: rgba(21, 29, 48, 0.85);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-lg, 10px);
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  transition: border-color var(--transition-fast);
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  overflow: hidden;
}
.game-filter-bar:focus-within {
  border-color: rgba(56, 189, 248, 0.4);
}
.game-filter-inputs {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  flex: 1 1 600px;
  min-width: 0;
  max-width: 100%;
}
.game-search-box {
  position: relative;
  flex: 1 1 220px;
  min-width: 180px;
  max-width: 320px;
}
.game-search-box input {
  width: 100%;
  height: 38px;
  background: var(--surface-alt, #0c121e);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-md, 6px);
  padding: 0 34px 0 36px;
  color: #fff;
  font-size: 13px;
  font-family: inherit;
  outline: none;
  transition: all var(--transition-fast);
  box-sizing: border-box;
}
.game-search-box input:focus {
  border-color: var(--border-focus, #38bdf8);
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
}
.game-search-box .search-icon {
  position: absolute;
  left: 11px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-dim, #64748b);
  pointer-events: none;
  font-size: 13px;
}
.game-search-box .clear-btn {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: var(--text-dim, #64748b);
  cursor: pointer;
  font-size: 13px;
  padding: 4px;
  line-height: 1;
  display: none;
}
.game-search-box .clear-btn:hover {
  color: #fff;
}

/* Dropdown Filters */
.game-select-filter {
  height: 38px;
  background: var(--surface-alt, #0c121e);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-md, 6px);
  color: var(--text-muted, #94a3b8);
  font-size: 12.5px;
  font-weight: 500;
  padding: 0 28px 0 12px;
  outline: none;
  cursor: pointer;
  appearance: none;
  -webkit-appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%2394a3b8' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 8px center;
  background-size: 16px 16px;
  transition: all var(--transition-fast);
  max-width: 200px;
}
.game-select-filter:hover {
  border-color: rgba(56, 189, 248, 0.4);
  color: #fff;
}
.game-select-filter:focus {
  border-color: var(--border-focus, #38bdf8);
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
  color: #fff;
}
.game-select-filter.active-filter {
  border-color: #38bdf8;
  color: #38bdf8;
  background-color: rgba(56, 189, 248, 0.08);
  font-weight: 600;
}

.btn-reset-filters {
  height: 38px;
  padding: 0 12px;
  background: rgba(239, 68, 68, 0.1);
  border: 1px solid rgba(239, 68, 68, 0.3);
  border-radius: var(--radius-md, 6px);
  color: #ef4444;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  display: none;
  align-items: center;
  gap: 5px;
  transition: all var(--transition-fast);
}
.btn-reset-filters:hover {
  background: #ef4444;
  color: #fff;
}

.filter-summary-stats {
  font-size: 12px;
  color: var(--text-muted, #94a3b8);
  white-space: normal;
  word-break: break-word;
}

/* 2. Sticky Horizontal Alphabet Pill Ray */
.game-sticky-ray-wrapper {
  position: sticky;
  top: 0;
  z-index: 45;
  width: 100%;
  max-width: 100%;
  margin: 0;
  padding: 8px 12px;
  box-sizing: border-box;
  background: rgba(11, 15, 25, 0.94);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-md, 8px);
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.45);
}
.game-alphabet-ray {
  display: flex;
  align-items: center;
  gap: 6px;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  overflow-x: auto;
  overflow-y: hidden;
  white-space: nowrap;
  scroll-behavior: smooth;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: thin;
  scrollbar-color: rgba(56, 189, 248, 0.3) transparent;
  padding: 4px 2px;
}
.game-alphabet-ray::-webkit-scrollbar {
  height: 4px;
}
.game-alphabet-ray::-webkit-scrollbar-thumb {
  background: rgba(56, 189, 248, 0.25);
  border-radius: 9999px;
}
.game-alphabet-pill {
  flex: 0 0 auto;
  height: 32px;
  min-width: 34px;
  padding: 0 10px;
  border-radius: var(--radius-pill, 9999px);
  border: 1px solid var(--border, #243049);
  background: var(--panel, #151d30);
  color: var(--text-muted, #94a3b8);
  font-size: 12px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  cursor: pointer;
  outline: none;
  transition: all var(--transition-fast);
  user-select: none;
}
.game-alphabet-pill:hover:not(.disabled) {
  background: var(--panel-hover, #1c273e);
  color: #fff;
  border-color: #38bdf8;
  transform: translateY(-1px);
}
.game-alphabet-pill.active {
  background: var(--accent, #0284c7);
  border-color: #38bdf8;
  color: #ffffff;
  box-shadow: 0 0 14px rgba(56, 189, 248, 0.45);
  transform: translateY(-1px);
}
.game-alphabet-pill.disabled {
  opacity: 0.35;
  cursor: default;
  border-color: rgba(255, 255, 255, 0.04);
}
.game-alphabet-pill.pill-all {
  min-width: 48px;
  font-weight: 700;
  letter-spacing: 0.03em;
}
.game-alphabet-pill.pill-num {
  min-width: 36px;
  font-family: var(--font-mono, monospace);
  font-weight: 700;
}

/* 3. Sub-header Navigation / Status Row */
.game-subnav-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 4px 2px;
  min-height: 42px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}
.game-status-line {
  font-size: 14px;
  font-weight: 500;
  color: var(--text-main, #f8fafc);
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.game-status-badge {
  color: #38bdf8;
  font-weight: 700;
}
.game-status-count {
  color: var(--text-muted, #94a3b8);
  font-weight: 400;
  font-size: 13px;
}

/* Breadcrumb in Detail Mode */
.game-breadcrumb {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 500;
  flex-wrap: wrap;
}
.breadcrumb-btn {
  background: none;
  border: none;
  color: #38bdf8;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  transition: color var(--transition-fast);
}
.breadcrumb-btn:hover {
  color: #7dd3fc;
  text-decoration: underline;
}
.breadcrumb-sep {
  color: var(--text-dim, #64748b);
  font-size: 13px;
}
.breadcrumb-current {
  color: #fff;
  font-weight: 700;
}

/* Action Controls (Sort / Back) */
.game-subnav-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}
.btn-sort-toggle {
  height: 34px;
  padding: 0 14px;
  background: var(--panel, #151d30);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-md, 6px);
  color: var(--text-muted, #94a3b8);
  font-size: 12px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  outline: none;
  transition: all var(--transition-fast);
  user-select: none;
}
.btn-sort-toggle:hover {
  background: var(--panel-hover, #1c273e);
  color: #fff;
  border-color: #38bdf8;
}
.btn-sort-toggle .sort-arrow {
  font-size: 12px;
  color: #38bdf8;
  display: inline-block;
  transition: transform 0.2s ease;
}
.btn-go-back {
  height: 34px;
  padding: 0 16px;
  background: rgba(56, 189, 248, 0.1);
  border: 1px solid rgba(56, 189, 248, 0.35);
  border-radius: var(--radius-md, 6px);
  color: #38bdf8;
  font-size: 12px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
  outline: none;
  transition: all var(--transition-fast);
}
.btn-go-back:hover {
  background: #0284c7;
  color: #fff;
  border-color: #0284c7;
  box-shadow: 0 2px 12px rgba(56, 189, 248, 0.3);
  transform: translateX(-2px);
}

/* 4. List Mode Cards Grid (Short Cards: Boxart + Name) */
.game-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
  gap: 16px;
  width: 100%;
}
.game-card {
  background: var(--panel, #151d30);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-lg, 10px);
  padding: 10px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 10px;
  cursor: pointer;
  position: relative;
  transition: all var(--transition-fast);
  box-shadow: var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.2));
  overflow: hidden;
  user-select: none;
}
.game-card:hover {
  background: var(--panel-hover, #1c273e);
  border-color: rgba(56, 189, 248, 0.5);
  transform: translateY(-3px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4), 0 0 12px rgba(56, 189, 248, 0.15);
}
.game-card-cover-slot {
  width: 100%;
  height: 200px;
  background: var(--surface-alt, #0c121e);
  border-radius: var(--radius-md, 6px);
  border: 1px solid rgba(255, 255, 255, 0.04);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 6px;
  box-sizing: border-box;
  overflow: hidden;
  position: relative;
}
.game-card-cover-img {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  border-radius: 8px;
  transition: transform var(--transition-fast);
  filter: drop-shadow(0 4px 10px rgba(0,0,0,0.45));
}
.game-card:hover .game-card-cover-img {
  transform: scale(1.04);
}
.game-card-cover-badges {
  position: absolute;
  bottom: 8px;
  left: 8px;
  z-index: 2;
  display: flex;
  align-items: center;
  gap: 4px;
  pointer-events: auto;
}
.game-card-mini-icon {
  width: 22px;
  height: 22px;
  border-radius: 6px;
  background: rgba(15, 23, 42, 0.78);
  border: 1px solid rgba(255, 255, 255, 0.14);
  backdrop-filter: blur(4px);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.4);
  transition: transform 0.15s ease, border-color 0.15s ease;
}
.game-card-mini-icon:hover {
  transform: scale(1.1);
  border-color: rgba(255, 255, 255, 0.35);
}
.game-card-mini-icon.icon-translated {
  color: #38bdf8;
}
.game-card-mini-icon.icon-not-backlog {
  color: #fbbf24;
}
.game-card-mini-icon.icon-not-emulated {
  color: #f87171;
}
.game-card-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
  width: 100%;
}
.game-card-title {
  font-size: 13px;
  font-weight: 600;
  color: #f8fafc;
  line-height: 1.35;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  text-overflow: ellipsis;
  min-height: 35px;
}
.game-card-submeta {
  font-size: 11px;
  color: var(--text-dim, #64748b);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Empty State */
.game-empty-state {
  grid-column: 1 / -1;
  background: var(--surface-alt, #0c121e);
  border: 1px dashed var(--border, #243049);
  border-radius: var(--radius-lg, 10px);
  padding: 48px 24px;
  text-align: center;
  color: var(--text-muted, #94a3b8);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}
.game-empty-state span.empty-icon {
  font-size: 42px;
  opacity: 0.6;
}

/* ==========================================================================
   5. Detail Mode Layout (Matching Console Portal Pattern)
   ========================================================================== */
.game-detail-view {
  display: flex;
  flex-direction: column;
  gap: 20px;
  animation: gameFadeIn 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes gameFadeIn {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: translateY(0); }
}

/* Main Detail Header Card */
.game-detail-header-card {
  background: var(--panel, #151d30);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-lg, 12px);
  padding: 24px;
  display: flex;
  flex-direction: column;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
}

/* Title Above Everything & Aligned to Left + Status Badge */
.game-detail-title-row {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 14px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.game-detail-name {
  font-size: 21px;
  font-weight: 600;
  color: #ffffff;
  letter-spacing: -0.015em;
  line-height: 1.25;
  margin: 0;
  text-align: left;
}

/* Status Badges (Backlog / Pending with proper colors) */
.badge-status {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 3px 10px;
  border-radius: var(--radius-pill, 9999px);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  line-height: 1.3;
}
.badge-collection-red {
  background: #2b1717;
  color: #f87171;
  border: 1.5px solid #dc2626;
  box-shadow: 0 0 6px rgba(220, 38, 38, 0.25);
}
.badge-collection-amber {
  background: #2c241c;
  color: #fbbf24;
  border: 1.5px solid #c4821a;
  box-shadow: 0 0 6px rgba(196, 130, 26, 0.25);
}
.badge-collection-green {
  background: #142a1e;
  color: #4ade80;
  border: 1.5px solid #16a34a;
  box-shadow: 0 0 6px rgba(22, 163, 74, 0.25);
}

/* Player Badges (Downloaded, Played, Won with star) */
.game-detail-badges-group {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.badge-player-downloaded {
  background: rgba(14, 165, 233, 0.15);
  color: #38bdf8;
  border: 1.5px solid #0284c7;
  box-shadow: 0 0 6px rgba(56, 189, 248, 0.25);
}
.badge-player-played {
  background: rgba(139, 92, 246, 0.15);
  color: #c084fc;
  border: 1.5px solid #8b5cf6;
  box-shadow: 0 0 6px rgba(139, 92, 246, 0.25);
}
.badge-player-won {
  background: rgba(234, 179, 8, 0.15);
  color: #facc15;
  border: 1.5px solid #eab308;
  box-shadow: 0 0 8px rgba(234, 179, 8, 0.3);
}
.badge-translation {
  background: rgba(20, 184, 166, 0.15);
  color: #2dd4bf;
  border: 1.5px solid #0d9488;
  box-shadow: 0 0 6px rgba(20, 184, 166, 0.25);
}

/* Play in Browser (RetroArch Arcade Button) */
.btn-arcade-play {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 18px;
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
  color: #ffffff !important;
  border: 1px solid rgba(56, 189, 248, 0.4);
  border-radius: var(--radius-md, 8px);
  font-size: 13px;
  font-weight: 600;
  text-decoration: none !important;
  cursor: pointer;
  box-shadow: 0 4px 14px rgba(2, 132, 199, 0.35);
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  margin-left: auto;
}
.btn-arcade-play:hover {
  background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
  box-shadow: 0 6px 22px rgba(14, 165, 233, 0.5);
  transform: translateY(-1px);
  border-color: rgba(56, 189, 248, 0.7);
}
.btn-arcade-play svg {
  transition: transform 0.2s ease;
  flex-shrink: 0;
}
.btn-arcade-play:hover svg {
  transform: scale(1.18);
}
@media (max-width: 640px) {
  .btn-arcade-play {
    margin-left: 0;
    width: 100%;
    justify-content: center;
  }
}

/* Player Collection Status & Downloads Indicators */
.status-in-collection {
  color: #4ade80;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.status-download-time {
  color: var(--text-muted, #94a3b8);
  font-size: 12px;
  font-weight: 400;
  margin-left: 6px;
}
.status-not-downloaded {
  color: var(--text-dim, #64748b);
  font-style: italic;
  font-size: 13px;
}

/* Your Progress Toggle Switch Controls */
.game-progress-toggles {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.progress-pill-toggle {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(12, 18, 30, 0.85);
  border: 1px solid var(--border, #243049);
  border-radius: 20px;
  padding: 4px 12px 4px 5px;
  cursor: pointer;
  user-select: none;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted, #94a3b8);
  transition: all var(--transition-fast, 0.2s ease);
}
.progress-pill-toggle:hover:not(.disabled) {
  border-color: rgba(56, 189, 248, 0.4);
  color: #f8fafc;
}
.progress-pill-toggle input[type="checkbox"] {
  position: absolute;
  opacity: 0;
  pointer-events: none;
  width: 0;
  height: 0;
}
.toggle-slider {
  width: 28px;
  height: 16px;
  background: #1e293b;
  border: 1px solid #334155;
  border-radius: 999px;
  position: relative;
  transition: background 0.2s ease, border-color 0.2s ease;
  flex-shrink: 0;
  pointer-events: none;
}
.toggle-slider::after {
  content: "";
  position: absolute;
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: #64748b;
  top: 1px;
  left: 1px;
  transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), background 0.2s ease;
}
.toggle-label-text {
  pointer-events: none;
}

/* Played Toggle Active State */
.progress-pill-toggle.is-active-played,
.progress-pill-toggle:has(input#chkDetailPlayed:checked),
#playedToggleLabel:has(input:checked) {
  background: rgba(139, 92, 246, 0.22) !important;
  border-color: rgba(139, 92, 246, 0.7) !important;
  color: #ddd6fe !important;
  box-shadow: 0 0 10px rgba(139, 92, 246, 0.25);
}
.progress-pill-toggle.is-active-played .toggle-slider,
.progress-pill-toggle:has(input#chkDetailPlayed:checked) .toggle-slider,
#playedToggleLabel input:checked ~ .toggle-slider {
  background: #8b5cf6 !important;
  border-color: #a78bfa !important;
}
.progress-pill-toggle.is-active-played .toggle-slider::after,
.progress-pill-toggle:has(input#chkDetailPlayed:checked) .toggle-slider::after,
#playedToggleLabel input:checked ~ .toggle-slider::after {
  transform: translateX(12px) !important;
  background: #ffffff !important;
}

/* Won Toggle Active State */
.progress-pill-toggle.is-active-won,
.progress-pill-toggle:has(input#chkDetailWon:checked),
#wonToggleLabel:has(input:checked) {
  background: rgba(234, 179, 8, 0.22) !important;
  border-color: rgba(234, 179, 8, 0.7) !important;
  color: #fef08a !important;
  box-shadow: 0 0 10px rgba(234, 179, 8, 0.25);
}
.progress-pill-toggle.is-active-won .toggle-slider,
.progress-pill-toggle:has(input#chkDetailWon:checked) .toggle-slider,
#wonToggleLabel input:checked ~ .toggle-slider {
  background: #eab308 !important;
  border-color: #facc15 !important;
}
.progress-pill-toggle.is-active-won .toggle-slider::after,
.progress-pill-toggle:has(input#chkDetailWon:checked) .toggle-slider::after,
#wonToggleLabel input:checked ~ .toggle-slider::after {
  transform: translateX(12px) !important;
  background: #ffffff !important;
}
.progress-pill-toggle.disabled {
  opacity: 0.4;
  cursor: not-allowed;
  border-style: dashed;
}
.progress-pill-toggle.disabled input {
  cursor: not-allowed;
}
.progress-hint-text {
  font-size: 11px;
  color: #f59e0b;
  font-style: italic;
}

/* Flow Content Area: Left Floated Images Box + Right Specs & Wrapping Description */
.game-detail-content-flow {
  display: block;
  position: relative;
  width: 100%;
}
.game-detail-content-flow::after {
  content: "";
  display: table;
  clear: both;
}

/* Left: Boxed Section with the two images, each in its proper imagebox */
.game-detail-images-box {
  float: left;
  width: 270px;
  min-width: 270px;
  max-width: 290px;
  margin: 0 28px 18px 0;
  background: var(--surface-alt, #0c121e);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-lg, 10px);
  padding: 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  box-sizing: border-box;
  box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.4);
}
@media (max-width: 768px) {
  .game-detail-images-box {
    float: none;
    width: 100%;
    max-width: 100%;
    min-width: auto;
    margin: 0 0 16px 0;
    flex-direction: row;
    flex-wrap: wrap;
    gap: 10px;
  }
  .game-boxart-imagebox {
    flex: 1 1 135px;
    height: 180px;
  }
  .game-screenshot-imagebox {
    flex: 1 1 135px;
    height: 180px;
  }
}
@media (max-width: 420px) {
  .game-detail-images-box {
    flex-direction: column;
  }
  .game-boxart-imagebox {
    height: 190px;
    width: 100%;
  }
  .game-screenshot-imagebox {
    height: 150px;
    width: 100%;
  }
}

.game-imagebox {
  background: rgba(15, 23, 42, 0.7);
  border: 1px solid rgba(51, 65, 85, 0.45);
  border-radius: var(--radius-md, 8px);
  display: flex;
  align-items: center;
  justify-content: center;
  box-sizing: border-box;
  overflow: hidden;
  position: relative;
  cursor: pointer;
  transition: border-color var(--transition-fast);
}
.game-imagebox:hover {
  border-color: rgba(56, 189, 248, 0.5);
}
.game-boxart-imagebox {
  height: 210px;
  padding: 10px;
}
.game-boxart-imagebox img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  border-radius: 8px;
  filter: drop-shadow(0 6px 16px rgba(0, 0, 0, 0.6));
  transition: transform 0.2s ease;
}
.game-boxart-imagebox:hover img {
  transform: scale(1.03);
}

.game-screenshot-imagebox {
  height: 160px;
  padding: 8px;
}
.game-screenshot-imagebox img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  border-radius: 8px;
  filter: drop-shadow(0 4px 12px rgba(0, 0, 0, 0.5));
  transition: transform 0.2s ease;
}
.game-screenshot-imagebox:hover img {
  transform: scale(1.03);
}

/* Right: Listed Details - NO BOXES, aligned directly next to images */
.game-detail-specs-list {
  display: block;
}
.game-detail-spec-row {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 0;
  margin-bottom: 14px;
  background: transparent !important;
  border: none !important;
}
.spec-label {
  font-size: 13.5px;
  font-weight: 400;
  text-transform: none;
  letter-spacing: normal;
  color: var(--text-dim, #94a3b8);
  min-width: 175px;
  flex-shrink: 0;
}
.spec-value {
  font-size: 14px;
  font-weight: 500;
  color: #f1f5f9;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}
.game-portal-link {
  color: #38bdf8;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-weight: 500;
  transition: color var(--transition-fast);
}
.game-portal-link:hover {
  color: #7dd3fc;
  text-decoration: underline;
}
.game-portal-link.no-link {
  color: var(--text-primary, #f1f5f9) !important;
  text-decoration: none !important;
  cursor: default !important;
  pointer-events: none !important;
}
.game-portal-link.no-link:hover {
  color: var(--text-primary, #f1f5f9) !important;
  text-decoration: none !important;
}

/* Tags in Badge Form */
.game-tags-container {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
}
.game-tag-badge {
  display: inline-flex;
  align-items: center;
  padding: 3px 9px;
  border-radius: var(--radius-pill, 9999px);
  font-size: 11px;
  font-weight: 600;
  background: rgba(56, 189, 248, 0.1);
  color: #7dd3fc;
  border: 1px solid rgba(56, 189, 248, 0.25);
  letter-spacing: 0.01em;
}

/* Description: Under the tags, justified, arranged around images if needed */
.game-detail-desc-block {
  margin-top: 18px;
}
.game-detail-desc-label {
  display: none;
}
.game-detail-desc-text {
  font-size: 14px;
  line-height: 1.7;
  color: #cbd5e1;
  text-align: justify;
  text-justify: inter-word;
  word-break: break-word;
  white-space: normal;
  margin: 0;
}
.game-detail-desc-text p {
  margin: 0 0 10px 0;
}
.game-detail-desc-text p:last-child {
  margin-bottom: 0;
}
.game-detail-desc-text ul,
.game-detail-desc-text ol {
  margin: 8px 0 12px 22px;
  padding: 0;
}
.game-detail-desc-text li {
  margin-bottom: 4px;
}
.game-detail-desc-text h1,
.game-detail-desc-text h2,
.game-detail-desc-text h3,
.game-detail-desc-text h4,
.game-detail-desc-text h5,
.game-detail-desc-text h6 {
  color: #f8fafc;
  margin: 14px 0 6px 0;
  font-weight: 700;
  line-height: 1.3;
}
.game-detail-desc-text h1 { font-size: 18px; }
.game-detail-desc-text h2 { font-size: 16px; }
.game-detail-desc-text h3 { font-size: 15px; }
.game-detail-desc-text h4 { font-size: 14px; }
.game-detail-desc-text blockquote {
  border-left: 3px solid #38bdf8;
  margin: 10px 0;
  padding: 6px 12px;
  color: #94a3b8;
  background: rgba(56, 189, 248, 0.06);
  border-radius: 0 4px 4px 0;
}
.game-detail-desc-text code {
  background: rgba(255, 255, 255, 0.08);
  padding: 2px 6px;
  border-radius: 4px;
  font-family: var(--font-mono, monospace);
  font-size: 0.9em;
  color: #38bdf8;
}
.game-detail-desc-text a {
  color: #38bdf8;
  text-decoration: underline;
}
.game-detail-desc-text a:hover {
  color: #7dd3fc;
}
.game-detail-desc-text hr {
  border: none;
  border-top: 1px solid rgba(255, 255, 255, 0.12);
  margin: 14px 0;
}
.game-detail-desc-empty {
  font-size: 13px;
  color: var(--text-dim, #64748b);
  font-style: italic;
  margin: 0;
}

/* ==========================================================================
   2. Structured Section Panels: BIOS & Downloadable Files (Console Portal Style)
   ========================================================================== */
.game-section-panel {
  background: var(--panel, #151d30);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-lg, 12px);
  padding: 20px 24px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
}
.game-panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
  padding-bottom: 12px;
  border-bottom: 1px solid rgba(51, 65, 85, 0.5);
}
.game-panel-title-group {
  display: flex;
  align-items: center;
  gap: 10px;
}
.game-panel-icon {
  color: #38bdf8;
  font-size: 18px;
  flex-shrink: 0;
}
.game-panel-title {
  font-size: 16px;
  font-weight: 700;
  color: #f8fafc;
  letter-spacing: -0.01em;
  margin: 0;
}
.game-panel-badge {
  font-size: 11px;
  font-weight: 600;
  color: var(--text-dim, #94a3b8);
  background: rgba(30, 41, 59, 0.6);
  padding: 3px 8px;
  border-radius: var(--radius-pill, 9999px);
  border: 1px solid rgba(51, 65, 85, 0.5);
}

/* Compact Structured Files Table View */
.game-files-table-wrapper {
  overflow-x: auto;
  border-radius: var(--radius-md, 8px);
  border: 1px solid rgba(51, 65, 85, 0.4);
  background: var(--surface-alt, #0c121e);
}
.game-files-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 13px;
}
.game-files-table th {
  padding: 10px 14px;
  font-size: 12px;
  font-weight: 500;
  text-transform: none;
  letter-spacing: normal;
  color: var(--text-dim, #94a3b8);
  background: rgba(15, 23, 42, 0.7);
  border-bottom: 1px solid rgba(51, 65, 85, 0.5);
}
.game-files-table td {
  padding: 11px 14px;
  border-bottom: 1px solid rgba(51, 65, 85, 0.3);
  color: #cbd5e1;
  vertical-align: middle;
}
.game-files-table tr:last-child td {
  border-bottom: none;
}
.game-files-table tr:hover td {
  background: rgba(30, 41, 59, 0.35);
}
.file-cell-main {
  display: flex;
  align-items: center;
  gap: 10px;
}
.file-svg-icon {
  color: #38bdf8;
  flex-shrink: 0;
}
.file-name-code {
  font-family: var(--font-mono, ui-monospace, monospace);
  font-weight: 600;
  color: #f8fafc;
  font-size: 13px;
}
.file-desc-text {
  font-size: 12px;
  color: #94a3b8;
}
.file-downloads-pill {
  font-size: 11.5px;
  color: #94a3b8;
  font-variant-numeric: tabular-nums;
}
.btn-file-download-action {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(56, 189, 248, 0.12);
  border: 1px solid rgba(56, 189, 248, 0.35);
  color: #38bdf8;
  padding: 5px 12px;
  border-radius: var(--radius-md, 6px);
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
  transition: all var(--transition-fast);
  white-space: nowrap;
}
.btn-file-download-action:hover {
  background: #0284c7;
  color: #fff;
  border-color: #0284c7;
  box-shadow: 0 2px 8px rgba(56, 189, 248, 0.3);
  transform: translateY(-1px);
}
.btn-file-download-action:active {
  transform: translateY(0);
}
.btn-file-play-action {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: rgba(16, 185, 129, 0.14);
  border: 1px solid rgba(16, 185, 129, 0.4);
  color: #34d399;
  padding: 5px 12px;
  border-radius: var(--radius-md, 6px);
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
  transition: all var(--transition-fast);
  white-space: nowrap;
}
.btn-file-play-action:hover {
  background: #059669;
  color: #fff;
  border-color: #10b981;
  box-shadow: 0 2px 8px rgba(16, 185, 129, 0.35);
  transform: translateY(-1px);
}
.btn-file-play-action:active {
  transform: translateY(0);
}

.file-action-group {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  justify-content: flex-end;
}
.btn-report-broken-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  padding: 0;
  background: transparent;
  border: 1px solid rgba(255, 255, 255, 0.12);
  color: #64748b;
  border-radius: var(--radius-md, 6px);
  cursor: pointer;
  transition: all var(--transition-fast, 0.15s ease);
  opacity: 0.65;
}
.btn-report-broken-action:hover {
  background: rgba(239, 68, 68, 0.15);
  border-color: rgba(239, 68, 68, 0.4);
  color: #f87171;
  opacity: 1;
  transform: translateY(-1px);
}
.btn-report-broken-action:active {
  transform: translateY(0);
}
.btn-report-broken-action.reported {
  background: rgba(239, 68, 68, 0.2);
  border-color: #ef4444;
  color: #f87171;
  opacity: 1;
  cursor: default;
  pointer-events: none;
}

/* ==========================================================================
   3. Dual Grids (Console Games & Similar Games)
   ========================================================================== */
.game-dual-grids-container {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  width: 100%;
}
@media (max-width: 980px) {
  .game-dual-grids-container {
    grid-template-columns: 1fr;
  }
}

.btn-panel-action {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: rgba(56, 189, 248, 0.1);
  border: 1px solid rgba(56, 189, 248, 0.3);
  color: #38bdf8;
  font-size: 12px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 6px;
  cursor: pointer;
  transition: all var(--transition-fast);
}
.btn-panel-action:hover {
  background: #0284c7;
  color: #fff;
  border-color: #0284c7;
}
.btn-panel-action .action-arrow {
  transition: transform var(--transition-fast);
}
.btn-panel-action:hover .action-arrow {
  transform: translateX(2px);
}

/* Showcase Subgrid for Cards */
.game-showcase-subgrid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(115px, 1fr));
  gap: 12px;
}
.game-mini-card {
  background: var(--surface-alt, #0c121e);
  border: 1px solid var(--border, #243049);
  border-radius: var(--radius-md, 8px);
  padding: 8px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 6px;
  cursor: pointer;
  transition: all var(--transition-fast);
  text-decoration: none;
}
.game-mini-card:hover {
  background: var(--panel-hover, #1c273e);
  border-color: #38bdf8;
  transform: translateY(-2px);
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.4);
}
.game-mini-thumb-slot {
  width: 100%;
  height: 120px;
  background: rgba(15, 23, 42, 0.6);
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 4px;
  box-sizing: border-box;
  overflow: hidden;
}
.game-mini-thumb-img {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  border-radius: 6px;
  transition: transform var(--transition-fast);
  filter: drop-shadow(0 2px 6px rgba(0,0,0,0.5));
}
.game-mini-card:hover .game-mini-thumb-img {
  transform: scale(1.05);
}
.game-mini-title {
  font-size: 11px;
  font-weight: 600;
  color: #f8fafc;
  line-height: 1.3;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  text-overflow: ellipsis;
  min-height: 28px;
}

/* Loading Overlay */
.game-loading-overlay {
  display: none;
  align-items: center;
  justify-content: center;
  padding: 48px 20px;
  color: #38bdf8;
  font-size: 14px;
  font-weight: 600;
  gap: 10px;
}
.game-spinner {
  width: 24px;
  height: 24px;
  border: 3px solid rgba(56, 189, 248, 0.2);
  border-top-color: #38bdf8;
  border-radius: 50%;
  animation: gameSpin 0.8s linear infinite;
}
@keyframes gameSpin {
  to { transform: rotate(360deg); }
}

/* Lightbox Modal */
.game-lightbox-modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(4, 6, 12, 0.9);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  z-index: 9999;
  align-items: center;
  justify-content: center;
  padding: 24px;
  box-sizing: border-box;
  cursor: zoom-out;
}
.game-lightbox-content {
  position: relative;
  max-width: 90vw;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  cursor: default;
}
.game-lightbox-img {
  max-width: 100%;
  max-height: 82vh;
  object-fit: contain;
  border-radius: 8px;
  box-shadow: 0 12px 48px rgba(0, 0, 0, 0.8), 0 0 24px rgba(56, 189, 248, 0.2);
}
.game-lightbox-caption {
  margin-top: 10px;
  color: #e2e8f0;
  font-size: 14px;
  font-weight: 600;
  text-align: center;
}
.game-lightbox-close {
  position: absolute;
  top: -14px;
  right: -14px;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: #0f172a;
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: #fff;
  font-size: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
}
.game-lightbox-close:hover {
  background: #ef4444;
  border-color: #ef4444;
}

/* Mobile responsive adjustments */
@media (max-width: 768px) {
  .game-portal-wrapper {
    padding: 12px 10px 40px;
    gap: 12px;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    overflow-x: hidden;
  }
  .game-portal-title {
    font-size: 20px;
  }
  .game-portal-subtitle {
    font-size: 12px;
  }
  .game-filter-bar {
    padding: 12px;
  }
  .game-filter-inputs {
    flex-direction: column;
    align-items: stretch;
    width: 100%;
    gap: 8px;
    flex: 1 1 100%;
  }
  .game-search-box {
    min-width: 100%;
    max-width: 100%;
    width: 100%;
    flex: 1 1 auto;
  }
  .game-select-filter {
    min-width: 100%;
    max-width: 100%;
    width: 100%;
    flex: 1 1 auto;
    height: 40px;
    font-size: 13px;
  }
  .btn-reset-filters {
    width: 100%;
    justify-content: center;
    height: 38px;
  }
  .filter-summary-stats {
    width: 100%;
    text-align: right;
    font-size: 11.5px;
  }
  .game-sticky-ray-wrapper {
    margin: 0;
    padding: 6px 10px;
    width: 100%;
    max-width: 100%;
  }
  .game-alphabet-pill {
    height: 30px;
    min-width: 32px;
    padding: 0 8px;
    font-size: 12px;
  }
  .game-subnav-row {
    flex-wrap: wrap;
    gap: 8px;
    min-height: auto;
    padding: 6px 0;
  }
  .game-status-line {
    font-size: 13px;
  }
  .game-breadcrumb {
    font-size: 13px;
    gap: 6px;
  }
  .game-cards-grid {
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 10px;
  }
  .game-card-cover-slot {
    height: 160px;
  }
  .game-card-title {
    font-size: 12px;
    min-height: 32px;
  }
  .game-detail-header-card {
    padding: 16px 14px;
  }
  .game-detail-title-row {
    gap: 10px;
    margin-bottom: 14px;
    justify-content: flex-start;
  }
  .game-detail-name {
    font-size: 19px;
  }
  .game-detail-spec-row {
    flex-direction: column;
    align-items: flex-start;
    gap: 3px;
    margin-bottom: 12px;
  }
  .game-detail-spec-row .spec-label {
    min-width: unset;
    font-size: 12px;
  }
  .game-detail-spec-row .spec-value {
    font-size: 13.5px;
  }
  .game-detail-desc-block {
    margin-top: 14px;
  }
  .game-section-panel {
    padding: 16px 14px;
  }
  .game-files-table th, 
  .game-files-table td {
    padding: 8px 10px;
    font-size: 12px;
  }
  .game-showcase-subgrid {
    grid-template-columns: repeat(auto-fill, minmax(95px, 1fr));
    gap: 8px;
  }
  .game-mini-thumb-slot {
    height: 100px;
  }
  .game-lightbox-close {
    top: 12px;
    right: 12px;
    position: fixed;
    width: 36px;
    height: 36px;
  }
}

/* --------------------------------------------------------------------------
   Games Portal Bottom Pagination Bar (PC & Mobile Responsive)
   -------------------------------------------------------------------------- */
.gp-pagination-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: 20px;
  padding: 12px 16px;
  background: var(--portal-surface, rgba(15, 23, 42, 0.72));
  border: 1px solid var(--portal-border, rgba(148, 163, 184, 0.16));
  border-radius: 12px;
  backdrop-filter: blur(12px);
  font-size: 13px;
  color: var(--portal-text-muted, #94a3b8);
}
.gp-pagination-info {
  font-weight: 500;
  color: var(--portal-text, #e2e8f0);
  white-space: nowrap;
}
.gp-pagination-controls {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}
.gp-page-size-wrap,
.gp-page-jump-wrap {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.gp-page-size-select {
  height: 32px;
  padding: 0 8px;
  border-radius: 8px;
  border: 1px solid var(--portal-border, rgba(148, 163, 184, 0.22));
  background: rgba(15, 23, 42, 0.85);
  color: #e2e8f0;
  font-size: 12.5px;
  cursor: pointer;
}
.gp-nav-buttons {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.gp-page-btn {
  height: 32px;
  min-width: 32px;
  padding: 0 10px;
  border-radius: 8px;
  border: 1px solid var(--portal-border, rgba(148, 163, 184, 0.22));
  background: rgba(30, 41, 59, 0.7);
  color: #e2e8f0;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: background 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
}
.gp-page-btn:hover:not(:disabled) {
  background: rgba(56, 189, 248, 0.18);
  border-color: rgba(56, 189, 248, 0.55);
  color: #fff;
}
.gp-page-btn:disabled {
  opacity: 0.38;
  cursor: not-allowed;
}
.gp-page-indicator {
  padding: 0 8px;
  font-size: 12.5px;
  font-weight: 600;
  color: #e2e8f0;
  white-space: nowrap;
}
.gp-page-jump-input {
  width: 56px;
  height: 32px;
  padding: 0 8px;
  border-radius: 8px;
  border: 1px solid var(--portal-border, rgba(148, 163, 184, 0.22));
  background: rgba(15, 23, 42, 0.85);
  color: #e2e8f0;
  font-size: 12.5px;
  text-align: center;
}
.gp-page-jump-input:focus {
  outline: none;
  border-color: rgba(56, 189, 248, 0.65);
}

@media (max-width: 768px) {
  .gp-pagination-bar {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
    padding: 12px;
  }
  .gp-pagination-info {
    text-align: center;
    font-size: 12.5px;
  }
  .gp-pagination-controls {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  .gp-nav-buttons {
    display: grid;
    grid-template-columns: 40px 1fr auto 1fr 40px;
    gap: 6px;
    width: 100%;
  }
  .gp-page-btn {
    height: 38px;
    font-size: 13px;
  }
  .gp-page-indicator {
    text-align: center;
    padding: 0 6px;
    font-size: 12.5px;
  }
  .gp-page-size-wrap,
  .gp-page-jump-wrap {
    justify-content: space-between;
    width: 100%;
  }
  .gp-page-size-select,
  .gp-page-jump-input {
    height: 36px;
  }
  .gp-page-jump-input {
    flex: 1 1 auto;
    max-width: 90px;
  }
}

.gp-grid-stage {
  position: relative;
  min-height: 220px;
}

.gp-grid-loader {
  position: absolute;
  inset: 0;
  z-index: 15;
  display: none;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  background: rgba(15, 23, 42, 0.68);
  backdrop-filter: blur(2px);
  border-radius: 12px;
  color: #e2e8f0;
  font-size: 13px;
  font-weight: 500;
  pointer-events: all;
}

.gp-grid-loader.is-active {
  display: flex;
}

/* --------------------------------------------------------------------------
   Collapsible Advanced Filters Panel
   -------------------------------------------------------------------------- */
.game-advanced-filters-wrap {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.game-advanced-filters-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.btn-advanced-filters-toggle {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 5px 12px;
  border-radius: 999px;
  border: 1px solid rgba(148, 163, 184, 0.22);
  background: rgba(15, 23, 42, 0.55);
  color: #cbd5e1;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.btn-advanced-filters-toggle:hover {
  background: rgba(30, 41, 59, 0.85);
  border-color: rgba(56, 189, 248, 0.45);
  color: #fff;
}
.btn-advanced-filters-toggle.has-active {
  border-color: rgba(56, 189, 248, 0.55);
  color: #7dd3fc;
}
.adv-toggle-chevron {
  display: inline-block;
  font-size: 10px;
  transition: transform 0.18s ease;
}
.btn-advanced-filters-toggle[aria-expanded="true"] .adv-toggle-chevron {
  transform: rotate(180deg);
}
.game-advanced-filters-badge {
  display: none;
  align-items: center;
  justify-content: center;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  background: rgba(56, 189, 248, 0.22);
  border: 1px solid rgba(56, 189, 248, 0.5);
  color: #38bdf8;
  font-size: 11px;
  font-weight: 700;
}
.game-advanced-filters-panel {
  display: none;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid rgba(148, 163, 184, 0.16);
  background: rgba(15, 23, 42, 0.5);
}
.game-advanced-filters-panel.is-open {
  display: flex;
}
.game-adv-checkbox-pill {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 6px 12px;
  border-radius: 999px;
  border: 1px solid rgba(148, 163, 184, 0.22);
  background: rgba(30, 41, 59, 0.55);
  color: #cbd5e1;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  user-select: none;
  transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.game-adv-checkbox-pill:hover {
  border-color: rgba(56, 189, 248, 0.45);
  color: #fff;
}
.game-adv-checkbox-pill:has(input:checked) {
  background: rgba(56, 189, 248, 0.16);
  border-color: rgba(56, 189, 248, 0.55);
  color: #e0f2fe;
}
.game-adv-checkbox-pill input[type="checkbox"] {
  accent-color: #38bdf8;
  width: 15px;
  height: 15px;
  margin: 0;
  cursor: pointer;
}
</style>

<div class="game-portal-wrapper">
  <!-- Top Portal Header -->
  <header class="game-portal-header">
    <div>
      <div class="game-portal-title">
        <span class="icon">🕹️</span>
        <span>Games Portal</span>
      </div>
      <div class="game-portal-subtitle">Explore the complete video game library, box art archives, and platform catalog</div>
    </div>
  </header>

  <!-- 1. Filter Bar (Always visible in both List and Detail modes) -->
  <section class="game-filter-bar" aria-label="Game Catalog Filters">
    <div class="game-filter-inputs">
      <!-- Search Input -->
      <div class="game-search-box">
        <span class="search-icon">🔍</span>
        <input 
          type="text" 
          id="gameSearchInput" 
          placeholder="Filter games by title or keywords..." 
          autocomplete="off"
          spellcheck="false"
          value="<?= View::e($initialQ) ?>"
        >
        <button type="button" id="gameClearSearchBtn" class="clear-btn" title="Clear filter">✕</button>
      </div>

      <!-- Console Filter -->
      <select id="gameConsoleFilter" class="game-select-filter" aria-label="Filter by Console">
        <option value="0">All Consoles</option>
        <?php foreach ($consoles as $con): ?>
          <option value="<?= (int)$con['id'] ?>" <?= $initialCon === (int)$con['id'] ? 'selected' : '' ?>>
            <?= View::e($con['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <!-- Category Filter -->
      <select id="gameCategoryFilter" class="game-select-filter" aria-label="Filter by Category">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $initialCat === (int)$cat['id'] ? 'selected' : '' ?>>
            <?= View::e($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <!-- Subcategory Filter -->
      <select id="gameSubcategoryFilter" class="game-select-filter" aria-label="Filter by Subcategory">
        <option value="0">All Subcategories</option>
        <?php foreach ($subcategories as $sub): ?>
          <option 
            value="<?= (int)$sub['id'] ?>" 
            data-category="<?= (int)$sub['category_id'] ?>"
            <?= $initialSub === (int)$sub['id'] ? 'selected' : '' ?>
          >
            <?= View::e($sub['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <!-- Language Filter -->
      <select id="gameLanguageFilter" class="game-select-filter" aria-label="Filter by Language">
        <option value="0">All Languages</option>
        <?php foreach ($languages as $lang): ?>
          <option value="<?= (int)$lang['id'] ?>" <?= $initialLan === (int)$lang['id'] ? 'selected' : '' ?>>
            <?= View::e($lang['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <!-- Reset Filters Button (shown next to Languages when any filter is active) -->
      <button type="button" id="btnResetFilters" class="btn-reset-filters" title="Reset all filters">
        <span>✕</span>
        <span>Clear Filters</span>
      </button>
    </div>

    <!-- Collapsible Advanced Filters (collapsed by default) -->
    <div class="game-advanced-filters-wrap">
      <div class="game-advanced-filters-header">
        <button
          type="button"
          id="btnToggleAdvancedFilters"
          class="btn-advanced-filters-toggle"
          aria-expanded="false"
          aria-controls="gameAdvancedFiltersPanel"
        >
          <span class="adv-toggle-chevron">▾</span>
          <span>Advanced Filters</span>
          <span id="gameAdvancedFiltersBadge" class="game-advanced-filters-badge">0</span>
        </button>

        <!-- Summary Stats -->
        <div class="filter-summary-stats" id="gameFilterStatsText">
          Loading games library...
        </div>
      </div>

      <div id="gameAdvancedFiltersPanel" class="game-advanced-filters-panel" role="region" aria-label="Advanced Filters">
        <label class="game-adv-checkbox-pill" for="chkFilterBacklog">
          <input type="checkbox" id="chkFilterBacklog" <?= $initialBacklog ? 'checked' : '' ?>>
          <span>In Backlog</span>
        </label>
        <label class="game-adv-checkbox-pill" for="chkFilterDownloaded">
          <input type="checkbox" id="chkFilterDownloaded" <?= $initialDownloaded ? 'checked' : '' ?>>
          <span>Downloaded</span>
        </label>
        <label class="game-adv-checkbox-pill" for="chkFilterWebEmulated">
          <input type="checkbox" id="chkFilterWebEmulated" <?= $initialWebEmulated ? 'checked' : '' ?>>
          <span>Web Emulated</span>
        </label>
        <label class="game-adv-checkbox-pill" for="chkFilterTranslation">
          <input type="checkbox" id="chkFilterTranslation" <?= $initialTranslation ? 'checked' : '' ?>>
          <span>Translation</span>
        </label>
      </div>
    </div>
  </section>

  <!-- 2. Always Visible Sticky Horizontal Alphabet Pill Ray -->
  <nav class="game-sticky-ray-wrapper" aria-label="Alphabetical Index">
    <div class="game-alphabet-ray" id="gameAlphabetPillRay">
      <!-- Filled dynamically by JavaScript -->
    </div>
  </nav>

  <!-- 3. Sub-header Navigation / Status Row -->
  <div class="game-subnav-row" id="gameSubnavRow">
    <!-- Left: Status Line (List Mode) OR Breadcrumb (Detail Mode) -->
    <div id="gameSubnavLeft">
      <div class="game-status-line" id="gameListStatusLine">
        <span>Showing:</span>
        <span class="game-status-badge" id="gameSelectedLetterLabel">All Games</span>
        <span class="game-status-count" id="gameGamesCountLabel">(0 games)</span>
      </div>
      <nav class="game-breadcrumb" id="gameDetailBreadcrumb" style="display: none;" aria-label="Breadcrumb">
        <button type="button" class="breadcrumb-btn" id="breadcrumbLetterBtn">All</button>
        <span class="breadcrumb-sep">›</span>
        <span class="breadcrumb-current" id="breadcrumbGameTitle">Game Detail</span>
      </nav>
    </div>

    <!-- Right: Sort Order Button (List Mode) OR Go Back Button (Detail Mode) -->
    <div class="game-subnav-actions" id="gameSubnavRight">
      <button type="button" class="btn-sort-toggle" id="gameSortOrderToggleBtn" title="Toggle alphabetical sort order">
        <span>Sort:</span>
        <span id="gameSortDirectionLabel"><?= $initialOrd === 'desc' ? 'Z → A' : 'A → Z' ?></span>
        <span class="sort-arrow" id="gameSortArrowIcon"><?= $initialOrd === 'desc' ? '▼' : '▲' ?></span>
      </button>
      <button type="button" class="btn-go-back" id="gameBtnGoBack" style="display: none;" title="Return to games catalog">
        <span>←</span>
        <span>Back to List</span>
      </button>
    </div>
  </div>

  <!-- Loading Indicator -->
  <div class="game-loading-overlay" id="gameLoadingOverlay">
    <div class="game-spinner"></div>
    <span>Loading game details...</span>
  </div>

  <!-- 4. Mode 1: List Mode (Cards Grid) -->
  <section id="gameListContainer" aria-label="Games Catalog">
    <div class="gp-grid-stage">
      <div id="gpGridLoader" class="gp-grid-loader is-active" aria-live="polite" aria-busy="true">
        <div class="game-spinner"></div>
        <span>Loading games...</span>
      </div>
      <div class="game-cards-grid" id="gamesCardsGrid">
        <!-- Cards rendered dynamically -->
      </div>
    </div>
    <div id="gpPaginationBar" class="gp-pagination-bar" style="display: none;" aria-label="Games pagination">
      <div class="gp-pagination-info" id="gpPaginationInfo">Showing 0 to 0 of 0 games</div>
      <div class="gp-pagination-controls">
        <label class="gp-page-size-wrap">
          <span>Per page:</span>
          <select id="gpPageSizeSelect" class="gp-page-size-select" aria-label="Games per page">
            <option value="24" selected>24</option>
            <option value="48">48</option>
            <option value="96">96</option>
          </select>
        </label>
        <div class="gp-nav-buttons">
          <button type="button" id="gpFirstBtn" class="gp-page-btn" title="First Page" aria-label="First Page">«</button>
          <button type="button" id="gpPrevBtn" class="gp-page-btn" title="Previous Page" aria-label="Previous Page">‹ Prev</button>
          <span class="gp-page-indicator" id="gpPageIndicator">Page 1 of 1</span>
          <button type="button" id="gpNextBtn" class="gp-page-btn" title="Next Page" aria-label="Next Page">Next ›</button>
          <button type="button" id="gpLastBtn" class="gp-page-btn" title="Last Page" aria-label="Last Page">»</button>
        </div>
        <div class="gp-page-jump-wrap">
          <span>Jump:</span>
          <input type="number" id="gpJumpInput" class="gp-page-jump-input" min="1" value="1" aria-label="Jump to page">
          <button type="button" id="gpJumpBtn" class="gp-page-btn">Go</button>
        </div>
      </div>
    </div>
  </section>

  <!-- 5. Mode 2: Detail Mode -->
  <section id="gameDetailContainer" class="game-detail-view" style="display: none;" aria-label="Game Details">
    <!-- 1. Header Card (Title Row with Badge, Left Images Box, Right Specs & Wrapping Description) -->
    <div class="game-detail-header-card">
      <!-- Title Row: Title Above Everything, Aligned to the Left + Badges (Status, Downloaded, Played, Won) + Play Button -->
      <div class="game-detail-title-row">
        <h1 class="game-detail-name" id="detailGameTitle">Game Title</h1>
        <div class="game-detail-badges-group" id="detailBadgesGroup">
          <span class="badge-status badge-collection-green" id="detailGameStatusBadge">BACKLOG</span>
          <span class="badge-status badge-translation" id="detailTranslationBadge" style="display: none;">Translation</span>
          <span class="badge-status badge-player-downloaded" id="detailDownloadedBadge" style="display: none;">Downloaded</span>
          <span class="badge-status badge-player-played" id="detailPlayedBadge" style="display: none;">Played</span>
          <span class="badge-status badge-player-won" id="detailWonBadge" style="display: none;">★ Won</span>
        </div>
        <a href="#" target="_blank" rel="noopener noreferrer" class="btn-arcade-play" id="btnPlayGame" style="display: none;" title="Play Game in Browser (RetroArch Arcade)">
          <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16">
            <path d="M8 5v14l11-7z"/>
          </svg>
          <span>Play in Browser</span>
        </a>
      </div>

      <!-- Main Content Flow: Left Floated Images Box + Right Specs + Description wrapping around images if needed -->
      <div class="game-detail-content-flow">
        <!-- Left: Boxed Section with the two images, each in its proper imagebox -->
        <div class="game-detail-images-box">
          <!-- Imagebox 1: Box Art -->
          <div class="game-imagebox game-boxart-imagebox" id="detailBoxartBox" title="Click to view Box Art full size">
            <img id="detailBoxartImg" src="/images/support/no_cover.jpg" alt="Box Art">
          </div>
          <!-- Imagebox 2: Game Screenshot -->
          <div class="game-imagebox game-screenshot-imagebox" id="detailScreenshotBox" title="Click to view Screenshot full size">
            <img id="detailScreenshotImg" src="/images/support/no_screen.jpg" alt="Screenshot">
          </div>
        </div>

        <!-- Right: The details, listed + Description -->
        <div class="game-detail-specs-list">
          <!-- Maker / Publisher -->
          <div class="game-detail-spec-row">
            <span class="spec-label">Maker / Publisher</span>
            <span class="spec-value">
              <a href="#" class="game-portal-link" id="detailMakerLink" title="View in Publishers Portal">
                <span id="detailMakerValue">—</span>
                <svg viewBox="0 0 20 20" fill="currentColor" width="13" height="13">
                  <path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 001.06 0l7.22-7.22v5.69a.75.75 0 001.5 0v-7.5a.75.75 0 00-.75-.75h-7.5a.75.75 0 000 1.5h5.69l-7.22 7.22a.75.75 0 000 1.06z" clip-rule="evenodd"/>
                </svg>
              </a>
            </span>
          </div>

          <!-- Console -->
          <div class="game-detail-spec-row">
            <span class="spec-label">Console</span>
            <span class="spec-value">
              <a href="#" class="game-portal-link" id="detailConsoleLink" title="View in Consoles Portal">
                <span id="detailConsoleValue">—</span>
                <svg viewBox="0 0 20 20" fill="currentColor" width="13" height="13">
                  <path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 001.06 0l7.22-7.22v5.69a.75.75 0 001.5 0v-7.5a.75.75 0 00-.75-.75h-7.5a.75.75 0 000 1.5h5.69l-7.22 7.22a.75.75 0 000 1.06z" clip-rule="evenodd"/>
                </svg>
              </a>
            </span>
          </div>

          <!-- Original Name (from original_id when translated) -->
          <div class="game-detail-spec-row" id="detailOriginalNameRow" style="display: none;">
            <span class="spec-label">Original Name</span>
            <span class="spec-value">
              <a href="#" class="game-portal-link" id="detailOriginalNameLink" title="View Original Game">
                <span id="detailOriginalNameValue">—</span>
                <svg viewBox="0 0 20 20" fill="currentColor" width="13" height="13">
                  <path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 001.06 0l7.22-7.22v5.69a.75.75 0 001.5 0v-7.5a.75.75 0 00-.75-.75h-7.5a.75.75 0 000 1.5h5.69l-7.22 7.22a.75.75 0 000 1.06z" clip-rule="evenodd"/>
                </svg>
              </a>
            </span>
          </div>

          <!-- Year -->
          <div class="game-detail-spec-row">
            <span class="spec-label">Release Year</span>
            <span class="spec-value" id="detailYearValue">—</span>
          </div>

          <!-- Category • Subcategory -->
          <div class="game-detail-spec-row">
            <span class="spec-label">Category</span>
            <span class="spec-value" id="detailCategoryValue">—</span>
          </div>

          <!-- Language -->
          <div class="game-detail-spec-row">
            <span class="spec-label">Language</span>
            <span class="spec-value">
              <a href="#" class="game-portal-link" id="detailLanguageLink" title="Filter catalog by this language">
                <span id="detailLanguageValue">—</span>
              </a>
            </span>
          </div>

          <!-- Downloads: Global download count -->
          <div class="game-detail-spec-row">
            <span class="spec-label">Downloads</span>
            <span class="spec-value">
              <span id="detailDownloadsCount" style="font-weight: 700; color: #f1f5f9;">0</span>
              <span id="detailDownloadsText" style="color: #94a3b8; font-size: 0.85rem; margin-left: 4px;">total downloads</span>
            </span>
          </div>

          <!-- Player Collection Status -->
          <div class="game-detail-spec-row">
            <span class="spec-label">Collection Status</span>
            <span class="spec-value" id="detailPlayerCollectionStatus">
              <span class="status-not-downloaded">Not downloaded</span>
            </span>
          </div>

          <!-- Your Progress (Toggles for Played and Won) -->
          <div class="game-detail-spec-row game-detail-progress-row">
            <span class="spec-label">Your Progress</span>
            <span class="spec-value">
              <div class="game-progress-toggles">
                <label class="progress-pill-toggle disabled" id="playedToggleLabel" for="chkDetailPlayed" title="Mark game as played">
                  <input type="checkbox" id="chkDetailPlayed" disabled>
                  <span class="toggle-slider"></span>
                  <span class="toggle-label-text">Played</span>
                </label>
                <label class="progress-pill-toggle disabled" id="wonToggleLabel" for="chkDetailWon" title="Mark game as won">
                  <input type="checkbox" id="chkDetailWon" disabled>
                  <span class="toggle-slider"></span>
                  <span class="toggle-label-text">★ Won</span>
                </label>
                <span class="progress-hint-text" id="progressHintText">Download to track progress</span>
              </div>
            </span>
          </div>

          <!-- Tags in badge form -->
          <div class="game-detail-spec-row">
            <span class="spec-label">Tags</span>
            <span class="spec-value">
              <div class="game-tags-container" id="detailTagsContainer">
                <!-- Badges populated dynamically -->
              </div>
            </span>
          </div>

          <!-- Description: Under the tags, justified, arranged around images if needed -->
          <div class="game-detail-desc-block" id="detailDescriptionBlock">
            <p class="game-detail-desc-text" id="detailCommentsText"></p>
            <p class="game-detail-desc-empty" id="detailCommentsEmpty" style="display: none;">No description recorded for this entry.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- 2. Attached Files & Downloads (Separate Section Panel, matching Console Portal) -->
    <section class="game-section-panel" id="detailDownloadsSubsection" style="display: none;">
      <div class="game-panel-header">
        <div class="game-panel-title-group">
          <svg class="game-panel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
            <polyline points="7 10 12 15 17 10"/>
            <line x1="12" y1="15" x2="12" y2="3"/>
          </svg>
          <h2 class="game-panel-title">Attached Files & Downloads</h2>
        </div>
        <span class="game-panel-badge" id="detailFilesCountBadge">0 files</span>
      </div>

      <!-- Compact Structured File Table -->
      <div class="game-files-table-wrapper">
        <table class="game-files-table">
          <thead>
            <tr>
              <th>File Name</th>
              <th>Description / Type</th>
              <th>Downloads</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody id="detailFilesList">
            <!-- Files rendered dynamically -->
          </tbody>
        </table>
      </div>
    </section>

    <!-- 3. Dual Grids (Console Games & Similar Games) - NO Random... texts, NO 15 titles badges -->
    <div class="game-dual-grids-container">
      <!-- Grid 1: Console Games -->
      <section class="game-section-panel">
        <div class="game-panel-header">
          <div class="game-panel-title-group">
            <span class="game-panel-icon">💻</span>
            <h3 class="game-panel-title" id="consoleGamesPanelTitle">More for this Console</h3>
          </div>
          <button type="button" class="btn-panel-action" id="btnViewAllConsoleGames" title="View all games for this console">
            <span>View all</span>
            <span class="action-arrow">→</span>
          </button>
        </div>
        <div class="game-showcase-subgrid" id="consoleGamesSubgrid">
          <!-- Console cards rendered dynamically -->
        </div>
      </section>

      <!-- Grid 2: Similar Games -->
      <section class="game-section-panel">
        <div class="game-panel-header">
          <div class="game-panel-title-group">
            <span class="game-panel-icon">🎲</span>
            <h3 class="game-panel-title" id="similarGamesPanelTitle">Similar Games</h3>
          </div>
          <button type="button" class="btn-panel-action" id="btnViewAllSimilarGames" title="View all games with this category and subcategory">
            <span>View all</span>
            <span class="action-arrow">→</span>
          </button>
        </div>
        <div class="game-showcase-subgrid" id="similarGamesSubgrid">
          <!-- Similar cards rendered dynamically -->
        </div>
      </section>
    </div>
  </section>
</div>

<!-- Image Lightbox Modal -->
<div class="game-lightbox-modal" id="gameLightboxModal" role="dialog" aria-modal="true" aria-label="Media Preview">
  <div class="game-lightbox-content" id="gameLightboxContent">
    <button type="button" class="game-lightbox-close" id="gameLightboxCloseBtn" aria-label="Close Preview">✕</button>
    <img id="gameLightboxImg" class="game-lightbox-img" src="" alt="Media Preview">
    <div id="gameLightboxCaption" class="game-lightbox-caption"></div>
  </div>
</div>

<script>
/**
 * Games Portal Discovery Catalog Engine
 * Interactive client-side controller supporting Instant Search, Sticky Alphabet Pill Ray,
 * Taxonomy Cascades, Detail Mode, Breadcrumb Navigation, and Dual Recommendation Grids.
 */
(function() {
  'use strict';

  // Injected server-side state
  let CURRENT_PAGE_GAMES    = <?= $safeGamesJson ?: '[]' ?>;
  let paginationState       = <?= $safePaginationJson ?: '{"page":1,"limit":48,"total":0,"total_pages":1,"library_total":0}' ?>;
  let letterCountsMap       = <?= $safeLetterCountsJson ?: '{}' ?>;
  const ALL_CONSOLES      = <?= $safeConsolesJson ?: '[]' ?>;
  const ALL_CATEGORIES    = <?= $safeCategoriesJson ?: '[]' ?>;
  const ALL_SUBCATEGORIES = <?= $safeSubcategoriesJson ?: '[]' ?>;
  const ALL_LANGUAGES     = <?= $safeLanguagesJson ?: '[]' ?>;
  const INITIAL_DETAIL    = <?= $safeInitialDetailJson ?: 'null' ?>;
  const CAN_ACCESS_PUBLISHERS = <?= json_encode($canAccessPublishers) ?>;
  const CAN_ACCESS_CONSOLES   = <?= json_encode($canAccessConsoles) ?>;
  const CAN_WRITE_GAMES       = <?= json_encode($canWriteGames) ?>;
  const CAN_ACCESS_PLAYER     = <?= json_encode($canAccessPlayer) ?>;
  let USE_ANALYTICS           = <?= json_encode($userUseAnalytics) ?>;

  // Active Controller State
  let currentMode               = 'list'; // 'list' | 'detail'
  let currentLetter             = '<?= View::e($initialLet !== '' ? $initialLet : 'ALL') ?>';
  let currentSearchQuery        = '<?= View::e($initialQ) ?>';
  let currentConsoleFilter      = <?= $initialCon ?>;
  let currentCategoryFilter     = <?= $initialCat ?>;
  let currentSubcategoryFilter  = <?= $initialSub ?>;
  let currentLanguageFilter     = <?= $initialLan ?>;
  let currentFilterBacklog      = <?= $initialBacklog ? 'true' : 'false' ?>;
  let currentFilterDownloaded   = <?= $initialDownloaded ? 'true' : 'false' ?>;
  let currentFilterWebEmulated  = <?= $initialWebEmulated ? 'true' : 'false' ?>;
  let currentFilterTranslation  = <?= $initialTranslation ? 'true' : 'false' ?>;
  let currentSortAsc            = <?= $initialOrd === 'desc' ? 'false' : 'true' ?>;
  let currentPage               = Number(paginationState.page) || 1;
  let currentPageSize           = Number(paginationState.limit) || 24;
  let activeFetchController     = null;
  let activeGame                = null;
  let activeDetailData          = null;

  // Pagination DOM Elements
  const gpPaginationBar         = document.getElementById('gpPaginationBar');
  const gpPaginationInfo        = document.getElementById('gpPaginationInfo');
  const gpPageSizeSelect        = document.getElementById('gpPageSizeSelect');
  const gpFirstBtn              = document.getElementById('gpFirstBtn');
  const gpPrevBtn               = document.getElementById('gpPrevBtn');
  const gpPageIndicator         = document.getElementById('gpPageIndicator');
  const gpNextBtn               = document.getElementById('gpNextBtn');
  const gpLastBtn               = document.getElementById('gpLastBtn');
  const gpJumpInput             = document.getElementById('gpJumpInput');
  const gpJumpBtn               = document.getElementById('gpJumpBtn');
  const gpGridLoader            = document.getElementById('gpGridLoader');

  function setPortalGridLoading(isLoading) {
    if (!gpGridLoader) return;
    gpGridLoader.classList.toggle('is-active', Boolean(isLoading));
    gpGridLoader.setAttribute('aria-busy', isLoading ? 'true' : 'false');
  }

  // DOM Elements - Master Controls
  const gameSearchInput         = document.getElementById('gameSearchInput');
  const gameClearSearchBtn      = document.getElementById('gameClearSearchBtn');
  const gameConsoleFilter       = document.getElementById('gameConsoleFilter');
  const gameCategoryFilter      = document.getElementById('gameCategoryFilter');
  const gameSubcategoryFilter   = document.getElementById('gameSubcategoryFilter');
  const gameLanguageFilter      = document.getElementById('gameLanguageFilter');
  const btnToggleAdvancedFilters = document.getElementById('btnToggleAdvancedFilters');
  const gameAdvancedFiltersBadge = document.getElementById('gameAdvancedFiltersBadge');
  const gameAdvancedFiltersPanel = document.getElementById('gameAdvancedFiltersPanel');
  const chkFilterBacklog        = document.getElementById('chkFilterBacklog');
  const chkFilterDownloaded     = document.getElementById('chkFilterDownloaded');
  const chkFilterWebEmulated    = document.getElementById('chkFilterWebEmulated');
  const chkFilterTranslation    = document.getElementById('chkFilterTranslation');
  const btnResetFilters         = document.getElementById('btnResetFilters');
  const gameFilterStatsText     = document.getElementById('gameFilterStatsText');

  // DOM Elements - Pill Ray & Navigation
  const gameAlphabetPillRay     = document.getElementById('gameAlphabetPillRay');
  const gameListStatusLine      = document.getElementById('gameListStatusLine');
  const gameSelectedLetterLabel = document.getElementById('gameSelectedLetterLabel');
  const gameGamesCountLabel     = document.getElementById('gameGamesCountLabel');
  const gameDetailBreadcrumb    = document.getElementById('gameDetailBreadcrumb');
  const breadcrumbLetterBtn     = document.getElementById('breadcrumbLetterBtn');
  const breadcrumbGameTitle     = document.getElementById('breadcrumbGameTitle');
  const gameSortOrderToggleBtn  = document.getElementById('gameSortOrderToggleBtn');
  const gameSortDirectionLabel  = document.getElementById('gameSortDirectionLabel');
  const gameSortArrowIcon       = document.getElementById('gameSortArrowIcon');
  const gameBtnGoBack           = document.getElementById('gameBtnGoBack');
  const gameLoadingOverlay      = document.getElementById('gameLoadingOverlay');

  // DOM Elements - Containers
  const gameListContainer       = document.getElementById('gameListContainer');
  const gamesCardsGrid          = document.getElementById('gamesCardsGrid');
  const gameDetailContainer     = document.getElementById('gameDetailContainer');

  // DOM Elements - Detail Card
  const detailBoxartBox         = document.getElementById('detailBoxartBox');
  const detailBoxartImg         = document.getElementById('detailBoxartImg');
  const detailScreenshotBox     = document.getElementById('detailScreenshotBox');
  const detailScreenshotImg     = document.getElementById('detailScreenshotImg');
  const detailGameTitle         = document.getElementById('detailGameTitle');
  const btnPlayGame             = document.getElementById('btnPlayGame');
  const detailGameStatusBadge   = document.getElementById('detailGameStatusBadge');
  const detailTranslationBadge  = document.getElementById('detailTranslationBadge');
  const detailDownloadedBadge   = document.getElementById('detailDownloadedBadge');
  const detailPlayedBadge       = document.getElementById('detailPlayedBadge');
  const detailWonBadge          = document.getElementById('detailWonBadge');
  const detailMakerLink         = document.getElementById('detailMakerLink');
  const detailMakerValue        = document.getElementById('detailMakerValue');
  const detailConsoleLink       = document.getElementById('detailConsoleLink');
  const detailConsoleValue      = document.getElementById('detailConsoleValue');
  const detailOriginalNameRow   = document.getElementById('detailOriginalNameRow');
  const detailOriginalNameLink  = document.getElementById('detailOriginalNameLink');
  const detailOriginalNameValue = document.getElementById('detailOriginalNameValue');
  const detailYearValue         = document.getElementById('detailYearValue');
  const detailCategoryValue     = document.getElementById('detailCategoryValue');
  const detailLanguageLink      = document.getElementById('detailLanguageLink');
  const detailLanguageValue     = document.getElementById('detailLanguageValue');
  const detailDownloadsCount    = document.getElementById('detailDownloadsCount');
  const detailDownloadsText     = document.getElementById('detailDownloadsText');
  const detailPlayerCollectionStatus = document.getElementById('detailPlayerCollectionStatus');
  const chkDetailPlayed         = document.getElementById('chkDetailPlayed');
  const chkDetailWon            = document.getElementById('chkDetailWon');
  const playedToggleLabel       = document.getElementById('playedToggleLabel');
  const wonToggleLabel          = document.getElementById('wonToggleLabel');
  const progressHintText        = document.getElementById('progressHintText');
  const detailTagsContainer     = document.getElementById('detailTagsContainer');
  const detailCommentsText      = document.getElementById('detailCommentsText');
  const detailCommentsEmpty     = document.getElementById('detailCommentsEmpty');

  // DOM Elements - Downloads Subsection
  const detailDownloadsSubsection = document.getElementById('detailDownloadsSubsection');
  const detailFilesCountBadge     = document.getElementById('detailFilesCountBadge');
  const detailFilesList           = document.getElementById('detailFilesList');

  // DOM Elements - Dual Recommendation Grids
  const consoleGamesPanelTitle  = document.getElementById('consoleGamesPanelTitle');
  const btnViewAllConsoleGames  = document.getElementById('btnViewAllConsoleGames');
  const consoleGamesSubgrid     = document.getElementById('consoleGamesSubgrid');

  const similarGamesPanelTitle  = document.getElementById('similarGamesPanelTitle');
  const btnViewAllSimilarGames  = document.getElementById('btnViewAllSimilarGames');
  const similarGamesSubgrid     = document.getElementById('similarGamesSubgrid');

  // DOM Elements - Lightbox
  const gameLightboxModal       = document.getElementById('gameLightboxModal');
  const gameLightboxImg         = document.getElementById('gameLightboxImg');
  const gameLightboxCaption     = document.getElementById('gameLightboxCaption');
  const gameLightboxCloseBtn    = document.getElementById('gameLightboxCloseBtn');

  // Constant Asset Fallbacks
  const FALLBACK_BOXART     = '/images/support/no_cover.jpg';
  const FALLBACK_SCREENSHOT = '/images/support/no_screen.jpg';

  /**
   * Initializes the Games Portal application
   */
  function init() {
    setupAlphabetPills();
    setupSubcategoryCascade();
    setupEventListeners();

    // Client-side fallback check from URLSearchParams (e.g. if navigated client-side)
    if (!currentSearchQuery) {
      const urlParams = new URLSearchParams(window.location.search);
      const urlQ = urlParams.get('q') || urlParams.get('publisher');
      if (urlQ) {
        currentSearchQuery = urlQ.trim();
      }
      if (currentSearchQuery && gameSearchInput) {
        gameSearchInput.value = currentSearchQuery;
      }
    }

    if (gpPageSizeSelect) {
      gpPageSizeSelect.value = String(currentPageSize);
    }

    if (gameSearchInput && gameSearchInput.value.trim() !== '') {
      gameClearSearchBtn.style.display = 'block';
    }

    updateActiveFilterStyles();

    // Deep link or initial detail mode check
    if (INITIAL_DETAIL && INITIAL_DETAIL.game) {
      setPortalGridLoading(false);
      openGameDetail(INITIAL_DETAIL.game, INITIAL_DETAIL);
    } else {
      renderGamesList();
      requestAnimationFrame(() => setPortalGridLoading(false));
    }

    window.addEventListener('popstate', onPopState);
  }

  /**
   * Extracts uppercase leading index character for pill grouping
   */
  function getLeadingKey(title) {
    if (!title || typeof title !== 'string') return '#';
    const trimmed = title.trim();
    if (!trimmed) return '#';
    const firstChar = trimmed.charAt(0).toUpperCase();
    if (firstChar >= 'A' && firstChar <= 'Z') {
      return firstChar;
    }
    return '#';
  }

  /**
   * Builds the Sticky Horizontal Alphabet Pill Ray [All] [#] [A-Z]
   */
  function setupAlphabetPills() {
    gameAlphabetPillRay.innerHTML = '';

    const letterCounts = letterCountsMap || {};
    const allCount = Number(letterCounts['ALL'] ?? paginationState.total ?? 0);

    const pills = ['ALL', '#'];
    for (let i = 65; i <= 90; i++) {
      pills.push(String.fromCharCode(i));
    }

    const fragment = document.createDocumentFragment();

    pills.forEach(p => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.dataset.letter = p;

      let label = p;
      if (p === 'ALL') {
        btn.className = 'game-alphabet-pill pill-all';
        label = 'All';
      } else if (p === '#') {
        btn.className = 'game-alphabet-pill pill-num';
      } else {
        btn.className = 'game-alphabet-pill';
      }

      const count = p === 'ALL' ? allCount : Number(letterCounts[p] || 0);
      if (p !== 'ALL' && count === 0) {
        btn.classList.add('disabled');
        btn.title = `No games beginning with ${p}`;
      } else {
        btn.title = `${label} (${count} ${count === 1 ? 'game' : 'games'})`;
      }

      if (p === currentLetter) {
        btn.classList.add('active');
      }

      btn.textContent = label;

      btn.addEventListener('click', () => {
        onLetterSelected(p);
      });

      fragment.appendChild(btn);
    });

    gameAlphabetPillRay.appendChild(fragment);
  }

  /**
   * Cascades subcategories select based on selected category
   */
  function setupSubcategoryCascade() {
    const selectedCat = Number(gameCategoryFilter.value);
    const subOptions = gameSubcategoryFilter.querySelectorAll('option');

    let matchingSelectedStillValid = false;

    subOptions.forEach(opt => {
      if (opt.value === '0') {
        opt.style.display = '';
        return;
      }
      const optCat = Number(opt.dataset.category || 0);
      if (selectedCat === 0 || optCat === selectedCat) {
        opt.style.display = '';
        if (Number(opt.value) === currentSubcategoryFilter) {
          matchingSelectedStillValid = true;
        }
      } else {
        opt.style.display = 'none';
      }
    });

    if (!matchingSelectedStillValid && currentSubcategoryFilter > 0) {
      gameSubcategoryFilter.value = '0';
      currentSubcategoryFilter = 0;
    }
  }

  /**
   * Attaches interactive DOM listeners
   */
  function setupEventListeners() {
    const applyFilterChange = () => {
      currentPage = 1;
      updateActiveFilterStyles();
      if (currentMode === 'detail') {
        setMode('list', { fetch: true, includeLetters: true });
      } else {
        fetchGamesPage(1, { includeLetters: true });
      }
    };

    // 1. Text Search Input with debouncing
    let searchTimeout = null;
    gameSearchInput.addEventListener('input', (e) => {
      const q = e.target.value;
      gameClearSearchBtn.style.display = q.trim() !== '' ? 'block' : 'none';

      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        currentSearchQuery = q.trim();
        applyFilterChange();
      }, 220);
    });

    // 2. Clear Search Button
    gameClearSearchBtn.addEventListener('click', () => {
      gameSearchInput.value = '';
      currentSearchQuery = '';
      gameClearSearchBtn.style.display = 'none';
      applyFilterChange();
      gameSearchInput.focus();
    });

    // 3. Console Filter Dropdown
    gameConsoleFilter.addEventListener('change', (e) => {
      currentConsoleFilter = Number(e.target.value);
      applyFilterChange();
    });

    // 4. Category Filter Dropdown
    gameCategoryFilter.addEventListener('change', (e) => {
      currentCategoryFilter = Number(e.target.value);
      setupSubcategoryCascade();
      applyFilterChange();
    });

    // 5. Subcategory Filter Dropdown
    gameSubcategoryFilter.addEventListener('change', (e) => {
      currentSubcategoryFilter = Number(e.target.value);
      applyFilterChange();
    });

    // 5b. Language Filter Dropdown
    if (gameLanguageFilter) {
      gameLanguageFilter.addEventListener('change', (e) => {
        currentLanguageFilter = Number(e.target.value);
        applyFilterChange();
      });
    }

    // 5c. Collapsible Advanced Filters & Combinable Checkboxes
    if (btnToggleAdvancedFilters && gameAdvancedFiltersPanel) {
      btnToggleAdvancedFilters.addEventListener('click', () => {
        const isOpen = gameAdvancedFiltersPanel.classList.toggle('is-open');
        btnToggleAdvancedFilters.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });
    }
    if (chkFilterBacklog) {
      chkFilterBacklog.addEventListener('change', (e) => {
        currentFilterBacklog = Boolean(e.target.checked);
        applyFilterChange();
      });
    }
    if (chkFilterDownloaded) {
      chkFilterDownloaded.addEventListener('change', (e) => {
        currentFilterDownloaded = Boolean(e.target.checked);
        applyFilterChange();
      });
    }
    if (chkFilterWebEmulated) {
      chkFilterWebEmulated.addEventListener('change', (e) => {
        currentFilterWebEmulated = Boolean(e.target.checked);
        applyFilterChange();
      });
    }
    if (chkFilterTranslation) {
      chkFilterTranslation.addEventListener('change', (e) => {
        currentFilterTranslation = Boolean(e.target.checked);
        applyFilterChange();
      });
    }

    // 6. Reset Filters Button
    btnResetFilters.addEventListener('click', () => {
      currentSearchQuery = '';
      currentConsoleFilter = 0;
      currentCategoryFilter = 0;
      currentSubcategoryFilter = 0;
      currentLanguageFilter = 0;
      currentFilterBacklog = false;
      currentFilterDownloaded = false;
      currentFilterWebEmulated = false;
      currentFilterTranslation = false;
      currentLetter = 'ALL';

      gameSearchInput.value = '';
      gameClearSearchBtn.style.display = 'none';
      gameConsoleFilter.value = '0';
      gameCategoryFilter.value = '0';
      setupSubcategoryCascade();
      gameSubcategoryFilter.value = '0';
      if (gameLanguageFilter) gameLanguageFilter.value = '0';
      if (chkFilterBacklog) chkFilterBacklog.checked = false;
      if (chkFilterDownloaded) chkFilterDownloaded.checked = false;
      if (chkFilterWebEmulated) chkFilterWebEmulated.checked = false;
      if (chkFilterTranslation) chkFilterTranslation.checked = false;

      const pills = gameAlphabetPillRay.querySelectorAll('.game-alphabet-pill');
      pills.forEach(p => p.classList.toggle('active', p.dataset.letter === 'ALL'));

      applyFilterChange();
    });

    // 7. Sort Order Toggle Button
    gameSortOrderToggleBtn.addEventListener('click', () => {
      currentSortAsc = !currentSortAsc;
      gameSortDirectionLabel.textContent = currentSortAsc ? 'A → Z' : 'Z → A';
      gameSortArrowIcon.textContent = currentSortAsc ? '▲' : '▼';
      gameSortArrowIcon.style.transform = currentSortAsc ? 'rotate(0deg)' : 'rotate(180deg)';
      currentPage = 1;
      fetchGamesPage(1);
    });

    // 7b. Bottom Pagination Bar Controls
    if (gpPageSizeSelect) {
      gpPageSizeSelect.addEventListener('change', (e) => {
        const newLimit = Number(e.target.value) || 48;
        currentPageSize = newLimit;
        fetchGamesPage(1, { scrollTop: true });
      });
    }
    if (gpFirstBtn) {
      gpFirstBtn.addEventListener('click', () => {
        if (currentPage > 1) fetchGamesPage(1, { scrollTop: true });
      });
    }
    if (gpPrevBtn) {
      gpPrevBtn.addEventListener('click', () => {
        if (currentPage > 1) fetchGamesPage(currentPage - 1, { scrollTop: true });
      });
    }
    if (gpNextBtn) {
      gpNextBtn.addEventListener('click', () => {
        const totalPages = Number(paginationState.total_pages) || 1;
        if (currentPage < totalPages) fetchGamesPage(currentPage + 1, { scrollTop: true });
      });
    }
    if (gpLastBtn) {
      gpLastBtn.addEventListener('click', () => {
        const totalPages = Number(paginationState.total_pages) || 1;
        if (currentPage < totalPages) fetchGamesPage(totalPages, { scrollTop: true });
      });
    }
    const triggerJump = () => {
      if (!gpJumpInput) return;
      const totalPages = Number(paginationState.total_pages) || 1;
      let target = parseInt(gpJumpInput.value, 10);
      if (isNaN(target) || target < 1) target = 1;
      if (target > totalPages) target = totalPages;
      gpJumpInput.value = String(target);
      if (target !== currentPage) {
        fetchGamesPage(target, { scrollTop: true });
      }
    };
    if (gpJumpBtn) {
      gpJumpBtn.addEventListener('click', triggerJump);
    }
    if (gpJumpInput) {
      gpJumpInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          triggerJump();
        }
      });
    }

    // 8. Go Back Button in Detail Mode
    gameBtnGoBack.addEventListener('click', () => {
      setMode('list');
    });

    // 9. Breadcrumb Letter Button in Detail Mode
    breadcrumbLetterBtn.addEventListener('click', () => {
      setMode('list');
    });

    // 9b. Language Link in Detail Mode
    if (detailLanguageLink) {
      detailLanguageLink.addEventListener('click', (e) => {
        e.preventDefault();
        if (activeGame && activeGame.language_id && Number(activeGame.language_id) > 0) {
          currentLanguageFilter = Number(activeGame.language_id);
          if (gameLanguageFilter) {
            gameLanguageFilter.value = String(currentLanguageFilter);
          }
          currentLetter = 'ALL';
          currentSearchQuery = '';
          if (gameSearchInput) gameSearchInput.value = '';
          if (gameClearSearchBtn) gameClearSearchBtn.style.display = 'none';

          const pills = gameAlphabetPillRay.querySelectorAll('.game-alphabet-pill');
          pills.forEach(p => p.classList.toggle('active', p.dataset.letter === 'ALL'));

          updateActiveFilterStyles();
          currentPage = 1;
          setMode('list', { fetch: true });
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }
      });
    }

    // 10. Lightbox Triggers on Detail Boxart and Screenshot
    detailBoxartBox.addEventListener('click', () => {
      if (detailBoxartImg.src) {
        openLightbox(detailBoxartImg.src, `${activeGame ? activeGame.title : 'Game'} - Box Art`);
      }
    });
    detailScreenshotBox.addEventListener('click', () => {
      if (detailScreenshotImg.src) {
        openLightbox(detailScreenshotImg.src, `${activeGame ? activeGame.title : 'Game'} - Screenshot`);
      }
    });

    // Lightbox Close Handlers
    gameLightboxCloseBtn.addEventListener('click', closeLightbox);
    gameLightboxModal.addEventListener('click', (e) => {
      if (e.target === gameLightboxModal) {
        closeLightbox();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeLightbox();
      }
    });

    // 11. View All Action for Console Games Grid
    btnViewAllConsoleGames.addEventListener('click', () => {
      if (activeGame && activeGame.console_id) {
        currentConsoleFilter = Number(activeGame.console_id);
        gameConsoleFilter.value = String(currentConsoleFilter);
        currentLanguageFilter = 0;
        if (gameLanguageFilter) gameLanguageFilter.value = '0';
        currentFilterBacklog = false;
        currentFilterDownloaded = false;
        currentFilterWebEmulated = false;
        currentFilterTranslation = false;
        if (chkFilterBacklog) chkFilterBacklog.checked = false;
        if (chkFilterDownloaded) chkFilterDownloaded.checked = false;
        if (chkFilterWebEmulated) chkFilterWebEmulated.checked = false;
        if (chkFilterTranslation) chkFilterTranslation.checked = false;
        currentLetter = 'ALL';
        currentSearchQuery = '';
        gameSearchInput.value = '';
        gameClearSearchBtn.style.display = 'none';

        const pills = gameAlphabetPillRay.querySelectorAll('.game-alphabet-pill');
        pills.forEach(p => p.classList.toggle('active', p.dataset.letter === 'ALL'));

        updateActiveFilterStyles();
        currentPage = 1;
        setMode('list', { fetch: true });
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });

    // 12. View All Action for Similar Games Grid
    btnViewAllSimilarGames.addEventListener('click', () => {
      if (activeGame && activeGame.category_id) {
        currentCategoryFilter = Number(activeGame.category_id);
        gameCategoryFilter.value = String(currentCategoryFilter);
        setupSubcategoryCascade();

        if (activeGame.subcategory_id) {
          currentSubcategoryFilter = Number(activeGame.subcategory_id);
          gameSubcategoryFilter.value = String(currentSubcategoryFilter);
        } else {
          currentSubcategoryFilter = 0;
          gameSubcategoryFilter.value = '0';
        }

        currentLanguageFilter = 0;
        if (gameLanguageFilter) gameLanguageFilter.value = '0';
        currentFilterBacklog = false;
        currentFilterDownloaded = false;
        currentFilterWebEmulated = false;
        currentFilterTranslation = false;
        if (chkFilterBacklog) chkFilterBacklog.checked = false;
        if (chkFilterDownloaded) chkFilterDownloaded.checked = false;
        if (chkFilterWebEmulated) chkFilterWebEmulated.checked = false;
        if (chkFilterTranslation) chkFilterTranslation.checked = false;
        currentLetter = 'ALL';
        currentSearchQuery = '';
        gameSearchInput.value = '';
        gameClearSearchBtn.style.display = 'none';

        const pills = gameAlphabetPillRay.querySelectorAll('.game-alphabet-pill');
        pills.forEach(p => p.classList.toggle('active', p.dataset.letter === 'ALL'));

        updateActiveFilterStyles();
        currentPage = 1;
        setMode('list', { fetch: true });
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });

    // 13. Player Progress Toggles (Played / Won)
    if (chkDetailPlayed) {
      chkDetailPlayed.addEventListener('change', onPlayedToggled);
    }
    if (chkDetailWon) {
      chkDetailWon.addEventListener('change', onWonToggled);
    }

    // 14. Attached File Downloads (immediately updates downloaded status and enables progress)
    if (detailFilesList) {
      detailFilesList.addEventListener('click', onFileDownloadClicked);
    }
  }

  /**
   * Updates styling indicators on filters
   */
  function updateActiveFilterStyles() {
    const hasConsole = currentConsoleFilter > 0;
    const hasCategory = currentCategoryFilter > 0;
    const hasSubcategory = currentSubcategoryFilter > 0;
    const hasLanguage = currentLanguageFilter > 0;
    const advCount = (currentFilterBacklog ? 1 : 0)
      + (currentFilterDownloaded ? 1 : 0)
      + (currentFilterWebEmulated ? 1 : 0)
      + (currentFilterTranslation ? 1 : 0);
    const hasAdvanced = advCount > 0;
    const hasQuery = currentSearchQuery !== '';

    gameConsoleFilter.classList.toggle('active-filter', hasConsole);
    gameCategoryFilter.classList.toggle('active-filter', hasCategory);
    gameSubcategoryFilter.classList.toggle('active-filter', hasSubcategory);
    if (gameLanguageFilter) gameLanguageFilter.classList.toggle('active-filter', hasLanguage);
    if (btnToggleAdvancedFilters) btnToggleAdvancedFilters.classList.toggle('has-active', hasAdvanced);
    if (gameAdvancedFiltersBadge) {
      gameAdvancedFiltersBadge.textContent = String(advCount);
      gameAdvancedFiltersBadge.style.display = hasAdvanced ? 'inline-flex' : 'none';
    }

    const hasAnyFilter = hasConsole || hasCategory || hasSubcategory || hasLanguage || hasAdvanced || hasQuery;
    btnResetFilters.style.display = hasAnyFilter ? 'inline-flex' : 'none';
  }

  /**
   * Handles user selecting a letter from the Alphabet Pill Ray
   */
  function onLetterSelected(letter) {
    currentLetter = letter;
    currentPage = 1;

    const pills = gameAlphabetPillRay.querySelectorAll('.game-alphabet-pill');
    pills.forEach(p => {
      if (p.dataset.letter === letter) {
        p.classList.add('active');
        p.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
      } else {
        p.classList.remove('active');
      }
    });

    updateActiveFilterStyles();

    if (currentMode === 'detail') {
      setMode('list', { fetch: true });
    } else {
      fetchGamesPage(1);
    }
  }

  /**
   * Fetches a paginated slice of games from the server API
   */
  async function fetchGamesPage(page = 1, { scrollTop = false, includeLetters = false } = {}) {
    if (activeFetchController) {
      activeFetchController.abort();
    }
    const controller = new AbortController();
    activeFetchController = controller;

    const params = new URLSearchParams();
    params.set('page', String(Math.max(1, page)));
    params.set('limit', String(currentPageSize));
    params.set('letter', currentLetter || 'ALL');
    if (currentSearchQuery) params.set('q', currentSearchQuery);
    if (currentConsoleFilter > 0) params.set('console_id', String(currentConsoleFilter));
    if (currentCategoryFilter > 0) params.set('category_id', String(currentCategoryFilter));
    if (currentSubcategoryFilter > 0) params.set('subcategory_id', String(currentSubcategoryFilter));
    if (currentLanguageFilter > 0) params.set('language_id', String(currentLanguageFilter));
    if (currentFilterBacklog) params.set('in_backlog', '1');
    if (currentFilterDownloaded) params.set('downloaded', '1');
    if (currentFilterWebEmulated) params.set('web_emulated', '1');
    if (currentFilterTranslation) params.set('translation', '1');
    params.set('order', currentSortAsc ? 'asc' : 'desc');
    if (includeLetters) params.set('include_letters', '1');

    setPortalGridLoading(true);

    try {
      const res = await fetch('/api/games-portal/games?' + params.toString(), {
        signal: controller.signal,
        headers: { 'Accept': 'application/json' }
      });
      if (!res.ok) {
        throw new Error(`HTTP ${res.status}`);
      }
      const payload = await res.json();
      if (!payload || !payload.success) {
        throw new Error('Invalid games portal API response');
      }

      const body = (payload.data && typeof payload.data === 'object' && !Array.isArray(payload.data))
        ? payload.data
        : payload;

      CURRENT_PAGE_GAMES = Array.isArray(body.data) ? body.data : [];
      paginationState = {
        page: Number(body.page) || 1,
        limit: Number(body.limit) || currentPageSize,
        total: Number(body.total) || 0,
        total_pages: Number(body.total_pages) || 1,
        library_total: Number(body.library_total ?? paginationState.library_total ?? 0),
      };
      currentPage = paginationState.page;
      currentPageSize = paginationState.limit;
      if (body.letter_counts && typeof body.letter_counts === 'object') {
        letterCountsMap = body.letter_counts;
        setupAlphabetPills();
      }

      renderGamesList();
      updateUrlState();

      if (scrollTop && gameSubnavRow) {
        gameSubnavRow.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    } catch (err) {
      if (err && err.name === 'AbortError') return;
      console.error('Failed to fetch paginated games:', err);
    } finally {
      if (activeFetchController === controller) {
        setPortalGridLoading(false);
      }
    }
  }

  /**
   * Formats image URLs with proper leading slash and fallback
   */
  function formatImageUrl(path, fallback, modified) {
    if (!path || typeof path !== 'string' || path.trim() === '') {
      return fallback;
    }
    const clean = path.trim().replace(/\\/g, '/');
    let url = (clean.startsWith('http://') || clean.startsWith('https://')) ? clean : ('/' + clean.replace(/^\/+/, ''));
    if (modified) {
      let ts = null;
      if (typeof modified === 'number') {
        ts = Math.floor(modified);
      } else if (typeof modified === 'string' && !isNaN(modified) && modified.trim() !== '') {
        ts = Math.floor(Number(modified));
      } else if (typeof modified === 'string') {
        const parsed = Date.parse(modified.replace(' ', 'T'));
        if (!isNaN(parsed) && parsed > 0) {
          ts = Math.floor(parsed / 1000);
        }
      }
      if (ts) {
        url += (url.includes('?') ? '&' : '?') + 'v=' + encodeURIComponent(ts);
      }
    }
    return url;
  }

  /**
   * Escapes HTML entities
   */
  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  /**
   * Formats a date string into friendly localized date (e.g. Oct 5, 2026)
   */
  function formatFriendlyDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(String(dateStr).replace(' ', 'T'));
    if (isNaN(d.getTime())) return String(dateStr);
    return d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
  }

  /**
   * Handles toggling the Played checkbox
   */
  async function onPlayedToggled() {
    if (!USE_ANALYTICS) {
      if (chkDetailPlayed) chkDetailPlayed.checked = !chkDetailPlayed.checked;
      return;
    }
    if (!activeGame || (Number(activeGame.is_downloaded) !== 1 && Number(activeGame.download_count) <= 0)) {
      if (chkDetailPlayed) chkDetailPlayed.checked = false;
      return;
    }

    const newPlayed = chkDetailPlayed.checked ? 1 : 0;
    let newWon = chkDetailWon && chkDetailWon.checked ? 1 : 0;

    if (newPlayed === 0) {
      newWon = 0;
      if (chkDetailWon) {
        chkDetailWon.checked = false;
        chkDetailWon.disabled = true;
      }
      if (playedToggleLabel) {
        playedToggleLabel.classList.remove('is-active-played');
      }
      if (wonToggleLabel) {
        wonToggleLabel.classList.add('disabled');
        wonToggleLabel.classList.remove('is-active-won');
      }
      if (detailWonBadge) detailWonBadge.style.display = 'none';
      if (progressHintText) progressHintText.textContent = 'Mark as played to unlock Won';
    } else {
      if (playedToggleLabel) {
        playedToggleLabel.classList.add('is-active-played');
      }
      if (chkDetailWon) chkDetailWon.disabled = false;
      if (wonToggleLabel) {
        wonToggleLabel.classList.remove('disabled');
        wonToggleLabel.classList.toggle('is-active-won', newWon === 1);
      }
      if (progressHintText) {
        progressHintText.textContent = newWon ? 'Game completed & won! ★' : 'In progress';
      }
    }

    if (detailPlayedBadge) {
      detailPlayedBadge.style.display = newPlayed ? 'inline-flex' : 'none';
    }

    activeGame.is_played = newPlayed;
    activeGame.is_won = newWon;
    const inPage = CURRENT_PAGE_GAMES.find(g => Number(g.id) === Number(activeGame.id));
    if (inPage) {
      inPage.is_played = newPlayed;
      inPage.is_won = newWon;
    }

    await saveGameProgress(activeGame.id, newPlayed, newWon);
  }

  /**
   * Handles toggling the Won checkbox
   */
  async function onWonToggled() {
    if (!USE_ANALYTICS) {
      if (chkDetailWon) chkDetailWon.checked = !chkDetailWon.checked;
      return;
    }
    if (!activeGame || (Number(activeGame.is_downloaded) !== 1 && Number(activeGame.download_count) <= 0) || !chkDetailPlayed.checked) {
      if (chkDetailWon) chkDetailWon.checked = false;
      if (wonToggleLabel) wonToggleLabel.classList.remove('is-active-won');
      return;
    }

    const newWon = chkDetailWon.checked ? 1 : 0;
    if (wonToggleLabel) {
      wonToggleLabel.classList.toggle('is-active-won', newWon === 1);
    }
    if (detailWonBadge) {
      detailWonBadge.style.display = newWon ? 'inline-flex' : 'none';
    }
    if (progressHintText) {
      progressHintText.textContent = newWon ? 'Game completed & won! ★' : 'In progress';
    }

    activeGame.is_won = newWon;
    const inPage = CURRENT_PAGE_GAMES.find(g => Number(g.id) === Number(activeGame.id));
    if (inPage) {
      inPage.is_won = newWon;
    }

    await saveGameProgress(activeGame.id, 1, newWon);
  }

  /**
   * Persists played/won progress to database via backend API
   */
  async function saveGameProgress(gameId, isPlayed, isWon) {
    try {
      const res = await fetch('/api/games-portal/update-game-status', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          game_id: Number(gameId),
          is_played: Number(isPlayed),
          is_won: Number(isWon)
        })
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        console.error('Failed to update game status:', data.message || res.statusText);
      }
    } catch (err) {
      console.error('Network error saving game status:', err);
    }
  }

  /**
   * Handles clicks on file download buttons in detail file table
   */
  function onFileDownloadClicked(e) {
    const downloadBtn = e.target.closest('.btn-file-download-action');
    if (!downloadBtn || !activeGame) return;

    if (!USE_ANALYTICS) {
      return;
    }

    // Immediately mark active game as downloaded in client state
    activeGame.is_downloaded = 1;
    activeGame.download_count = Number(activeGame.download_count || 0) + 1;
    const nowIso = new Date().toISOString().slice(0, 19).replace('T', ' ');
    activeGame.last_download_date = nowIso;
    activeGame.global_download_count = Number(activeGame.global_download_count || 0) + 1;

    // Update in CURRENT_PAGE_GAMES cache
    const inPage = CURRENT_PAGE_GAMES.find(g => Number(g.id) === Number(activeGame.id));
    if (inPage) {
      inPage.is_downloaded = 1;
      inPage.download_count = activeGame.download_count;
      inPage.last_download_date = nowIso;
      inPage.global_download_count = activeGame.global_download_count;
    }

    // Reflect on UI
    if (detailDownloadedBadge) detailDownloadedBadge.style.display = 'inline-flex';
    if (detailDownloadsCount) detailDownloadsCount.textContent = activeGame.global_download_count.toLocaleString();
    if (detailPlayerCollectionStatus) {
      detailPlayerCollectionStatus.innerHTML = '<span class="status-in-collection">In collection</span> <span class="status-download-time">(Last downloaded: Just now)</span>';
    }
    if (chkDetailPlayed) {
      chkDetailPlayed.disabled = false;
      playedToggleLabel.classList.remove('disabled');
      playedToggleLabel.classList.toggle('is-active-played', chkDetailPlayed.checked);
      if (!chkDetailPlayed.checked && progressHintText) {
        progressHintText.textContent = 'Mark as played to unlock Won';
      }
    }
  }

  /**
   * Computes game collection badge info (text and color) for games_portal.
   * Criteria:
   *   - Green: Complete only if ALL fields (including basic fields, both images, tags, comments) are filled.
   *   - Amber: Incomplete if basic fields (name, platform, maker, year, category, subcategory, publisher, language) are filled, but any of the rest (images, tags, comments) is incomplete.
   *   - Red: Critically incomplete if any basic field (name, platform, maker, year, category, subcategory, publisher, language) is missing, and/or if marked as in collection but no download file is provided.
   */
  function getGameBadgeInfo(game) {
    if (!game) return { text: 'PENDING', color: 'red' };

    const isBacklog = Number(game.in_collection) === 1;
    const text = isBacklog ? 'BACKLOG' : 'PENDING';

    const title = (game.title || game.game || '').toString().trim();
    const year = (game.year !== null && game.year !== undefined) ? String(game.year).trim() : '';
    const consoleId = game.console_id ? parseInt(String(game.console_id), 10) : 0;
    const pubId = game.publisher_id ? parseInt(String(game.publisher_id), 10) : 0;
    const catId = game.category_id ? parseInt(String(game.category_id), 10) : 0;
    const subId = game.subcategory_id ? parseInt(String(game.subcategory_id), 10) : 0;
    const langId = game.language_id ? parseInt(String(game.language_id), 10) : 0;

    const hasBasic = title !== '' && year !== '' && consoleId > 0 && pubId > 0 && catId > 0 && subId > 0 && langId > 0;

    const downloadableFiles = Array.isArray(game.downloadable_files) ? game.downloadable_files : [];
    const hasDownload = !isBacklog || downloadableFiles.length > 0 || Number(game.has_download_files) === 1 || Number(game.download_file_id) > 0 || Number(game.download_count) > 0 || Number(game.downloads_count) > 0 || Number(game.global_download_count) > 0;

    const hasScreenshot = Boolean((game.screenshot_path || game.screenshot_url || '').toString().trim());
    const hasBoxart = Boolean((game.boxart_path || game.boxart_url || '').toString().trim());
    const hasTags = Boolean((game.tags || '').toString().trim());
    const hasComments = Boolean((game.comments || '').toString().trim());

    const hasSecondary = hasScreenshot && hasBoxart && hasTags && hasComments;

    let color = 'green';
    if (!hasBasic || !hasDownload) {
      color = 'red';
    } else if (!hasSecondary) {
      color = 'amber';
    } else {
      color = 'green';
    }

    return { text, color };
  }

  /**
   * Renders the List Mode: cards grid, status counters, and bottom pagination
   */
  function renderGamesList() {
    const pageGames = Array.isArray(CURRENT_PAGE_GAMES) ? CURRENT_PAGE_GAMES : [];
    const totalMatching = Number(paginationState.total ?? pageGames.length);
    const totalLibrary = Number(paginationState.library_total ?? totalMatching);
    const page = Number(paginationState.page ?? currentPage) || 1;
    const limit = Number(paginationState.limit ?? currentPageSize) || 48;
    const totalPages = Math.max(1, Number(paginationState.total_pages ?? 1));

    let letterDisplay = currentLetter === 'ALL' ? 'All Games' : (currentLetter === '#' ? 'Letter "#"' : `Letter "${currentLetter}"`);
    if (currentSearchQuery) {
      letterDisplay += ` matching "${escapeHtml(currentSearchQuery)}"`;
    }
    gameSelectedLetterLabel.textContent = letterDisplay;
    gameGamesCountLabel.textContent = `(${totalMatching.toLocaleString()} ${totalMatching === 1 ? 'game' : 'games'})`;

    if (totalMatching === 0) {
      gameFilterStatsText.textContent = `Showing 0 of ${totalLibrary.toLocaleString()} games`;
    } else {
      const startIdx = ((page - 1) * limit) + 1;
      const endIdx = Math.min(totalMatching, startIdx + pageGames.length - 1);
      gameFilterStatsText.textContent = `Showing ${startIdx.toLocaleString()}–${endIdx.toLocaleString()} of ${totalMatching.toLocaleString()} matching (${totalLibrary.toLocaleString()} total)`;
    }

    gamesCardsGrid.innerHTML = '';

    if (pageGames.length === 0) {
      gamesCardsGrid.innerHTML = `
        <div class="game-empty-state">
          <span class="empty-icon">🔍</span>
          <strong>No matching games found</strong>
          <p style="font-size: 13px; margin: 0;">Try adjusting your keyword search, taxonomy filters, or alphabetical selection.</p>
        </div>
      `;
      if (gpPaginationBar) gpPaginationBar.style.display = 'none';
      return;
    }

    const fragment = document.createDocumentFragment();

    pageGames.forEach(game => {
      const card = document.createElement('div');
      card.className = 'game-card';
      card.tabIndex = 0;
      card.role = 'button';
      card.setAttribute('aria-label', `View details for ${game.title}`);

      const boxartUrl = formatImageUrl(game.boxart_path, FALLBACK_BOXART, game.updated);

      const isTranslated = Number(game.is_translation) === 1;
      const isNotBacklog = Number(game.in_collection) !== 1;
      const conObj = ALL_CONSOLES.find(c => Number(c.id) === Number(game.console_id || 0));
      const isWebEmulated = (Number(game.console_is_browser_emulable) === 1) ||
        (conObj && (Number(conObj.is_browser_emulable) === 1 || conObj.is_browser_emulable === true)) ||
        (conObj && Number(conObj.is_for_reference) === 1 && Number(conObj.master_reference_id) > 0 && (() => {
          const master = ALL_CONSOLES.find(m => Number(m.id) === Number(conObj.master_reference_id));
          return Boolean(master && (Number(master.is_browser_emulable) === 1 || master.is_browser_emulable === true));
        })());

      let badgesHtml = '';
      if (isTranslated) {
        badgesHtml += `<span class="game-card-mini-icon icon-translated" title="Translated" aria-label="Translated"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" width="13" height="13"><circle cx="10" cy="10" r="7.5"/><ellipse cx="10" cy="10" rx="3.5" ry="7.5"/><path d="M2.8 10h14.4"/></svg></span>`;
      }
      if (isNotBacklog) {
        badgesHtml += `<span class="game-card-mini-icon icon-not-backlog" title="Not on backlog" aria-label="Not on backlog"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" width="13" height="13"><path d="M3.5 6.5h13v9.5a1 1 0 0 1-1 1h-11a1 1 0 0 1-1-1V6.5z"/><path d="M2.5 4h15v2.5h-15z"/><path d="M4 16L16 4"/></svg></span>`;
      }
      if (!isWebEmulated) {
        badgesHtml += `<span class="game-card-mini-icon icon-not-emulated" title="Not web emulated" aria-label="Not web emulated"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" width="13" height="13"><rect x="2.5" y="3.5" width="15" height="10.5" rx="1.5"/><path d="M7 17h6"/><path d="M4 16L16 4"/></svg></span>`;
      }

      card.innerHTML = `
        <div class="game-card-cover-slot">
          <img 
            src="${escapeHtml(boxartUrl)}" 
            alt="${escapeHtml(game.title)}" 
            class="game-card-cover-img" 
            loading="lazy"
            onerror="this.onerror=null; this.src='${FALLBACK_BOXART}';"
          >
          ${badgesHtml ? `<div class="game-card-cover-badges">${badgesHtml}</div>` : ''}
        </div>
        <div class="game-card-info">
          <div class="game-card-title" title="${escapeHtml(game.title)}">${escapeHtml(game.title)}</div>
          <div class="game-card-submeta">${escapeHtml(game.console_name || '')}${game.year ? ` • ${escapeHtml(game.year)}` : ''}</div>
        </div>
      `;

      card.addEventListener('click', () => {
        openGameDetail(game);
      });

      card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          openGameDetail(game);
        }
      });

      fragment.appendChild(card);
    });

    gamesCardsGrid.appendChild(fragment);

    // Update bottom pagination bar
    if (gpPaginationBar) {
      gpPaginationBar.style.display = 'flex';
      const startIdx = ((page - 1) * limit) + 1;
      const endIdx = Math.min(totalMatching, startIdx + pageGames.length - 1);
      if (gpPaginationInfo) {
        gpPaginationInfo.textContent = `Showing ${startIdx.toLocaleString()} to ${endIdx.toLocaleString()} of ${totalMatching.toLocaleString()} games`;
      }
      if (gpPageSizeSelect && gpPageSizeSelect.value !== String(limit)) {
        gpPageSizeSelect.value = String(limit);
      }
      if (gpPageIndicator) {
        gpPageIndicator.textContent = `Page ${page.toLocaleString()} of ${totalPages.toLocaleString()}`;
      }
      if (gpFirstBtn) gpFirstBtn.disabled = page <= 1;
      if (gpPrevBtn) gpPrevBtn.disabled = page <= 1;
      if (gpNextBtn) gpNextBtn.disabled = page >= totalPages;
      if (gpLastBtn) gpLastBtn.disabled = page >= totalPages;
      if (gpJumpInput) {
        gpJumpInput.max = String(totalPages);
        gpJumpInput.value = String(page);
      }
    }
  }

  /**
   * Switches view mode: 'list' | 'detail'
   */
  function setMode(mode, { fetch = false, includeLetters = false } = {}) {
    currentMode = mode;

    if (mode === 'list') {
      gameListContainer.style.display = 'block';
      gameDetailContainer.style.display = 'none';

      gameListStatusLine.style.display = 'flex';
      gameDetailBreadcrumb.style.display = 'none';

      gameSortOrderToggleBtn.style.display = 'inline-flex';
      gameBtnGoBack.style.display = 'none';
      activeGame = null;

      const pills = gameAlphabetPillRay.querySelectorAll('.game-alphabet-pill');
      pills.forEach(p => p.classList.toggle('active', p.dataset.letter === currentLetter));

      if (fetch) {
        fetchGamesPage(currentPage, { includeLetters });
        return;
      }
      renderGamesList();
    } else {
      gameListContainer.style.display = 'none';
      gameDetailContainer.style.display = 'flex';

      gameListStatusLine.style.display = 'none';
      gameDetailBreadcrumb.style.display = 'flex';

      gameSortOrderToggleBtn.style.display = 'none';
      gameBtnGoBack.style.display = 'inline-flex';
    }

    updateUrlState();
  }

  /**
   * Opens detail mode for a selected game and populates detail views
   */
  async function openGameDetail(gameItem, cachedDetail = null) {
    if (!gameItem || !gameItem.id) return;

    activeGame = gameItem;
    setMode('detail');

    // Breadcrumb: Letter > Game Title
    const letterKey = getLeadingKey(gameItem.title);
    breadcrumbLetterBtn.textContent = currentLetter === 'ALL' ? 'All' : `Letter "${letterKey}"`;
    breadcrumbGameTitle.textContent = gameItem.title;

    window.scrollTo({ top: 0, behavior: 'smooth' });

    // Populate basic info immediately from list record
    populateGameHeader(gameItem);

    if (cachedDetail && Number(cachedDetail.game?.id) === Number(gameItem.id)) {
      if (cachedDetail.game) {
        Object.assign(activeGame, cachedDetail.game);
        populateGameHeader(cachedDetail.game, cachedDetail.files);
      }
      populateDetailSubsections(cachedDetail);
      return;
    }

    showLoading(true);
    try {
      const res = await fetch(`/api/games-portal/game/${gameItem.id}`, {
        headers: { 'Accept': 'application/json' }
      });
      if (!res.ok) {
        throw new Error('Failed to load game portal details.');
      }
      const json = await res.json();
      const payload = (json && json.data) ? json.data : json;
      activeDetailData = payload;
      populateDetailSubsections(payload);
      if (payload.game) {
        Object.assign(activeGame, payload.game);
        populateGameHeader(payload.game, payload.files);
      }
    } catch (err) {
      console.warn('API detail fetch fallback:', err);
      populateDetailSubsections({
        game: gameItem,
        files: gameItem.downloadable_files || [],
        console_games: [],
        similar_games: []
      });
    } finally {
      showLoading(false);
    }
  }

  /**
   * Populates the Top Game Detail Card: Images, Title, Status Badge, Maker, Console, Year, Categories, Tags
   */
  function populateGameHeader(game, files = null) {
    // 1. Title
    detailGameTitle.textContent = game.title || 'Untitled Game';

    // 2. Collection Status Badge (Backlog / Pending with proper coloring)
    const badgeInfo = getGameBadgeInfo(game);
    detailGameStatusBadge.textContent = badgeInfo.text;
    detailGameStatusBadge.className = `badge-status badge-collection-${badgeInfo.color}`;
    detailGameStatusBadge.style.display = 'inline-flex';

    // 2b. Translation & Player Status Badges (Translation, Downloaded, Played, Won)
    const isTranslation = Number(game.is_translation) === 1 || game.is_translation === true;
    const isDownloaded = Number(game.is_downloaded) === 1 || Number(game.download_count) > 0;
    const isPlayed = Number(game.is_played) === 1;
    const isWon = Number(game.is_won) === 1;

    if (detailTranslationBadge) {
      detailTranslationBadge.style.display = isTranslation ? 'inline-flex' : 'none';
    }
    if (detailDownloadedBadge) {
      detailDownloadedBadge.style.display = isDownloaded ? 'inline-flex' : 'none';
    }
    if (detailPlayedBadge) {
      detailPlayedBadge.style.display = (isDownloaded && isPlayed) ? 'inline-flex' : 'none';
    }
    if (detailWonBadge) {
      detailWonBadge.style.display = (isDownloaded && isPlayed && isWon) ? 'inline-flex' : 'none';
    }

    // 2c. Arcade Web Player Button (Only if user has player read/write permission AND console is_browser_emulable with web_core AND main download exists)
    if (btnPlayGame) {
      const conId = Number(game.console_id || (activeGame && activeGame.console_id) || 0);
      const conObj = ALL_CONSOLES.find(c => Number(c.id) === conId);
      const isEmulable = (Number(game.console_is_browser_emulable) === 1) || (conObj && (Number(conObj.is_browser_emulable) === 1 || conObj.is_browser_emulable === true));
      const useCustomCore = Number(game.uses_custom_core) === 1 && ((game.custom_core || '').trim() !== '');
      const webCore = useCustomCore
        ? (game.custom_core || '').trim()
        : ((game.console_web_core || (conObj && conObj.web_core)) || '').trim();

      const candidateFiles = Array.isArray(files) && files.length > 0 ? files : (game.downloadable_files || (activeGame && activeGame.downloadable_files) || []);
      const mainFile = (candidateFiles || []).find(f => Number(f.is_main) === 1) || ((candidateFiles && candidateFiles.length > 0) ? candidateFiles[0] : null);

      if (CAN_ACCESS_PLAYER && (isEmulable || useCustomCore) && webCore && mainFile && mainFile.id) {
        btnPlayGame.style.display = 'inline-flex';
        btnPlayGame.href = `/player?console_id=${encodeURIComponent(conId)}&game_id=${encodeURIComponent(game.id)}`;
        btnPlayGame.target = '_blank';
        btnPlayGame.rel = 'noopener noreferrer';
        btnPlayGame.title = `Play ${game.title || 'game'} in browser (${webCore})`;
        btnPlayGame.onclick = () => {
          if (detailDownloadedBadge) detailDownloadedBadge.style.display = 'inline-flex';
          if (detailPlayedBadge) detailPlayedBadge.style.display = 'inline-flex';
          if (detailDownloadsCount) {
            const cur = parseInt(detailDownloadsCount.textContent.replace(/,/g, ''), 10) || 0;
            detailDownloadsCount.textContent = (cur + 1).toLocaleString();
          }
          if (activeGame && activeGame.id) {
            detailCache.delete(Number(activeGame.id));
          }
        };
      } else {
        btnPlayGame.style.display = 'none';
        btnPlayGame.removeAttribute('href');
        btnPlayGame.onclick = null;
      }
    }

    // 2c. Global Downloads Count
    const globalDownloads = Number(game.global_download_count !== undefined ? game.global_download_count : (activeGame && activeGame.global_download_count !== undefined ? activeGame.global_download_count : 0));
    if (detailDownloadsCount) {
      detailDownloadsCount.textContent = globalDownloads.toLocaleString();
    }
    if (detailDownloadsText) {
      detailDownloadsText.textContent = globalDownloads === 1 ? 'total download' : 'total downloads';
    }

    // 2d. Player Collection Status
    if (detailPlayerCollectionStatus) {
      if (isDownloaded) {
        let lastDateFormatted = '';
        const dlDate = game.last_download_date || (activeGame && activeGame.last_download_date);
        if (dlDate) {
          lastDateFormatted = ` (Last downloaded: ${escapeHtml(formatFriendlyDate(dlDate))})`;
        }
        detailPlayerCollectionStatus.innerHTML = `<span class="status-in-collection">In collection</span><span class="status-download-time">${lastDateFormatted}</span>`;
      } else {
        detailPlayerCollectionStatus.innerHTML = '<span class="status-not-downloaded">Not downloaded</span>';
      }
    }

    // 2e. Your Progress Toggles (Played / Won)
    if (chkDetailPlayed && chkDetailWon && playedToggleLabel && wonToggleLabel) {
      if (!isDownloaded) {
        chkDetailPlayed.disabled = true;
        chkDetailPlayed.checked = false;
        playedToggleLabel.classList.add('disabled');
        playedToggleLabel.classList.remove('is-active-played');

        chkDetailWon.disabled = true;
        chkDetailWon.checked = false;
        wonToggleLabel.classList.add('disabled');
        wonToggleLabel.classList.remove('is-active-won');

        if (progressHintText) {
          progressHintText.textContent = 'Download game to track progress';
        }
      } else {
        chkDetailPlayed.disabled = false;
        playedToggleLabel.classList.remove('disabled');
        chkDetailPlayed.checked = isPlayed;
        playedToggleLabel.classList.toggle('is-active-played', isPlayed);

        if (isPlayed) {
          chkDetailWon.disabled = false;
          wonToggleLabel.classList.remove('disabled');
          chkDetailWon.checked = isWon;
          wonToggleLabel.classList.toggle('is-active-won', isWon);
          if (progressHintText) {
            progressHintText.textContent = isWon ? 'Game completed & won! ★' : 'In progress';
          }
        } else {
          chkDetailWon.disabled = true;
          chkDetailWon.checked = false;
          wonToggleLabel.classList.add('disabled');
          wonToggleLabel.classList.remove('is-active-won');
          if (progressHintText) {
            progressHintText.textContent = 'Mark as played to unlock Won';
          }
        }
      }

      // If user has read-only access or analytics disabled, disable both toggles
      if (!CAN_WRITE_GAMES || !USE_ANALYTICS) {
        chkDetailPlayed.disabled = true;
        playedToggleLabel.classList.add('disabled');
        chkDetailWon.disabled = true;
        wonToggleLabel.classList.add('disabled');
        if (progressHintText) {
          progressHintText.textContent = !USE_ANALYTICS
            ? 'Analytics disabled for your account'
            : 'Read-only view';
        }
      }
    }

    // 3. Boxart (top left)
    const boxartUrl = formatImageUrl(game.boxart_path, FALLBACK_BOXART, game.updated);
    detailBoxartImg.src = boxartUrl;
    detailBoxartImg.onerror = function() {
      this.onerror = null;
      this.src = FALLBACK_BOXART;
    };

    // 4. Screenshot (below boxart)
    const screenshotUrl = formatImageUrl(game.screenshot_path, FALLBACK_SCREENSHOT, game.updated);
    detailScreenshotImg.src = screenshotUrl;
    detailScreenshotImg.onerror = function() {
      this.onerror = null;
      this.src = FALLBACK_SCREENSHOT;
    };

    // 5. Maker Link (redirects to publishers_portal in detail mode with maker selected)
    const publisherName = game.publisher_name || 'Unknown Publisher';
    detailMakerValue.textContent = publisherName;
    const makerArrow = detailMakerLink ? detailMakerLink.querySelector('svg') : null;
    if (CAN_ACCESS_PUBLISHERS && game.publisher_id && Number(game.publisher_id) > 0) {
      detailMakerLink.href = `/publishers-portal?id=${game.publisher_id}&mode=detail`;
      detailMakerLink.classList.remove('no-link');
      detailMakerLink.removeAttribute('tabindex');
      detailMakerLink.style.pointerEvents = 'auto';
      detailMakerLink.style.cursor = 'pointer';
      detailMakerLink.style.opacity = '1';
      if (makerArrow) makerArrow.style.display = 'inline-block';
    } else {
      detailMakerLink.removeAttribute('href');
      detailMakerLink.classList.add('no-link');
      detailMakerLink.setAttribute('tabindex', '-1');
      detailMakerLink.style.pointerEvents = 'none';
      detailMakerLink.style.cursor = 'default';
      detailMakerLink.style.opacity = '1';
      if (makerArrow) makerArrow.style.display = 'none';
    }

    // 6. Console Link (redirects to consoles_portal in detail mode with console selected)
    const consoleName = game.console_name || 'Unknown Console';
    detailConsoleValue.textContent = consoleName;
    const consoleArrow = detailConsoleLink ? detailConsoleLink.querySelector('svg') : null;
    if (CAN_ACCESS_CONSOLES && game.console_id && Number(game.console_id) > 0) {
      detailConsoleLink.href = `/consoles-portal?id=${game.console_id}&mode=detail`;
      detailConsoleLink.classList.remove('no-link');
      detailConsoleLink.removeAttribute('tabindex');
      detailConsoleLink.style.pointerEvents = 'auto';
      detailConsoleLink.style.cursor = 'pointer';
      detailConsoleLink.style.opacity = '1';
      if (consoleArrow) consoleArrow.style.display = 'inline-block';
    } else {
      detailConsoleLink.removeAttribute('href');
      detailConsoleLink.classList.add('no-link');
      detailConsoleLink.setAttribute('tabindex', '-1');
      detailConsoleLink.style.pointerEvents = 'none';
      detailConsoleLink.style.cursor = 'default';
      detailConsoleLink.style.opacity = '1';
      if (consoleArrow) consoleArrow.style.display = 'none';
    }

    // 6b. Original Name (from original_id)
    if (detailOriginalNameRow && detailOriginalNameValue && detailOriginalNameLink) {
      if (game.original_id && Number(game.original_id) > 0 && game.original_game_title) {
        detailOriginalNameValue.textContent = game.original_game_title;
        detailOriginalNameLink.href = `/games-portal?id=${Number(game.original_id)}&mode=detail`;
        detailOriginalNameLink.onclick = (e) => {
          e.preventDefault();
          openGameDetail({ id: Number(game.original_id) });
        };
        detailOriginalNameRow.style.display = '';
      } else {
        detailOriginalNameValue.textContent = '—';
        detailOriginalNameLink.removeAttribute('href');
        detailOriginalNameLink.onclick = null;
        detailOriginalNameRow.style.display = 'none';
      }
    }

    // 7. Year
    detailYearValue.textContent = game.year ? String(game.year) : '—';

    // 8. Category • Subcategory
    const cat = game.category_name || '';
    const sub = game.subcategory_name || '';
    if (cat && sub) {
      detailCategoryValue.textContent = `${cat} • ${sub}`;
    } else if (cat) {
      detailCategoryValue.textContent = cat;
    } else if (sub) {
      detailCategoryValue.textContent = sub;
    } else {
      detailCategoryValue.textContent = 'Uncategorized';
    }

    // 8b. Language
    const languageName = game.language_name || '';
    if (detailLanguageValue) {
      detailLanguageValue.textContent = languageName !== '' ? languageName : '—';
    }
    if (detailLanguageLink) {
      if (game.language_id && Number(game.language_id) > 0 && languageName !== '') {
        detailLanguageLink.classList.remove('no-link');
        detailLanguageLink.removeAttribute('tabindex');
        detailLanguageLink.style.pointerEvents = 'auto';
        detailLanguageLink.style.cursor = 'pointer';
        detailLanguageLink.style.opacity = '1';
        detailLanguageLink.title = `Filter catalog by ${languageName}`;
      } else {
        detailLanguageLink.classList.add('no-link');
        detailLanguageLink.setAttribute('tabindex', '-1');
        detailLanguageLink.style.pointerEvents = 'none';
        detailLanguageLink.style.cursor = 'default';
        detailLanguageLink.style.opacity = '1';
        detailLanguageLink.removeAttribute('title');
      }
    }

    // 9. Tags (in badge form)
    detailTagsContainer.innerHTML = '';
    const rawTags = (game.tags || '').toString().trim();
    if (rawTags !== '') {
      const tagList = rawTags.split(',').map(t => t.trim()).filter(Boolean);
      if (tagList.length > 0) {
        tagList.forEach(t => {
          const badge = document.createElement('span');
          badge.className = 'game-tag-badge';
          badge.textContent = t;
          detailTagsContainer.appendChild(badge);
        });
      } else {
        detailTagsContainer.innerHTML = '<span style="color: var(--text-dim); font-size: 13px;">No tags</span>';
      }
    } else {
      detailTagsContainer.innerHTML = '<span style="color: var(--text-dim); font-size: 13px;">No tags</span>';
    }

    // 10. Description text (Under tags, justified and arranged around images)
    const comments = (game.comments || '').toString().trim();
    if (comments !== '') {
      detailCommentsText.innerHTML = parseSimpleMarkdown(comments);
      detailCommentsText.style.display = 'block';
      detailCommentsEmpty.style.display = 'none';
    } else {
      detailCommentsText.innerHTML = '';
      detailCommentsText.style.display = 'none';
      detailCommentsEmpty.style.display = 'block';
    }
  }

  /**
   * Populates Subsections: Downloadable Files Box and Dual Recommendation Grids
   */
  function populateDetailSubsections(data) {
    const game = data.game || activeGame || {};

    // 1. Files & Downloads Box (Copied from Console Portal style)
    if (!CAN_WRITE_GAMES) {
      // In readonly mode, do not display any download sections
      detailDownloadsSubsection.style.display = 'none';
      detailFilesList.innerHTML = '';
      if (detailFilesCountBadge) {
        detailFilesCountBadge.textContent = '0 files';
      }
    } else {
      const rawFiles = Array.isArray(data.files) ? data.files : (game.downloadable_files || []);
      // Ensure main download is first on the list
      const files = [...rawFiles].sort((a, b) => Number(b.is_main || 0) - Number(a.is_main || 0));

      // Refresh play button with resolved files list
      populateGameHeader(game, files);

      if (files.length > 0) {
        detailDownloadsSubsection.style.display = 'flex';
        if (detailFilesCountBadge) {
          detailFilesCountBadge.textContent = `${files.length} ${files.length === 1 ? 'file' : 'files'}`;
        }

        const conId = Number(game.console_id || (activeGame && activeGame.console_id) || 0);
        const conObj = ALL_CONSOLES.find(c => Number(c.id) === conId);
        const isEmulable = (Number(game.console_is_browser_emulable) === 1) || (conObj && (Number(conObj.is_browser_emulable) === 1 || conObj.is_browser_emulable === true));
        const useCustomCore = Number(game.uses_custom_core) === 1 && ((game.custom_core || '').trim() !== '');
        const webCore = useCustomCore
          ? (game.custom_core || '').trim()
          : ((game.console_web_core || (conObj && conObj.web_core)) || '').trim();
        const canPlayInBrowser = Boolean(CAN_ACCESS_PLAYER && (isEmulable || useCustomCore) && webCore && game.id);

        detailFilesList.innerHTML = files.map(file => {
          const fileId = file.id;
          const name = file.display_name || file.filename || 'Downloadable Resource';
          const dCount = Number(file.download_count || 0);
          const desc = file.description || file.file_description || (file.file_type ? file.file_type.toUpperCase() : 'Game Asset');
          const downloadTargetAttr = file.storage_provider === 'blackblaze' ? '' : ' target="_blank" rel="noopener noreferrer"';
          const playRowBtnHtml = canPlayInBrowser
            ? `<a href="/player?console_id=${encodeURIComponent(conId)}&game_id=${encodeURIComponent(game.id)}&file_id=${encodeURIComponent(fileId)}" target="_blank" rel="noopener noreferrer" class="btn-file-play-action" onclick="handleRomFilePlayClick()" title="Play ${escapeHtml(name)} in browser (${escapeHtml(webCore)})">
                <svg viewBox="0 0 24 24" fill="currentColor" width="13" height="13">
                  <path d="M8 5v14l11-7z"/>
                </svg>
                <span>Play</span>
              </a>`
            : '';

          return `
            <tr>
              <td>
                <div class="file-cell-main">
                  <svg class="file-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                  </svg>
                  <span class="file-name-code">${escapeHtml(name)}</span>
                </div>
              </td>
              <td>
                <span class="file-desc-text">${escapeHtml(desc)}</span>
              </td>
              <td>
                <span class="file-downloads-pill">${dCount} ${dCount === 1 ? 'download' : 'downloads'}</span>
              </td>
              <td style="text-align: right;">
                <div class="file-action-group">
                  <a href="/download/${encodeURIComponent(fileId)}"${downloadTargetAttr} class="btn-file-download-action" title="Download ${escapeHtml(name)}">
                    <svg viewBox="0 0 20 20" fill="currentColor" width="13" height="13">
                      <path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v8.19l2.72-2.72a.75.75 0 111.06 1.06l-4 4a.75.75 0 01-1.06 0l-4-4a.75.75 0 111.06-1.06l2.72 2.72V3.75A.75.75 0 0110 3zM3.75 14.25a.75.75 0 01.75.75v1.5c0 .138.112.25.25.25h10.5a.25.25 0 00.25-.25v-1.5a.75.75 0 011.5 0v1.5A1.75 1.75 0 0115.25 18H4.75A1.75 1.75 0 013 16.25v-1.5a.75.75 0 01.75-.75z" clip-rule="evenodd"/>
                    </svg>
                    <span>Download</span>
                  </a>
                  ${playRowBtnHtml}
                  <button type="button" class="btn-report-broken-action" onclick="reportBrokenLink(${encodeURIComponent(fileId)}, this)" title="Report broken link" aria-label="Report broken link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="13" height="13">
                      <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                      <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                      <line x1="2" y1="2" x2="22" y2="22"></line>
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          `;
        }).join('');
      } else {
        detailDownloadsSubsection.style.display = 'none';
        detailFilesList.innerHTML = '';
        if (detailFilesCountBadge) {
          detailFilesCountBadge.textContent = '0 files';
        }
      }
    }

  function handleRomFilePlayClick() {
    if (detailDownloadedBadge) detailDownloadedBadge.style.display = 'inline-flex';
    if (detailPlayedBadge) detailPlayedBadge.style.display = 'inline-flex';
    if (detailDownloadsCount) {
      const cur = parseInt(detailDownloadsCount.textContent.replace(/,/g, ''), 10) || 0;
      detailDownloadsCount.textContent = (cur + 1).toLocaleString();
    }
    if (activeGame && activeGame.id) {
      detailCache.delete(Number(activeGame.id));
    }
  }
  window.handleRomFilePlayClick = handleRomFilePlayClick;

  /**
   * Reports a broken link for a downloadable file
   */
  async function reportBrokenLink(fileId, btnElem) {
    if (!fileId || !btnElem || btnElem.classList.contains('reported')) return;

    btnElem.disabled = true;
    btnElem.style.opacity = '0.4';

    try {
      const res = await fetch(`/api/download/${fileId}/report-broken`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ file_id: fileId })
      });

      const json = await res.json();
      if (res.ok && json.success) {
        btnElem.classList.add('reported');
        btnElem.title = 'Reported as broken';
        btnElem.innerHTML = `
          <svg viewBox="0 0 20 20" fill="currentColor" width="13" height="13">
            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
          </svg>
        `;
        if (typeof window.showToast === 'function') {
          window.showToast('Broken link report submitted. Thank you!', 'success');
        }
      } else {
        btnElem.disabled = false;
        btnElem.style.opacity = '1';
        if (typeof window.showToast === 'function') {
          window.showToast((json && json.error) ? json.error : 'Failed to submit report. Please try again.', 'error');
        }
      }
    } catch (err) {
      btnElem.disabled = false;
      btnElem.style.opacity = '1';
      if (typeof window.showToast === 'function') {
        window.showToast('Network error while reporting broken link.', 'error');
      }
    }
  }
  window.reportBrokenLink = reportBrokenLink;

    // 2. Dual Grids - More for this Console (NO "Random..." subtitle, NO "15 titles" badge)
    const consoleName = game.console_name || 'Console';
    consoleGamesPanelTitle.textContent = `More for ${consoleName}`;

    const consoleGames = Array.isArray(data.console_games) ? data.console_games : [];
    renderShowcaseGrid(consoleGamesSubgrid, consoleGames);

    // 3. Dual Grids - Similar Games (NO "Random..." subtitle, NO "15 titles" badge)
    similarGamesPanelTitle.textContent = `Similar Games`;

    const similarGames = Array.isArray(data.similar_games) ? data.similar_games : [];
    renderShowcaseGrid(similarGamesSubgrid, similarGames);
  }

  /**
   * Helper to render cards in the recommendation showcase grids
   */
  function renderShowcaseGrid(container, items) {
    container.innerHTML = '';
    if (!items || items.length === 0) {
      container.innerHTML = `
        <div style="grid-column: 1 / -1; padding: 24px; text-align: center; color: var(--text-dim); font-size: 13px;">
          No titles found.
        </div>
      `;
      return;
    }

    const fragment = document.createDocumentFragment();
    items.forEach(item => {
      const card = document.createElement('a');
      card.className = 'game-mini-card';
      card.href = `/games-portal?id=${item.id}&mode=detail`;
      card.title = `View ${item.title}`;

      const coverUrl = formatImageUrl(item.boxart_path, FALLBACK_BOXART, item.updated);

      card.innerHTML = `
        <div class="game-mini-thumb-slot">
          <img 
            src="${escapeHtml(coverUrl)}" 
            alt="${escapeHtml(item.title)}" 
            class="game-mini-thumb-img" 
            loading="lazy"
            onerror="this.onerror=null; this.src='${FALLBACK_BOXART}';"
          >
        </div>
        <div class="game-mini-title">${escapeHtml(item.title)}</div>
      `;

      card.addEventListener('click', (e) => {
        e.preventDefault();
        openGameDetail(item);
      });

      fragment.appendChild(card);
    });

    container.appendChild(fragment);
  }

  /**
   * Lightbox preview modal handlers
   */
  function openLightbox(src, caption) {
    gameLightboxImg.src = src;
    gameLightboxCaption.textContent = caption || '';
    gameLightboxModal.style.display = 'flex';
  }
  function closeLightbox() {
    gameLightboxModal.style.display = 'none';
    gameLightboxImg.src = '';
  }

  /**
   * Loading overlay display handler
   */
  function showLoading(show) {
    gameLoadingOverlay.style.display = show ? 'flex' : 'none';
  }

  /**
   * Updates browser history URL parameters smoothly
   */
  function updateUrlState() {
    const params = new URLSearchParams();

    if (currentMode === 'detail' && activeGame) {
      params.set('id', activeGame.id);
      params.set('mode', 'detail');
      if (currentLetter !== 'ALL') {
        params.set('letter', currentLetter);
      }
    } else {
      if (currentLetter !== 'ALL') {
        params.set('letter', currentLetter);
      }
      if (currentSearchQuery) {
        params.set('q', currentSearchQuery);
      }
      if (currentConsoleFilter > 0) {
        params.set('console', currentConsoleFilter);
      }
      if (currentCategoryFilter > 0) {
        params.set('category', currentCategoryFilter);
      }
      if (currentSubcategoryFilter > 0) {
        params.set('subcategory', currentSubcategoryFilter);
      }
      if (currentLanguageFilter > 0) {
        params.set('language', currentLanguageFilter);
      }
      if (currentFilterBacklog) params.set('in_backlog', '1');
      if (currentFilterDownloaded) params.set('downloaded', '1');
      if (currentFilterWebEmulated) params.set('web_emulated', '1');
      if (currentFilterTranslation) params.set('translation', '1');
      if (!currentSortAsc) {
        params.set('order', 'desc');
      }
      if (currentPage > 1) {
        params.set('page', String(currentPage));
      }
      if (currentPageSize !== 24) {
        params.set('limit', String(currentPageSize));
      }
    }

    const queryStr = params.toString();
    const newUrl = window.location.pathname + (queryStr ? '?' + queryStr : '');
    window.history.replaceState({
      mode: currentMode,
      gameId: activeGame ? activeGame.id : null,
      letter: currentLetter,
      q: currentSearchQuery,
      console: currentConsoleFilter,
      category: currentCategoryFilter,
      subcategory: currentSubcategoryFilter,
      language: currentLanguageFilter,
      in_backlog: currentFilterBacklog,
      downloaded: currentFilterDownloaded,
      web_emulated: currentFilterWebEmulated,
      translation: currentFilterTranslation,
      sortAsc: currentSortAsc,
      page: currentPage,
      limit: currentPageSize
    }, '', newUrl);
  }

  /**
   * Handles browser back/forward history navigation
   */
  function onPopState(e) {
    const state = e.state;
    if (state) {
      currentLetter = state.letter || 'ALL';
      currentSearchQuery = state.q || '';
      currentConsoleFilter = state.console || 0;
      currentCategoryFilter = state.category || 0;
      currentSubcategoryFilter = state.subcategory || 0;
      currentLanguageFilter = state.language || 0;
      currentFilterBacklog = Boolean(state.in_backlog);
      currentFilterDownloaded = Boolean(state.downloaded);
      currentFilterWebEmulated = Boolean(state.web_emulated);
      currentFilterTranslation = Boolean(state.translation);
      currentSortAsc = state.sortAsc !== false;
      currentPage = Number(state.page) || 1;
      currentPageSize = Number(state.limit) || 24;

      gameSearchInput.value = currentSearchQuery;
      gameClearSearchBtn.style.display = currentSearchQuery ? 'block' : 'none';
      gameConsoleFilter.value = String(currentConsoleFilter);
      gameCategoryFilter.value = String(currentCategoryFilter);
      setupSubcategoryCascade();
      gameSubcategoryFilter.value = String(currentSubcategoryFilter);
      if (gameLanguageFilter) gameLanguageFilter.value = String(currentLanguageFilter);
      if (chkFilterBacklog) chkFilterBacklog.checked = currentFilterBacklog;
      if (chkFilterDownloaded) chkFilterDownloaded.checked = currentFilterDownloaded;
      if (chkFilterWebEmulated) chkFilterWebEmulated.checked = currentFilterWebEmulated;
      if (chkFilterTranslation) chkFilterTranslation.checked = currentFilterTranslation;
      if (gpPageSizeSelect) gpPageSizeSelect.value = String(currentPageSize);

      const pills = gameAlphabetPillRay.querySelectorAll('.game-alphabet-pill');
      pills.forEach(p => p.classList.toggle('active', p.dataset.letter === currentLetter));

      updateActiveFilterStyles();

      if (state.mode === 'detail' && state.gameId) {
        const found = CURRENT_PAGE_GAMES.find(g => Number(g.id) === Number(state.gameId));
        openGameDetail(found || { id: Number(state.gameId) });
        return;
      }
      setMode('list', { fetch: true });
    } else {
      const urlParams = new URLSearchParams(window.location.search);
      currentSearchQuery = urlParams.get('q') || urlParams.get('publisher') || '';
      const urlCon = urlParams.get('console') || urlParams.get('console_id');
      currentConsoleFilter = urlCon ? (Number(urlCon) || 0) : 0;
      const urlCat = urlParams.get('category') || urlParams.get('category_id');
      currentCategoryFilter = urlCat ? (Number(urlCat) || 0) : 0;
      const urlSub = urlParams.get('subcategory') || urlParams.get('subcategory_id');
      currentSubcategoryFilter = urlSub ? (Number(urlSub) || 0) : 0;
      const urlLan = urlParams.get('language') || urlParams.get('language_id');
      currentLanguageFilter = urlLan ? (Number(urlLan) || 0) : 0;
      const urlStatus = (urlParams.get('status') || urlParams.get('collection') || 'all').toLowerCase();
      currentFilterBacklog = (urlParams.get('in_backlog') === '1') || urlStatus === 'backlog';
      currentFilterDownloaded = (urlParams.get('downloaded') === '1') || urlStatus === 'downloaded';
      currentFilterWebEmulated = (urlParams.get('web_emulated') === '1') || urlStatus === 'web_emulated';
      currentFilterTranslation = urlParams.get('translation') === '1';
      currentPage = Math.max(1, Number(urlParams.get('page')) || 1);
      const urlLimit = Number(urlParams.get('limit')) || 24;
      currentPageSize = [24, 48, 96].includes(urlLimit) ? urlLimit : 24;

      gameSearchInput.value = currentSearchQuery;
      gameClearSearchBtn.style.display = currentSearchQuery ? 'block' : 'none';
      gameConsoleFilter.value = String(currentConsoleFilter);
      gameCategoryFilter.value = String(currentCategoryFilter);
      setupSubcategoryCascade();
      gameSubcategoryFilter.value = String(currentSubcategoryFilter);
      if (gameLanguageFilter) gameLanguageFilter.value = String(currentLanguageFilter);
      if (chkFilterBacklog) chkFilterBacklog.checked = currentFilterBacklog;
      if (chkFilterDownloaded) chkFilterDownloaded.checked = currentFilterDownloaded;
      if (chkFilterWebEmulated) chkFilterWebEmulated.checked = currentFilterWebEmulated;
      if (chkFilterTranslation) chkFilterTranslation.checked = currentFilterTranslation;
      if (gpPageSizeSelect) gpPageSizeSelect.value = String(currentPageSize);

      updateActiveFilterStyles();
      setMode('list', { fetch: true });
    }
  }

  /**
   * Parses simple markdown into safe HTML for description sections
   */
  function parseSimpleMarkdown(markdownText) {
    if (!markdownText || typeof markdownText !== 'string') return '';

    const escapeMap = {};
    let escapeCounter = 0;

    const escapedText = markdownText.replace(/\\([^a-zA-Z0-9\s])/g, (match, char) => {
      const key = `\uE000ESC${escapeCounter++}\uE000`;
      const safeChar = char
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
      escapeMap[key] = safeChar;
      return key;
    });

    let safe = escapedText
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');

    safe = safe.replace(/\r\n/g, '\n').replace(/\r/g, '\n');

    const blocks = safe.split(/\n\n+/);
    const htmlBlocks = blocks.map(block => {
      const trimmed = block.trim();
      if (!trimmed) return '';

      const headingMatch = trimmed.match(/^(#{1,6})\s+(.+)$/m);
      if (headingMatch && headingMatch[0].trim() === trimmed) {
        const level = headingMatch[1].length;
        return `<h${level}>${parseInlineMarkdown(headingMatch[2])}</h${level}>`;
      }

      if (/^(---|[*]{3}|_{3})$/.test(trimmed)) {
        return '<hr>';
      }

      if (trimmed.startsWith('&gt; ') || trimmed.startsWith('> ')) {
        const quoteContent = trimmed.split('\n').map(l => l.replace(/^(&gt;|>)\s?/, '')).join('\n');
        return `<blockquote>${parseInlineMarkdown(quoteContent)}</blockquote>`;
      }

      const lines = trimmed.split('\n');
      const isUnordered = lines.every(l => /^[\*\-\+]\s+/.test(l.trim()));
      if (isUnordered) {
        const items = lines.map(l => `<li>${parseInlineMarkdown(l.trim().replace(/^[\*\-\+]\s+/, ''))}</li>`).join('');
        return `<ul>${items}</ul>`;
      }

      const isOrdered = lines.every(l => /^\d+\.\s+/.test(l.trim()));
      if (isOrdered) {
        const items = lines.map(l => `<li>${parseInlineMarkdown(l.trim().replace(/^\d+\.\s+/, ''))}</li>`).join('');
        return `<ol>${items}</ol>`;
      }

      return `<p>${parseInlineMarkdown(trimmed).replace(/\n/g, '<br>')}</p>`;
    });

    let result = htmlBlocks.filter(Boolean).join('');
    result = result.replace(/\uE000ESC\d+\uE000/g, match => escapeMap[match] || match);
    return result;
  }

  function parseInlineMarkdown(str) {
    return str
      .replace(/`([^`]+)`/g, '<code>$1</code>')
      .replace(/(\*\*|__)(.*?)\1/g, '<strong>$2</strong>')
      .replace(/(\*|_)(.*?)\1/g, '<em>$2</em>')
      .replace(/~~(.*?)~~/g, '<del>$1</del>')
      .replace(/\[([^\]]+)\]\(([^)]+)\)/g, (match, text, url) => {
        const cleanUrl = url.trim();
        if (/^(https?:\/\/|\/)/i.test(cleanUrl)) {
          return `<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer">${text}</a>`;
        }
        return text;
      });
  }

  // Initialize once DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
</script>

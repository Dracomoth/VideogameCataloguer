<?php
/**
 * src/Views/player_hub.php
 * Player Hub View - Game Spotlight & Random Pick Discovery Experience.
 *
 * Variables provided by PlayerHubController:
 * @var string $pageTitle
 * @var string $activeNav
 * @var array{
 *   platforms: array<int, array{id: int, name: string}>,
 *   categories: array<int, array{id: int, name: string}>,
 *   subcategories: array<int, array{id: int, name: string, category_id: int}>
 * } $taxonomies
 * @var array<string, mixed> $initialFilters
 * @var int $initialCount
 * @var array<string, mixed>|null $initialGame
 * @var int $initialPlatformId
 */

declare(strict_types=1);

use Vault\Services\View;

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

$platforms = $taxonomies['platforms'] ?? [];
$categories = $taxonomies['categories'] ?? [];
$subcategories = $taxonomies['subcategories'] ?? [];
$canWriteCollection = \Vault\Auth\Auth::canWrite('collection');
$canAccessPlayer = \Vault\Auth\Auth::canRead('player') || \Vault\Auth\Auth::canWrite('player');
?>

<style>
/* --------------------------------------------------------------------------
   Player Hub Scoped Styles
   -------------------------------------------------------------------------- */
.player-hub-wrapper {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 16px 20px 48px;
  max-width: 1400px;
  margin: 0 auto;
  box-sizing: border-box;
}

/* Master Filter Panel */
.hub-filter-card {
  background: rgba(15, 23, 42, 0.75);
  border: 1px solid var(--border, #1e293b);
  border-radius: 8px;
  padding: 16px 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
}

/* Top Action Toolbar */
.hub-toolbar-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
}

.hub-btn-group {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.btn-hub-action {
  height: 34px;
  padding: 0 16px;
  font-size: 12px;
  font-weight: 600;
  border-radius: 4px;
  border: 1px solid var(--border, #1e293b);
  background: #0c121e;
  color: #cbd5e1;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  cursor: pointer;
  outline: none;
  transition: all var(--transition-fast);
  user-select: none;
}
.btn-hub-action:hover {
  background: var(--panel-hover, #1c273e);
  color: #f8fafc;
  border-color: #38bdf8;
}
.btn-hub-action.active {
  background: rgba(56, 189, 248, 0.15);
  border-color: #38bdf8;
  color: #38bdf8;
}

.btn-pick-me {
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
  border: 1px solid #38bdf8;
  color: #ffffff;
  box-shadow: 0 0 12px rgba(56, 189, 248, 0.25);
}
.btn-pick-me:hover {
  background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);
  box-shadow: 0 0 16px rgba(56, 189, 248, 0.45);
}

/* Right-side Count Badge */
.hub-count-pill {
  background: rgba(2, 132, 199, 0.12);
  border: 1px solid rgba(56, 189, 248, 0.35);
  color: #38bdf8;
  font-size: 11px;
  font-weight: 700;
  padding: 5px 14px;
  border-radius: 9999px;
  letter-spacing: 0.03em;
  white-space: nowrap;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  transition: all var(--transition-fast);
}

/* Contains Input Row (Permanently Visible Above Dropdowns) */
.hub-contains-row {
  display: flex;
  align-items: center;
  width: 100%;
}

.criteria-col-contains {
  width: 100%;
}

.contains-input-wrap {
  position: relative;
  flex: 1;
  display: flex;
  align-items: center;
}

.contains-search-icon {
  position: absolute;
  left: 11px;
  top: 50%;
  transform: translateY(-50%);
  color: #64748b;
  font-size: 13px;
  pointer-events: none;
}

.contains-text-input {
  width: 100%;
  height: 36px;
  padding: 0 34px 0 34px;
  font-size: 12.5px;
  font-weight: 500;
  color: #f1f5f9;
  background: var(--surface-alt, #0c121e);
  border: 1px solid var(--border, #1e293b);
  border-radius: 4px;
  outline: none;
  box-sizing: border-box;
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast), background var(--transition-fast);
}

.contains-text-input::placeholder {
  color: #64748b;
  font-weight: 400;
}

.contains-text-input:focus {
  border-color: var(--border-focus, #38bdf8);
  box-shadow: 0 0 0 1px var(--border-focus, #38bdf8), 0 0 12px rgba(56, 189, 248, 0.2);
  background: rgba(12, 18, 30, 0.95);
}

.contains-clear-btn {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  color: #94a3b8;
  font-size: 14px;
  cursor: pointer;
  padding: 2px 6px;
  border-radius: 50%;
  transition: all var(--transition-fast);
}

.contains-clear-btn:hover {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.1);
}

/* Criteria Dropdowns Row */
.hub-criteria-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
  align-items: center;
}
@media (max-width: 900px) {
  .hub-criteria-row {
    grid-template-columns: 1fr;
  }
}

.criteria-col {
  display: flex;
  align-items: center;
  gap: 10px;
}
.criteria-label {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #94a3b8;
  white-space: nowrap;
  min-width: 75px;
}
.criteria-select-wrap {
  position: relative;
  flex: 1;
}
.criteria-select {
  width: 100%;
  height: 34px;
  padding: 0 28px 0 10px;
  font-size: 12px;
  font-weight: 600;
  color: #f1f5f9;
  background: var(--surface-alt, #0c121e);
  border: 1px solid var(--border, #1e293b);
  border-radius: 4px;
  appearance: none;
  -webkit-appearance: none;
  cursor: pointer;
  outline: none;
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
}
.criteria-select:focus {
  border-color: var(--border-focus, #38bdf8);
  box-shadow: 0 0 0 1px var(--border-focus, #38bdf8);
}
.criteria-arrow {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  pointer-events: none;
  color: #64748b;
  font-size: 9px;
}

/* Showcase Header Bar */
.showcase-header-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 10px;
  border-top: 1px solid rgba(30, 41, 59, 0.6);
  font-size: 11px;
}
.showcase-header-title {
  font-weight: 700;
  color: #cbd5e1;
  letter-spacing: 0.03em;
}
.showcase-header-breadcrumbs {
  color: #64748b;
  font-family: var(--font-mono, monospace);
  font-size: 10.5px;
}

/* --------------------------------------------------------------------------
   Game Pick Section: Spotlight Game Card
   -------------------------------------------------------------------------- */
.picked-display-area {
  min-height: 380px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Empty Showcase State */
.showcase-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 60px 20px;
  color: #64748b;
  text-align: center;
}
.showcase-empty-icon {
  font-size: 36px;
  opacity: 0.6;
}
.showcase-empty-text {
  font-size: 12px;
  max-width: 450px;
  line-height: 1.5;
}

/* Spotlight Card Container */
.picked-card-container {
  width: 100%;
  max-width: 980px;
  margin: 10px auto;
  background: linear-gradient(145deg, #131d2e, #0c1421);
  border: 1px solid rgba(56, 189, 248, 0.22);
  border-radius: 12px;
  box-shadow: 0 14px 35px rgba(0, 0, 0, 0.55), 0 0 25px rgba(14, 165, 233, 0.12);
  overflow: hidden;
  display: flex;
  flex-direction: row;
  align-items: stretch;
}

/* Left Media Strip */
.picked-media-strip {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 18px;
  background: #070b14;
  border-right: 1px solid rgba(255, 255, 255, 0.06);
  flex: 0 0 310px;
  align-items: center;
  justify-content: center;
}

/* Fixed Media Box: Box Art */
.fixed-media-box {
  position: relative;
  width: 100%;
  max-width: 275px;
  height: 270px;
  background: #04070e;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 8px;
  box-shadow: inset 0 0 20px rgba(0, 0, 0, 0.7);
  overflow: hidden;
}
.fixed-media-box img {
  max-width: 100% !important;
  max-height: 100% !important;
  width: auto !important;
  height: auto !important;
  object-fit: contain !important;
  display: block;
  margin: auto;
  border-radius: 8px;
  filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.6));
}

/* Fixed Media Box: Gameplay Screenshot */
.fixed-media-screenshot {
  position: relative;
  width: 100%;
  max-width: 275px;
  height: 190px;
  background: #03050a;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 6px;
  box-shadow: inset 0 0 20px rgba(0, 0, 0, 0.85);
  overflow: hidden;
}
.fixed-media-screenshot img {
  max-width: 100% !important;
  max-height: 100% !important;
  width: auto !important;
  height: auto !important;
  object-fit: contain !important;
  display: block;
  margin: auto;
  border-radius: 8px;
}

/* Media Label Badge (Box Art / Screenshot) */
.media-label-badge {
  position: absolute;
  top: 6px;
  left: 6px;
  background: rgba(11, 15, 25, 0.85);
  backdrop-filter: blur(4px);
  color: var(--text-dim, #64748b);
  font-size: 9px;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 3px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  letter-spacing: 0.5px;
  text-transform: uppercase;
  pointer-events: none;
  z-index: 2;
}

/* Right Details Column */
.picked-details {
  padding: 24px;
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  min-height: 100%;
}

/* Badges Strip */
.picked-badge-strip {
  display: flex;
  flex-wrap: nowrap;
  overflow-x: auto;
  overflow-y: hidden;
  gap: 8px;
  height: 28px;
  min-height: 28px;
  max-height: 28px;
  margin-bottom: 24px;
  align-items: center;
  scrollbar-width: none;
}
.picked-badge-strip::-webkit-scrollbar {
  display: none;
}

.tag-pill {
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  padding: 3px 10px;
  border-radius: 20px;
  background: rgba(255, 255, 255, 0.08);
  color: #cbd5e1;
  white-space: nowrap;
  flex-shrink: 0;
}
.tag-platform {
  background: rgba(0, 168, 255, 0.18);
  color: #38bdf8;
  border: 1px solid rgba(56, 189, 248, 0.3);
}
.tag-status-owned {
  background: rgba(16, 185, 129, 0.18);
  color: #34d399;
  border: 1px solid rgba(52, 211, 153, 0.3);
}
.tag-status-backlog {
  background: rgba(148, 163, 184, 0.18);
  color: #cbd5e1;
}
.tag-core {
  background: rgba(147, 51, 234, 0.2);
  color: #d8b4fe;
  border: 1px solid rgba(168, 85, 247, 0.35);
}
.tag-translation {
  background: rgba(20, 184, 166, 0.18);
  color: #2dd4bf;
  border: 1px solid rgba(20, 184, 166, 0.35);
}

/* Header Group: Centered Title & Meta Info Line with balanced spacing */
.picked-header-group {
  width: 100%;
  margin-bottom: 16px;
  text-align: center;
}

.picked-title {
  font-size: 24px;
  font-weight: 700;
  color: #f8fafc;
  line-height: 1.25;
  margin: 0 0 6px 0;
  text-align: center !important;
  width: 100%;
}

.picked-meta {
  font-size: 13px;
  color: #94a3b8;
  line-height: 1.4;
  margin: 0;
  text-align: center !important;
  width: 100%;
}

/* Flexible Body Content Container for Notes, Tags, and Download Button */
.picked-body-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  width: 100%;
  overflow-y: auto;
  padding-right: 4px;
}

/* Personal Notes: content only, justified, no border or decoration */
.picked-notes {
  font-size: 13px;
  color: #cbd5e1;
  line-height: 1.6;
  text-align: justify;
  margin: 0 0 14px 0;
  background: transparent !important;
  border: none !important;
  padding: 0 !important;
  border-radius: 0 !important;
  box-shadow: none !important;
  max-width: 100% !important;
}

/* Tags Row: aligned to the left with previous text */
.picked-tags-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  margin: 0 0 16px 0;
  text-align: left;
}
.game-tag-badge {
  font-size: 11px;
  font-weight: 600;
  color: #93c5fd;
  background: rgba(30, 58, 138, 0.35);
  border: 1px solid rgba(59, 130, 246, 0.35);
  padding: 3px 9px;
  border-radius: 4px;
  display: inline-flex;
  align-items: center;
  letter-spacing: 0.2px;
}

/* Download Row */
.picked-download-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 0 0 16px 0;
}
.btn-hub-download {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  background: linear-gradient(135deg, #10b981, #059669);
  border: 1px solid #34d399;
  color: #ffffff;
  font-size: 12.5px;
  font-weight: 700;
  padding: 7px 16px;
  border-radius: 5px;
  text-decoration: none;
  cursor: pointer;
  box-shadow: 0 3px 12px rgba(16, 185, 129, 0.3);
  transition: all var(--transition-fast);
  align-self: flex-start;
}
.btn-hub-download:hover {
  background: linear-gradient(135deg, #059669, #047857);
  box-shadow: 0 5px 16px rgba(16, 185, 129, 0.45);
  transform: translateY(-1px);
  color: #ffffff;
}
.btn-hub-play {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
  border: 1px solid rgba(56, 189, 248, 0.5);
  color: #ffffff !important;
  font-size: 12.5px;
  font-weight: 700;
  padding: 7px 16px;
  border-radius: 5px;
  text-decoration: none;
  cursor: pointer;
  box-shadow: 0 3px 12px rgba(2, 132, 199, 0.35);
  transition: all var(--transition-fast);
  align-self: flex-start;
}
.btn-hub-play:hover {
  background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
  box-shadow: 0 5px 18px rgba(14, 165, 233, 0.5);
  transform: translateY(-1px);
  color: #ffffff !important;
  border-color: rgba(56, 189, 248, 0.8);
}
.btn-hub-play svg {
  transition: transform 0.2s ease;
  flex-shrink: 0;
}
.btn-hub-play:hover svg {
  transform: scale(1.15);
}
.hub-not-in-collection-label {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: #94a3b8;
  background: rgba(148, 163, 184, 0.12);
  border: 1px solid rgba(148, 163, 184, 0.25);
  padding: 6px 14px;
  border-radius: 5px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.3px;
  align-self: flex-start;
}

/* Bottom Bar of Picked Card */
.picked-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 16px;
  border-top: 1px solid rgba(255, 255, 255, 0.05);
  margin-top: auto;
}

.btn-reroll {
  background: #0284c7;
  border: 1px solid #38bdf8;
  color: #ffffff;
  height: 32px;
  padding: 0 14px;
  font-size: 11.5px;
  font-weight: 700;
  border-radius: 4px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  transition: all var(--transition-fast);
}
.btn-reroll:hover {
  background: #0369a1;
  box-shadow: 0 0 12px rgba(56, 189, 248, 0.35);
}

.record-id-badge {
  font-size: 11px;
  color: #64748b;
  font-family: var(--font-mono, monospace);
}

/* --------------------------------------------------------------------------
   Others Section: Collapsible Matching Gallery Drawer
   -------------------------------------------------------------------------- */
.others-section-wrapper {
  max-width: 980px;
  width: 100%;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.picked-toggle-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: #38bdf8;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
  background: rgba(15, 23, 42, 0.8);
  border: 1px solid rgba(56, 189, 248, 0.35);
  border-radius: 9999px;
  padding: 7px 20px;
  transition: all var(--transition-fast);
  user-select: none;
}
.picked-toggle-link:hover {
  background: var(--panel-hover, #1c273e);
  color: #ffffff;
  border-color: #38bdf8;
  box-shadow: 0 0 12px rgba(56, 189, 248, 0.25);
}

.picked-results-drawer {
  display: none;
  width: 100%;
  margin-top: 14px;
  background: rgba(12, 18, 30, 0.95);
  border: 1px solid var(--border, #1e293b);
  border-radius: 8px;
  padding: 18px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
}
.picked-results-drawer.open {
  display: block;
}

.picked-gallery-grid {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 12px;
  max-height: 480px;
  overflow-y: auto;
  padding-right: 6px;
}
@media (max-width: 1100px) {
  .picked-gallery-grid {
    grid-template-columns: repeat(4, 1fr);
  }
}
@media (max-width: 768px) {
  .picked-gallery-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}
@media (max-width: 480px) {
  .picked-gallery-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

/* Gallery Small Card */
.gallery-card-thumb {
  display: flex;
  flex-direction: column;
  background: #090e17;
  border: 1px solid var(--border, #1e293b);
  border-radius: 6px;
  padding: 6px;
  cursor: pointer;
  transition: transform var(--transition-fast), border-color var(--transition-fast);
  user-select: none;
}
.gallery-card-thumb:hover {
  transform: translateY(-2px);
  border-color: #38bdf8;
}
.gallery-card-thumb.active-pick {
  border-color: #38bdf8;
  box-shadow: 0 0 10px rgba(56, 189, 248, 0.3);
  background: rgba(56, 189, 248, 0.08);
}

.thumb-image-wrap {
  width: 100%;
  height: 95px;
  background: #0d1522;
  border-radius: 4px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}
.thumb-image-wrap img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
}

.thumb-title {
  font-size: 11px;
  font-weight: 600;
  color: #cbd5e1;
  margin-top: 6px;
  line-height: 1.25;
  text-align: center;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 26px;
}

/* --------------------------------------------------------------------------
   Mobile Viewport Responsive Rules (Scoped strictly to Player Hub)
   -------------------------------------------------------------------------- */
@media (max-width: 860px) {
  .player-hub-wrapper {
    padding: 10px 8px 32px;
    gap: 12px;
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    box-sizing: border-box;
  }

  /* Filter Card on Mobile */
  .hub-filter-card {
    padding: 12px 10px;
    gap: 10px;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    min-width: 0;
  }

  .hub-toolbar-row {
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    width: 100%;
    box-sizing: border-box;
  }

  .hub-btn-group {
    display: flex;
    width: 100%;
    gap: 8px;
    box-sizing: border-box;
  }

  .hub-btn-group .btn-hub-action {
    flex: 1;
    justify-content: center;
    padding: 0 8px;
    height: 36px;
    font-size: 12px;
  }

  .hub-count-pill {
    align-self: center;
    margin: 0 auto;
    font-size: 11px;
    padding: 4px 12px;
  }

  .hub-criteria-row {
    grid-template-columns: 1fr;
    gap: 8px;
    width: 100%;
    box-sizing: border-box;
    min-width: 0;
  }

  .criteria-col {
    width: 100%;
    box-sizing: border-box;
    min-width: 0;
  }

  .criteria-label {
    min-width: 70px;
    font-size: 10.5px;
  }

  .criteria-select-wrap {
    flex: 1;
    min-width: 0;
    box-sizing: border-box;
  }

  .criteria-select {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    height: 34px;
    font-size: 12px;
  }

  .showcase-header-bar {
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    width: 100%;
    box-sizing: border-box;
    min-width: 0;
    padding-top: 8px;
  }

  .showcase-header-breadcrumbs {
    white-space: normal;
    word-break: break-word;
    font-size: 10px;
    line-height: 1.35;
  }

  /* Spotlight Card on Mobile */
  .picked-display-area {
    min-height: auto;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    min-width: 0;
  }

  .picked-card-container {
    flex-direction: column !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
    margin: 4px auto !important;
    overflow: hidden !important;
    border-radius: 10px;
  }

  /* Media Column on Mobile: Centered, Contained, Never Overflowing */
  .picked-media-strip {
    border-right: none !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
    flex: none !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
    padding: 14px 10px !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 12px !important;
  }

  .fixed-media-box {
    width: 100% !important;
    max-width: min(280px, 100%) !important;
    height: 250px !important;
    margin: 0 auto !important;
    box-sizing: border-box !important;
    padding: 6px !important;
  }

  .fixed-media-screenshot {
    width: 100% !important;
    max-width: min(280px, 100%) !important;
    height: 180px !important;
    margin: 0 auto !important;
    box-sizing: border-box !important;
    padding: 6px !important;
  }

  /* Details Column on Mobile */
  .picked-details {
    padding: 16px 12px !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
    flex: none !important;
  }

  /* Badges Strip on Mobile: Smooth Horizontal Swipe without Parent Expansion */
  .picked-badge-strip {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
    overflow-x: auto !important;
    overflow-y: hidden !important;
    -webkit-overflow-scrolling: touch !important;
    display: flex !important;
    flex-wrap: nowrap !important;
    margin-bottom: 14px !important;
    gap: 6px !important;
    padding-bottom: 2px !important;
    height: 26px !important;
    min-height: 26px !important;
    max-height: 26px !important;
  }

  .tag-pill {
    font-size: 10px !important;
    padding: 2.5px 8px !important;
  }

  /* Header Group: Title & Meta Info Centered */
  .picked-header-group {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
    margin-bottom: 12px !important;
    text-align: center !important;
  }

  .picked-title {
    font-size: 19px !important;
    line-height: 1.25 !important;
    word-break: break-word !important;
    overflow-wrap: break-word !important;
    margin: 0 0 5px 0 !important;
    width: 100% !important;
    max-width: 100% !important;
    text-align: center !important;
  }

  .picked-meta {
    font-size: 12px !important;
    line-height: 1.4 !important;
    word-break: break-word !important;
    overflow-wrap: break-word !important;
    white-space: normal !important;
    width: 100% !important;
    max-width: 100% !important;
    text-align: center !important;
  }

  /* Content Body on Mobile */
  .picked-body-content {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
    padding-right: 0 !important;
  }

  .picked-notes {
    font-size: 12.5px !important;
    line-height: 1.55 !important;
    margin: 0 0 12px 0 !important;
    word-break: break-word !important;
    overflow-wrap: break-word !important;
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    text-align: justify !important;
  }

  .picked-tags-row {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
    gap: 5px !important;
    margin: 0 0 12px 0 !important;
  }

  .game-tag-badge {
    font-size: 10.5px !important;
    padding: 2.5px 8px !important;
    word-break: break-word !important;
  }

  .picked-download-row {
    margin: 0 0 14px 0 !important;
    width: 100% !important;
    box-sizing: border-box !important;
  }

  .btn-hub-download,
  .btn-hub-play {
    font-size: 12px !important;
    padding: 6px 14px !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
  }

  .hub-not-in-collection-label {
    font-size: 11.5px !important;
    padding: 5px 12px !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
  }

  /* Bottom Actions on Mobile: Re-roll button full width */
  .picked-actions {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
    flex-direction: column !important;
    align-items: stretch !important;
    gap: 8px !important;
    padding-top: 10px !important;
  }

  .btn-reroll {
    width: 100% !important;
    justify-content: center !important;
    height: 36px !important;
    font-size: 12px !important;
  }

  .record-id-badge {
    text-align: center !important;
    font-size: 10.5px !important;
  }

  /* Others Drawer on Mobile */
  .others-section-wrapper {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
  }

  .picked-toggle-link {
    width: 100% !important;
    max-width: 280px !important;
    justify-content: center !important;
    box-sizing: border-box !important;
  }

  .picked-results-drawer {
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    padding: 10px 8px !important;
  }

  .picked-gallery-grid {
    grid-template-columns: repeat(2, 1fr) !important;
    gap: 8px !important;
    padding-right: 0 !important;
  }
}

/* Extra small smartphones (<= 400px width) */
@media (max-width: 400px) {
  .player-hub-wrapper {
    padding: 8px 5px 28px;
  }

  .fixed-media-box {
    max-width: 240px !important;
    height: 220px !important;
  }

  .fixed-media-screenshot {
    max-width: 240px !important;
    height: 160px !important;
  }

  .picked-title {
    font-size: 17px !important;
  }
}
/* Collapsible Advanced Filters */
.hub-advanced-filters-wrap {
  margin-top: 12px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.btn-hub-advanced-toggle {
  align-self: flex-start;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 5px 12px;
  border-radius: 999px;
  border: 1px solid rgba(148, 163, 184, 0.25);
  background: rgba(15, 23, 42, 0.6);
  color: #cbd5e1;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.btn-hub-advanced-toggle:hover {
  background: rgba(30, 41, 59, 0.9);
  border-color: rgba(56, 189, 248, 0.45);
  color: #fff;
}
.btn-hub-advanced-toggle.has-active {
  border-color: rgba(56, 189, 248, 0.55);
  color: #7dd3fc;
}
.hub-adv-chevron {
  display: inline-block;
  font-size: 10px;
  transition: transform 0.18s ease;
}
.btn-hub-advanced-toggle[aria-expanded="true"] .hub-adv-chevron {
  transform: rotate(180deg);
}
.hub-adv-badge {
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
.hub-advanced-filters-panel {
  display: none;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid rgba(148, 163, 184, 0.18);
  background: rgba(15, 23, 42, 0.55);
}
.hub-advanced-filters-panel.is-open {
  display: flex;
}
.hub-adv-checkbox-pill {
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
.hub-adv-checkbox-pill:hover {
  border-color: rgba(56, 189, 248, 0.45);
  color: #fff;
}
.hub-adv-checkbox-pill:has(input:checked) {
  background: rgba(56, 189, 248, 0.16);
  border-color: rgba(56, 189, 248, 0.55);
  color: #e0f2fe;
}
.hub-adv-checkbox-pill input[type="checkbox"] {
  accent-color: #38bdf8;
  width: 15px;
  height: 15px;
  margin: 0;
  cursor: pointer;
}
</style>

<div class="player-hub-wrapper">

  <!-- ========================================================================
       TOP SEARCH & CRITERIA FORM
       ======================================================================== -->
  <div class="hub-filter-card">

    <!-- Action Toolbar Row -->
    <div class="hub-toolbar-row">
      <div class="hub-btn-group">
        <button type="button" class="btn-hub-action" onclick="resetCriteria()" title="Clear all search filters">
          ↺ Reset
        </button>
        <button type="button" class="btn-hub-action btn-pick-me" onclick="pickGame()" title="Randomly select game from matching titles">
          🎲 Pick For Me
        </button>
      </div>

      <!-- Live Matching Titles Count Display -->
      <span id="matchCountBadge" class="hub-count-pill">
        <?= number_format($initialCount) ?> Titles Found
      </span>
    </div>

    <!-- Contains Keyword Search Field Row (Permanently Visible Above Dropdowns) -->
    <div class="hub-contains-row">
      <div class="criteria-col criteria-col-contains">
        <label class="criteria-label" for="hubContainsInput">Contains</label>
        <div class="contains-input-wrap">
          <span class="contains-search-icon">🔍</span>
          <input type="text"
                 id="hubContainsInput"
                 class="contains-text-input"
                 placeholder="Filter by name, tags or comments..."
                 value="<?= View::e($initialFilters['q'] ?? '') ?>"
                 oninput="onContainsInput(this.value)"
                 onkeydown="if(event.key === 'Enter'){ event.preventDefault(); onContainsEnter(); }"
                 autocomplete="off">
          <button type="button"
                  id="btnContainsClear"
                  class="contains-clear-btn"
                  onclick="clearContainsInput()"
                  title="Clear text"
                  style="<?= empty($initialFilters['q']) ? 'display: none;' : '' ?>">✕</button>
        </div>
      </div>
    </div>

    <!-- Filter Criteria Row: Platform, Category, Subcategory -->
    <div class="hub-criteria-row">
      <!-- 1. Platform Filter -->
      <div class="criteria-col">
        <label class="criteria-label" for="platformSelect">Platform</label>
        <div class="criteria-select-wrap">
          <select id="platformSelect" class="criteria-select" onchange="onCriteriaChange()">
            <option value="">All Platforms</option>
            <?php foreach ($platforms as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= $initialPlatformId === (int)$p['id'] ? 'selected' : '' ?>>
                <?= View::e($p['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <span class="criteria-arrow">▼</span>
        </div>
      </div>

      <!-- 2. Category Filter -->
      <div class="criteria-col">
        <label class="criteria-label" for="categorySelect">Category</label>
        <div class="criteria-select-wrap">
          <select id="categorySelect" class="criteria-select" onchange="onCategoryChange()">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>">
                <?= View::e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <span class="criteria-arrow">▼</span>
        </div>
      </div>

      <!-- 3. Subcategory Filter -->
      <div class="criteria-col">
        <label class="criteria-label" for="subcategorySelect">Subcategory</label>
        <div class="criteria-select-wrap">
          <select id="subcategorySelect" class="criteria-select" onchange="onCriteriaChange()">
            <option value="">All Subcategories</option>
            <?php foreach ($subcategories as $sub): ?>
              <option value="<?= (int)$sub['id'] ?>" data-cat="<?= (int)$sub['category_id'] ?>">
                <?= View::e($sub['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <span class="criteria-arrow">▼</span>
        </div>
      </div>
    </div>

    <!-- Collapsible Advanced Filters (collapsed by default) -->
    <div class="hub-advanced-filters-wrap">
      <button
        type="button"
        id="btnToggleHubAdvanced"
        class="btn-hub-advanced-toggle"
        onclick="toggleHubAdvancedFilters()"
        aria-expanded="false"
        aria-controls="hubAdvancedFiltersPanel"
      >
        <span class="hub-adv-chevron">▾</span>
        <span>Advanced Filters</span>
        <span id="hubAdvancedBadge" class="hub-adv-badge">0</span>
      </button>

      <div id="hubAdvancedFiltersPanel" class="hub-advanced-filters-panel" role="region" aria-label="Advanced Filters">
        <label class="hub-adv-checkbox-pill" for="hubChkBacklog">
          <input type="checkbox" id="hubChkBacklog" onchange="onCriteriaChange()" <?= !empty($initialFilters['in_backlog']) ? 'checked' : '' ?>>
          <span>In Backlog</span>
        </label>
        <label class="hub-adv-checkbox-pill" for="hubChkDownloaded">
          <input type="checkbox" id="hubChkDownloaded" onchange="onCriteriaChange()" <?= !empty($initialFilters['downloaded']) ? 'checked' : '' ?>>
          <span>Downloaded</span>
        </label>
        <label class="hub-adv-checkbox-pill" for="hubChkWebEmulated">
          <input type="checkbox" id="hubChkWebEmulated" onchange="onCriteriaChange()" <?= !empty($initialFilters['web_emulated']) ? 'checked' : '' ?>>
          <span>Web Emulated</span>
        </label>
        <label class="hub-adv-checkbox-pill" for="hubChkTranslation">
          <input type="checkbox" id="hubChkTranslation" onchange="onCriteriaChange()" <?= !empty($initialFilters['translation']) ? 'checked' : '' ?>>
          <span>Translation</span>
        </label>
      </div>
    </div>

    <!-- Showcase Status Breadcrumbs Bar -->
    <div class="showcase-header-bar">
      <span class="showcase-header-title">Game Library Showcase</span>
      <span id="activeFilterBreadcrumbs" class="showcase-header-breadcrumbs">
        Platform: ALL | Category: ALL | Subcat: ALL
      </span>
    </div>

  </div>

  <!-- ========================================================================
       GAME PICK SECTION (Spotlight Game Card)
       ======================================================================== -->
  <div class="picked-display-area" id="pickedDisplayArea">
    <?php if ($initialGame): ?>
      <div class="picked-card-container" id="spotlightCard" data-game-id="<?= (int)$initialGame['id'] ?>">
        <!-- Left Side: Box Art & Screenshot (Fixed size boxes with fallback) -->
        <div class="picked-media-strip">
          <div class="fixed-media-box">
            <span class="media-label-badge">BOX ART</span>
            <img id="cardBoxArt"
                 src="<?= View::e(View::assetUrl($initialGame['boxart_path'], $initialGame['updated'] ?? null)) ?>"
                 alt="<?= View::e($initialGame['title']) ?>"
                 onerror="this.src='/images/support/no_cover.jpg'">
          </div>

          <div class="fixed-media-screenshot">
            <span class="media-label-badge">SCREENSHOT</span>
            <img id="cardScreenshot"
                 src="<?= View::e(View::assetUrl($initialGame['screenshot_path'], $initialGame['updated'] ?? null)) ?>"
                 alt="<?= View::e($initialGame['title']) ?>"
                 onerror="this.src='/images/support/no_screen.jpg'">
          </div>
        </div>

        <!-- Right Side: Metadata, Badges, Title, Meta String -->
        <div class="picked-details">
          <div class="picked-badge-strip" id="cardBadges">
            <!-- Platform / Console Badge -->
            <?php if (!empty($initialGame['console_name'])): ?>
              <span class="tag-pill tag-platform"><?= View::e($initialGame['console_name']) ?></span>
            <?php endif; ?>

            <!-- Console Type Badge -->
            <?php if (!empty($initialGame['console_type_name'])): ?>
              <span class="tag-pill" style="background-color: <?= View::e($initialGame['badge_bg_color']) ?>; color: <?= View::e($initialGame['badge_font_color']) ?>; border: 1px solid <?= View::e($initialGame['badge_font_color']) ?>44;">
                <?= View::e($initialGame['console_type_name']) ?>
              </span>
            <?php endif; ?>

            <!-- Collection Status Badge -->
            <?php if (!empty($initialGame['in_collection'])): ?>
              <span class="tag-pill tag-status-owned">IN COLLECTION</span>
            <?php else: ?>
              <span class="tag-pill tag-status-backlog">IN BACKLOG</span>
            <?php endif; ?>

            <!-- Language Badge -->
            <?php if (!empty($initialGame['language_name'])): ?>
              <span class="tag-pill"><?= strtoupper(View::e($initialGame['language_name'])) ?></span>
            <?php endif; ?>

            <!-- Translation Badge -->
            <?php if (!empty($initialGame['is_translation'])): ?>
              <span class="tag-pill tag-translation">TRANSLATION</span>
            <?php endif; ?>
          </div>

          <!-- Centered Header Group: Title & Meta Info Line -->
          <div class="picked-header-group">
            <h2 class="picked-title" id="cardTitle"><?= View::e($initialGame['title']) ?></h2>
            <div class="picked-meta" id="cardMeta"><?= View::e($initialGame['meta_string']) ?></div>
          </div>

          <!-- Flexible Body Content: Notes, Tags, Download Action -->
          <div class="picked-body-content">
            <?php 
              $comments = trim((string)($initialGame['comments'] ?? ''));
              $tagsStr = trim((string)($initialGame['tags'] ?? ''));
              $tagsList = $tagsStr !== '' ? array_filter(array_map('trim', explode(',', $tagsStr))) : [];
              $downloadFileId = $initialGame['download_file_id'] ?? null;
              $hasDownloadFiles = !empty($initialGame['has_download_files']);
              $inCollection = !empty($initialGame['in_collection']);
            ?>

            <?php if ($comments !== ''): ?>
              <div class="picked-notes" id="cardNotes"><?= nl2br(View::e($comments)) ?></div>
            <?php endif; ?>

            <?php if (!empty($tagsList)): ?>
              <div class="picked-tags-row" id="cardTags">
                <?php foreach ($tagsList as $tag): ?>
                  <span class="game-tag-badge"><?= View::e($tag) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div class="picked-download-row" id="cardDownloadRow">
              <?php if ($canWriteCollection && $downloadFileId): ?>
                <?php $dlTargetAttr = (($initialGame['download_storage_provider'] ?? '') === 'blackblaze') ? '' : ' target="_blank" rel="noopener noreferrer"'; ?>
                <a href="/download/<?= (int)$downloadFileId ?>"<?= $dlTargetAttr ?> class="btn-hub-download" id="cardDownloadBtn" title="Download ROM">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                  </svg>
                  <span>Download</span>
                </a>
              <?php endif; ?>

              <?php 
                $isEmulable = !empty($initialGame['is_browser_emulable']);
                $useCustomCore = !empty($initialGame['uses_custom_core']) && trim((string)($initialGame['custom_core'] ?? '')) !== '';
                $webCore = trim((string)($initialGame['web_core'] ?? ''));
                $playFileId = $initialGame['main_file_id'] ?? $downloadFileId;
              ?>
              <?php if ($canAccessPlayer && ($isEmulable || $useCustomCore) && $webCore !== '' && $playFileId): ?>
                <a href="/player?console_id=<?= (int)$initialGame['console_id'] ?>&game_id=<?= (int)$initialGame['id'] ?>" target="_blank" rel="noopener noreferrer" class="btn-hub-play" id="cardPlayBtn" title="Play <?= View::e($initialGame['title'] ?? 'Game') ?> on Browser">
                  <svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14">
                    <path d="M8 5v14l11-7z"/>
                  </svg>
                  <span>Play on browser</span>
                </a>
              <?php endif; ?>

              <?php if (!$downloadFileId && (!$canAccessPlayer || !$isEmulable || $webCore === '' || !$playFileId) && !$hasDownloadFiles && !$inCollection): ?>
                <span class="hub-not-in-collection-label" id="cardNotInCollection">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                  </svg>
                  Not in collection
                </span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Bottom Row: Re-roll button & Record ID -->
          <div class="picked-actions">
            <button type="button" class="btn-reroll" onclick="reRollGame()">
              🎲 Re-roll Another
            </button>
            <span class="record-id-badge" id="cardRecordId">
              Database Record #<?= (int)$initialGame['id'] ?>
            </span>
          </div>
        </div>
      </div>
    <?php else: ?>
      <!-- Empty Showcase State -->
      <div class="showcase-empty-state" id="emptyShowcase">
        <span class="showcase-empty-icon">🎮</span>
        <p class="showcase-empty-text">
          Standard selector initialized via Backend API. Ready to connect the game cover grid.
        </p>
      </div>
    <?php endif; ?>
  </div>

  <!-- ========================================================================
       OTHERS SECTION (Matching Games Gallery Grid)
       ======================================================================== -->
  <div class="others-section-wrapper">
    <!-- Collapsible Toggle Button -->
    <button type="button" id="btnToggleOthers" class="picked-toggle-link" onclick="toggleOthers()">
      ▾ View all matching titles (<?= number_format($initialCount) ?>)
    </button>

    <!-- Collapsible Drawer -->
    <div id="othersDrawer" class="picked-results-drawer">
      <div id="galleryGrid" class="picked-gallery-grid">
        <!-- Dynamically populated via JavaScript -->
      </div>
    </div>
  </div>

</div>

<script>
/**
 * Master Subcategories Data for dynamic category cascade
 */
const ALL_SUBCATEGORIES = <?= json_encode($subcategories, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
const CAN_WRITE_COLLECTION = <?= json_encode($canWriteCollection) ?>;
const CAN_ACCESS_PLAYER = <?= json_encode($canAccessPlayer) ?>;

// State management
let searchDebounceTimer = null;
let currentSearchQuery = '<?= addslashes($initialFilters['q'] ?? '') ?>';
let isOthersOpen = false;
let galleryLoaded = false;
let currentPickedId = <?= !empty($initialGame['id']) ? (int)$initialGame['id'] : 'null' ?>;

document.addEventListener('DOMContentLoaded', () => {
  updateHubAdvancedBadge();
  updateShowcaseBreadcrumb();
});

function toggleHubAdvancedFilters() {
  const btn = document.getElementById('btnToggleHubAdvanced');
  const panel = document.getElementById('hubAdvancedFiltersPanel');
  if (!btn || !panel) return;
  const isOpen = panel.classList.toggle('is-open');
  btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
}

function updateHubAdvancedBadge() {
  const btn = document.getElementById('btnToggleHubAdvanced');
  const badge = document.getElementById('hubAdvancedBadge');
  const count = ['hubChkBacklog', 'hubChkDownloaded', 'hubChkWebEmulated', 'hubChkTranslation']
    .reduce((acc, id) => {
      const el = document.getElementById(id);
      return acc + (el && el.checked ? 1 : 0);
    }, 0);
  if (btn) btn.classList.toggle('has-active', count > 0);
  if (badge) {
    badge.textContent = String(count);
    badge.style.display = count > 0 ? 'inline-flex' : 'none';
  }
}

/**
 * Returns current criteria filters object from DOM inputs.
 */
function getActiveFilters() {
  const containsInput = document.getElementById('hubContainsInput');
  const qVal = containsInput ? containsInput.value.trim() : currentSearchQuery.trim();
  const isChecked = (id) => {
    const el = document.getElementById(id);
    return el && el.checked ? '1' : '';
  };

  return {
    platform_id: document.getElementById('platformSelect').value || '',
    category_id: document.getElementById('categorySelect').value || '',
    subcategory_id: document.getElementById('subcategorySelect').value || '',
    q: qVal,
    in_backlog: isChecked('hubChkBacklog'),
    downloaded: isChecked('hubChkDownloaded'),
    web_emulated: isChecked('hubChkWebEmulated'),
    translation: isChecked('hubChkTranslation'),
  };
}

/**
 * Resets all search filters and criteria to initial state.
 */
function resetCriteria() {
  document.getElementById('platformSelect').value = '';
  document.getElementById('categorySelect').value = '';

  const containsInput = document.getElementById('hubContainsInput');
  if (containsInput) {
    containsInput.value = '';
  }
  const clearBtn = document.getElementById('btnContainsClear');
  if (clearBtn) {
    clearBtn.style.display = 'none';
  }
  currentSearchQuery = '';

  ['hubChkBacklog', 'hubChkDownloaded', 'hubChkWebEmulated', 'hubChkTranslation'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.checked = false;
  });
  updateHubAdvancedBadge();

  // Reset subcategory dropdown to all
  onCategoryChange();

  updateMatchCount();
  updateShowcaseBreadcrumb();

  // Re-pick from reset pool
  pickGame();

  if (window.showToast) {
    window.showToast('All search filters reset.', 'info');
  }
}

/**
 * Handles text input in Contains box with debounce and real-time count sync.
 */
function onContainsInput(val) {
  currentSearchQuery = val;

  const clearBtn = document.getElementById('btnContainsClear');
  if (clearBtn) {
    clearBtn.style.display = val.trim() ? 'block' : 'none';
  }

  clearTimeout(searchDebounceTimer);
  searchDebounceTimer = setTimeout(() => {
    updateMatchCount();
    updateShowcaseBreadcrumb();
    if (isOthersOpen) {
      loadGallery();
    }
  }, 220);
}

/**
 * Immediate search/pick when user hits Enter key in Contains field.
 */
function onContainsEnter() {
  clearTimeout(searchDebounceTimer);
  updateMatchCount();
  updateShowcaseBreadcrumb();
  pickGame();
  if (isOthersOpen) {
    loadGallery();
  }
}

/**
 * Clears Contains search box text.
 */
function clearContainsInput() {
  const input = document.getElementById('hubContainsInput');
  if (input) {
    input.value = '';
    input.focus();
  }
  onContainsInput('');
}

/**
 * Handles change of Category dropdown, cascading to Subcategories.
 */
function onCategoryChange() {
  const catId = parseInt(document.getElementById('categorySelect').value, 10) || 0;
  const subSelect = document.getElementById('subcategorySelect');
  const previousSubVal = subSelect.value;

  subSelect.innerHTML = '<option value="">All Subcategories</option>';

  const filteredSubs = catId > 0
    ? ALL_SUBCATEGORIES.filter(s => parseInt(s.category_id, 10) === catId)
    : ALL_SUBCATEGORIES;

  filteredSubs.forEach(s => {
    const opt = document.createElement('option');
    opt.value = String(s.id);
    opt.textContent = s.name;
    if (String(s.id) === previousSubVal) {
      opt.selected = true;
    }
    subSelect.appendChild(opt);
  });

  onCriteriaChange();
}

/**
 * Fired when any criteria dropdown changes.
 */
function onCriteriaChange() {
  updateHubAdvancedBadge();
  updateMatchCount();
  updateShowcaseBreadcrumb();
  if (isOthersOpen) {
    loadGallery();
  }
}

/**
 * Updates the matching titles count display badge in real-time.
 */
async function updateMatchCount() {
  const filters = getActiveFilters();
  const params = new URLSearchParams(filters);

  try {
    const res = await fetch(`/api/player-hub/count?${params.toString()}`);
    const json = await res.json();
    if (json.success && json.data) {
      const count = json.data.count;
      document.getElementById('matchCountBadge').textContent = `${Number(count).toLocaleString()} Titles Found`;

      // Update toggle button count as well
      const toggleBtn = document.getElementById('btnToggleOthers');
      const arrow = isOthersOpen ? '▴ Hide' : '▾ View';
      toggleBtn.textContent = `${arrow} all matching titles (${Number(count).toLocaleString()})`;
    }
  } catch (err) {
    console.error('Count update error:', err);
  }
}

/**
 * Updates the breadcrumb line on the showcase bar.
 */
function updateShowcaseBreadcrumb() {
  const pSelect = document.getElementById('platformSelect');
  const cSelect = document.getElementById('categorySelect');
  const sSelect = document.getElementById('subcategorySelect');
  const containsInput = document.getElementById('hubContainsInput');

  const pName = pSelect && pSelect.selectedIndex > 0 ? pSelect.options[pSelect.selectedIndex].text : 'ALL';
  const cName = cSelect && cSelect.selectedIndex > 0 ? cSelect.options[cSelect.selectedIndex].text : 'ALL';
  const sName = sSelect && sSelect.selectedIndex > 0 ? sSelect.options[sSelect.selectedIndex].text : 'ALL';
  const qVal = containsInput ? containsInput.value.trim() : '';

  let breadcrumb = `Platform: ${pName} | Category: ${cName} | Subcat: ${sName}`;
  if (qVal) {
    breadcrumb += ` | Contains: "${qVal}"`;
  }

  const el = document.getElementById('activeFilterBreadcrumbs');
  if (el) {
    el.textContent = breadcrumb;
  }
}

/**
 * Picks a random game from the matching pool.
 */
async function pickGame(excludeCurrent = false) {
  const filters = getActiveFilters();
  if (excludeCurrent && currentPickedId) {
    filters.exclude_id = currentPickedId;
  }
  const params = new URLSearchParams(filters);

  try {
    const res = await fetch(`/api/player-hub/pick?${params.toString()}`);
    const json = await res.json();

    if (json.success && json.data) {
      const { game, count } = json.data;
      document.getElementById('matchCountBadge').textContent = `${Number(count).toLocaleString()} Titles Found`;

      if (game) {
        currentPickedId = game.id;
        renderGameCard(game);
        if (isOthersOpen) {
          highlightGalleryCard(game.id);
        }
      } else {
        renderEmptyState();
      }
    }
  } catch (err) {
    console.error('Pick Game Error:', err);
  }
}

/**
 * Re-rolls another game avoiding picking the exact same one if multiple matches exist.
 */
function reRollGame() {
  pickGame(true);
}

/**
 * Spotlights a specific game by ID (e.g., clicked in Others gallery grid).
 */
async function spotlightGame(gameId) {
  try {
    const res = await fetch(`/api/player-hub/game/${encodeURIComponent(gameId)}`);
    const json = await res.json();

    if (json.success && json.data && json.data.game) {
      currentPickedId = json.data.game.id;
      renderGameCard(json.data.game);
      highlightGalleryCard(gameId);

      // Smooth scroll back to showcase card if needed
      document.getElementById('pickedDisplayArea').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  } catch (err) {
    console.error('Spotlight Game Error:', err);
  }
}

/**
 * Dynamically renders the Game Card markup.
 */
function renderGameCard(game) {
  const container = document.getElementById('pickedDisplayArea');

  // Build badges HTML
  let badgesHtml = '';
  if (game.console_name) {
    badgesHtml += `<span class="tag-pill tag-platform">${escapeHtml(game.console_name)}</span>`;
  }
  if (game.console_type_name) {
    badgesHtml += `<span class="tag-pill" style="background-color: ${escapeHtml(game.badge_bg_color)}; color: ${escapeHtml(game.badge_font_color)}; border: 1px solid ${escapeHtml(game.badge_font_color)}44;">${escapeHtml(game.console_type_name)}</span>`;
  }
  if (game.in_collection) {
    badgesHtml += `<span class="tag-pill tag-status-owned">IN COLLECTION</span>`;
  } else {
    badgesHtml += `<span class="tag-pill tag-status-backlog">IN BACKLOG</span>`;
  }
  if (game.language_name) {
    badgesHtml += `<span class="tag-pill">${escapeHtml(game.language_name.toUpperCase())}</span>`;
  }
  if (Number(game.is_translation) === 1 || game.is_translation === true) {
    badgesHtml += `<span class="tag-pill tag-translation">TRANSLATION</span>`;
  }

  // Comments / Notes (content only, justified)
  let notesHtml = '';
  if (game.comments && game.comments.trim() !== '') {
    notesHtml = `<div class="picked-notes" id="cardNotes">${escapeHtml(game.comments).replace(/\n/g, '<br>')}</div>`;
  }

  // Tags (aligned to the left with previous text)
  let tagsHtml = '';
  const tagsStr = (game.tags || '').trim();
  if (tagsStr !== '') {
    const tags = tagsStr.split(',').map(t => t.trim()).filter(Boolean);
    if (tags.length > 0) {
      tagsHtml = `
        <div class="picked-tags-row" id="cardTags">
          ${tags.map(t => `<span class="game-tag-badge">${escapeHtml(t)}</span>`).join('')}
        </div>
      `;
    }
  }

  // Download & Play on Browser Action Row
  let downloadBtnHtml = '';
  if (CAN_WRITE_COLLECTION && game.download_file_id) {
    const dlTargetAttr = game.download_storage_provider === 'blackblaze' ? '' : ' target="_blank" rel="noopener noreferrer"';
    downloadBtnHtml = `
      <a href="/download/${game.download_file_id}"${dlTargetAttr} class="btn-hub-download" id="cardDownloadBtn" title="Download ROM">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
          <polyline points="7 10 12 15 17 10"></polyline>
          <line x1="12" y1="15" x2="12" y2="3"></line>
        </svg>
        <span>Download</span>
      </a>
    `;
  }

  let playBtnHtml = '';
  const isEmulable = Number(game.is_browser_emulable) === 1;
  const useCustomCore = Number(game.uses_custom_core) === 1 && ((game.custom_core || '').trim() !== '');
  const webCore = (game.web_core || '').trim();
  const playFileId = game.main_file_id || game.download_file_id;

  if (CAN_ACCESS_PLAYER && (isEmulable || useCustomCore) && webCore && playFileId) {
    playBtnHtml = `
      <a href="/player?console_id=${encodeURIComponent(game.console_id)}&game_id=${encodeURIComponent(game.id)}" target="_blank" rel="noopener noreferrer" class="btn-hub-play" id="cardPlayBtn" title="Play ${escapeHtml(game.title || 'game')} on browser">
        <svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14">
          <path d="M8 5v14l11-7z"/>
        </svg>
        <span>Play on browser</span>
      </a>
    `;
  }

  let downloadActionHtml = '';
  if (downloadBtnHtml || playBtnHtml) {
    downloadActionHtml = `
      <div class="picked-download-row" id="cardDownloadRow">
        ${downloadBtnHtml}
        ${playBtnHtml}
      </div>
    `;
  } else if (!game.has_download_files && !game.in_collection) {
    downloadActionHtml = `
      <div class="picked-download-row" id="cardDownloadRow">
        <span class="hub-not-in-collection-label" id="cardNotInCollection">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="15" y1="9" x2="9" y2="15"></line>
            <line x1="9" y1="9" x2="15" y2="15"></line>
          </svg>
          Not in collection
        </span>
      </div>
    `;
  }

  container.innerHTML = `
    <div class="picked-card-container" id="spotlightCard" data-game-id="${game.id}">
      <!-- Left Media Strip (Fixed size boxes) -->
      <div class="picked-media-strip">
        <div class="fixed-media-box">
          <span class="media-label-badge">BOX ART</span>
          <img id="cardBoxArt"
               src="${escapeHtml(formatAssetUrl(game.boxart_path, game.updated))}"
               alt="${escapeHtml(game.title)}"
               onerror="this.src='/images/support/no_cover.jpg'">
        </div>

        <div class="fixed-media-screenshot">
          <span class="media-label-badge">SCREENSHOT</span>
          <img id="cardScreenshot"
               src="${escapeHtml(formatAssetUrl(game.screenshot_path, game.updated))}"
               alt="${escapeHtml(game.title)}"
               onerror="this.src='/images/support/no_screen.jpg'">
        </div>
      </div>

      <!-- Right Details Column -->
      <div class="picked-details">
        <div class="picked-badge-strip" id="cardBadges">
          ${badgesHtml}
        </div>

        <!-- Centered Header Group: Title & Meta Info Line -->
        <div class="picked-header-group">
          <h2 class="picked-title" id="cardTitle">${escapeHtml(game.title)}</h2>
          <div class="picked-meta" id="cardMeta">${escapeHtml(game.meta_string)}</div>
        </div>

        <!-- Flexible Body Content: Notes, Tags, Download Action -->
        <div class="picked-body-content">
          ${notesHtml}
          ${tagsHtml}
          ${downloadActionHtml}
        </div>

        <!-- Lower Actions Row -->
        <div class="picked-actions">
          <button type="button" class="btn-reroll" onclick="reRollGame()">
            🎲 Re-roll Another
          </button>
          <span class="record-id-badge" id="cardRecordId">
            Database Record #${game.id}
          </span>
        </div>
      </div>
    </div>
  `;
}

/**
 * Renders empty state when 0 games fulfill search criteria.
 */
function renderEmptyState() {
  const container = document.getElementById('pickedDisplayArea');
  container.innerHTML = `
    <div class="showcase-empty-state" id="emptyShowcase">
      <span class="showcase-empty-icon">🎮</span>
      <p class="showcase-empty-text">
        No games match the selected criteria. Try resetting filters or expanding keyword search.
      </p>
    </div>
  `;
}

/**
 * --------------------------------------------------------------------------
 * OTHERS SECTION GALLERY DRAWER
 * --------------------------------------------------------------------------
 */

/**
 * Toggles the Others matching titles gallery drawer.
 */
function toggleOthers() {
  const drawer = document.getElementById('othersDrawer');
  const btn = document.getElementById('btnToggleOthers');
  isOthersOpen = !isOthersOpen;

  drawer.classList.toggle('open', isOthersOpen);

  // Update button text and icon
  const currentCountText = document.getElementById('matchCountBadge').textContent.replace(/[^\d]/g, '');
  const countNum = currentCountText ? Number(currentCountText).toLocaleString() : '0';

  if (isOthersOpen) {
    btn.textContent = `▴ Hide matching titles (${countNum})`;
    loadGallery();
  } else {
    btn.textContent = `▾ View all matching titles (${countNum})`;
  }
}

/**
 * Loads and renders the gallery grid of small cards.
 */
async function loadGallery() {
  const grid = document.getElementById('galleryGrid');
  grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 30px; color: #64748b;">Loading matching titles...</div>';

  const filters = getActiveFilters();
  const params = new URLSearchParams(filters);

  try {
    const res = await fetch(`/api/player-hub/games?${params.toString()}`);
    const json = await res.json();

    if (json.success && json.data && Array.isArray(json.data.games)) {
      renderGalleryItems(json.data.games);
    } else {
      grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 30px; color: #64748b;">No matching games found.</div>';
    }
  } catch (err) {
    console.error('Gallery load error:', err);
    grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 30px; color: #ef4444;">Failed to load gallery.</div>';
  }
}

/**
 * Renders small gallery cards into the Others grid.
 */
function renderGalleryItems(games) {
  const grid = document.getElementById('galleryGrid');
  grid.innerHTML = '';

  if (games.length === 0) {
    grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 30px; color: #64748b;">No matching games found.</div>';
    return;
  }

  games.forEach(g => {
    const card = document.createElement('div');
    card.className = `gallery-card-thumb ${g.id === currentPickedId ? 'active-pick' : ''}`;
    card.dataset.gameId = String(g.id);
    card.title = g.title;
    card.onclick = () => spotlightGame(g.id);

    card.innerHTML = `
      <div class="thumb-image-wrap">
        <img src="${escapeHtml(formatAssetUrl(g.screenshot_path, g.updated))}"
             alt="${escapeHtml(g.title)}"
             loading="lazy"
             onerror="this.src='/images/support/no_screen.jpg'">
      </div>
      <div class="thumb-title">${escapeHtml(g.title)}</div>
    `;

    grid.appendChild(card);
  });
}

/**
 * Highlights the active picked game in the gallery grid.
 */
function highlightGalleryCard(gameId) {
  document.querySelectorAll('.gallery-card-thumb').forEach(c => {
    c.classList.toggle('active-pick', c.dataset.gameId === String(gameId));
  });
}

/**
 * Helper to escape HTML characters.
 */
function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

/**
 * Formats image URLs with ?v=<timestamp> based on parent record last modification
 */
function formatAssetUrl(url, modified) {
  if (!url || typeof url !== 'string' || url.trim() === '' || url.startsWith('data:')) {
    return url || '';
  }
  let clean = url.trim().replace(/\\/g, '/');
  if (!clean.startsWith('http://') && !clean.startsWith('https://') && !clean.startsWith('/')) {
    clean = '/' + clean;
  }
  let ts = null;
  if (modified) {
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
  }
  if (!ts) {
    ts = Math.floor(Date.now() / 1000);
  }
  const urlParts = clean.split('?');
  const base = urlParts[0];
  const params = new URLSearchParams(urlParts[1] || '');
  params.set('v', ts);
  return base + '?' + params.toString();
}
</script>

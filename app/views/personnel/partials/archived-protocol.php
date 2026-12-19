<?php

/**
 * @var array  $protocol
 * @var int    $protocolId
 * @var string $title
 * @var string $researcherName
 * @var string $statusDisplay
 * @var string $archiveCategory  ccard, discontinued or inactive
 */

$by        = '';
$detail    = '';
$comment   = '';
$typeTitle = '';

switch ($archiveCategory) {
    case 'ccard':
        $by        = trim((string) ($protocol['deleted_by_name'] ?? ''));
        $detail    = format_short_date_on($protocol['deleted_at']) . ' while ' . $statusDisplay;
        $comment   = (string) ($protocol['deletion_reason'] ?? '');
        $typeLabel = 'Archived by CCARD';
        $typeIcon  = 'archive-icon';
        break;
    case 'discontinued':
        $detail    = format_short_date_on($protocol['discontinued_at']) . ' while ' . $statusDisplay;
        $comment   = (string) ($protocol['discontinued_reason'] ?? '');
        $typeLabel = 'Discontinued';
        $typeIcon  = 'file-x-icon';
        break;
    default:
        $typeTitle = 'Returns to the main list when the researcher reactivates their account.';
        $typeLabel = 'Inactive researcher';
        $typeIcon  = 'account-icon';
}

$canRestore = $archiveCategory !== 'inactive';
?>
<div class="protocol protocol--archived"
    data-protocol-id="<?= $protocolId ?>"
    data-filter-slug="archived"
    data-archive-category="<?= $archiveCategory ?>"
    data-researcher="<?= strtolower($researcherName) ?>"
    data-submitted="<?= htmlspecialchars(date('c', strtotime($protocol['submitted_at'])), ENT_QUOTES, 'UTF-8') ?>"
    data-updated="<?= htmlspecialchars(date('c', strtotime($protocol['last_activity_at'])), ENT_QUOTES, 'UTF-8') ?>"
    data-title="<?= htmlspecialchars(strtolower($protocol['research_title']), ENT_QUOTES, 'UTF-8') ?>">

    <div class="protocol-meta">
        <p class="research-title"><?= $title ?></p>
        <p class="protocol-meta-line">
            <?php if (!empty($protocol['school'])): ?><span class="protocol-school"><?= htmlspecialchars($protocol['school'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            <?php if ($archiveCategory === 'inactive'): ?>
                <button type="button" class="researcher-name-link" data-user-id="<?= (int) $protocol['user_id'] ?>" data-researcher-name="<?= $researcherName ?>" aria-label="View researcher profile: <?= $researcherName ?>" title="View researcher profile"><?= $researcherName ?></button>
            <?php else: ?>
                <span class="protocol-school"><?= $researcherName ?></span>
            <?php endif; ?>
        </p>
        <?php if ($comment !== ''): ?>
            <p class="archive-note archive-note-reason"><span class="archive-reason-label">Reason</span><?= htmlspecialchars($comment, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>

    <div class="archive-note archive-status archive-status--column" <?= $typeTitle !== '' ? ' title="' . $typeTitle . '"' : '' ?>>
        <span class="archive-type"><?= statusIconSvg($typeIcon, 14) ?> <?= $typeLabel ?></span>
        <?php if ($by !== ''): ?><span>by <?= htmlspecialchars($by, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
        <?php if ($detail !== ''): ?><span><?= htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
    </div>

    <div class="actions">
        <button type="button" class="action-link protocol-view-btn" data-action="view" title="View Protocol" aria-label="View Protocol">
            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <use href="#eye-icon"></use>
            </svg>
            View
        </button>
        <?php if ($canRestore): ?>
            <button type="button" class="button button--primary" data-action="restore">
                <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <use href="#undo-icon"></use>
                </svg>
                Restore
            </button>
        <?php endif; ?>
    </div>
</div>
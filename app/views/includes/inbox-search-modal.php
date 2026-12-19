<?php

/** @var string $searchPlaceholder  hint inside the search box, e.g. "Search by title..." */
?>
<!-- ===== Search modal ===== -->
<div class="modal-backdrop" id="inboxSearchBackdrop">
    <div class="modal-card panel-modal-card inbox-search-modal-card">
        <div class="modal-header">
            <span class="modal-header-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" focusable="false">
                    <use href="#search-icon" />
                </svg>
            </span>
            <p class="modal-title">Search protocols</p>
            <button class="modal-close" type="button" id="inboxSearchClose" aria-label="Close">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <use href="#close-icon" />
                </svg>
            </button>
        </div>
        <div class="panel-modal-body">
            <?php include __DIR__ . '/inbox-search-field.php'; ?>
            <p class="results-summary" id="resultsSummary" aria-live="polite"></p>
            <div class="modal-actions">
                <button class="confirm-modal-btn confirm-modal-ok" type="button" id="inboxSearchDone">Done</button>
            </div>
        </div>
    </div>
</div>

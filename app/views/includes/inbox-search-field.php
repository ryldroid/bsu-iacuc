<?php

/** @var string $searchPlaceholder  hint inside the search box, e.g. "Search by title..." */
?>
<div class="inbox-search-wrap">
    <svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <use href="#search-icon" />
    </svg>
    <input type="search" id="inboxSearchInput" class="inbox-search-input"
        aria-label="<?= htmlspecialchars($searchPlaceholder, ENT_QUOTES, 'UTF-8') ?>"
        placeholder="<?= htmlspecialchars($searchPlaceholder, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="search" data-lpignore="true" data-1p-ignore data-bwignore data-form-type="other">
    <button class="inbox-search-clear" id="inboxSearchClear" aria-label="Clear search">
        <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <use href="#close-icon" />
        </svg>
    </button>
</div>

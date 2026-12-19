<?php
$title = 'Announcements';

include "includes/header.php";
include "includes/scroll-top.php";

$officeAnnouncements = $officeAnnouncements ?? [];
$carouselSlideCount = 3;
$carouselPosts = array_slice($officeAnnouncements, 0, $carouselSlideCount);
$earlierPosts = array_slice($officeAnnouncements, $carouselSlideCount);

// ===== One announcement card plus its modal template =====
$renderAnnouncement = function (array $post, bool $isSlide) {
    $annTitle = normalize_pasted_text(trim($post['title'] ?? ''));
    $annBody = normalize_pasted_text(trim($post['body'] ?? ''));
    $hasImage = !empty($post['image_path']);
    $hasTitle = $annTitle !== '';
    $hasBody = $annBody !== '';
    $isPhotoOnly = $hasImage && !$hasTitle && !$hasBody && !$isSlide;

    if ($hasTitle) {
        $annHeading = $annTitle;
        $annSnippet = $hasBody ? $annBody : '';
    } elseif ($hasBody) {
        $annHeading = $annBody;
        $annSnippet = '';
    } else {
        $annHeading = 'Photo update';
        $annSnippet = '';
    }
    $isUntitled = !$hasTitle && !$hasBody;
    $annTimestamp = strtotime($post['created_at']);
    $annDateDisplay = $annTimestamp ? date(DATETIME_FORMAT, $annTimestamp) : htmlspecialchars($post['created_at'], ENT_QUOTES);
    $annDateIso = $annTimestamp ? date('c', $annTimestamp) : '';
    $isNew = $annTimestamp && $annTimestamp >= strtotime('-' . ANNOUNCEMENT_NEW_DAYS . ' days');
    $annImgUrl = $hasImage ? ROOT . '/assets/uploads/announcements/' . rawurlencode($post['image_path']) : '';
?>
    <button type="button"
        class="office-announcement-card<?= $isSlide ? ' office-announcement-card--featured' : '' ?><?= $isPhotoOnly ? ' office-announcement-card--photo' : '' ?><?= $hasImage ? '' : ' office-announcement-card--text' ?><?= $isNew ? ' is-new' : '' ?><?= $isUntitled ? ' is-untitled' : '' ?>"
        data-ann-modal="annModalTpl-<?= (int) $post['id'] ?>"
        aria-haspopup="dialog">

        <?php if ($hasImage): ?>
            <span class="office-announcement-thumb" style="--thumb-image: url('<?= $annImgUrl ?>')">
                <img src="<?= $annImgUrl ?>" alt="<?= $isPhotoOnly ? htmlspecialchars($annHeading, ENT_QUOTES) : '' ?>">
                <?php if ($isNew): ?><span class="new-badge">New</span><?php endif; ?>
            </span>
        <?php endif; ?>

        <?php if (!$isPhotoOnly): ?>
            <span class="office-announcement-body-wrap">
                <?php if (!$hasImage): ?>
                    <span class="office-announcement-kicker">
                        <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <use href="#announcement-icon" />
                        </svg>
                        <?php if ($isNew): ?><span class="new-badge">New</span><?php endif; ?>
                    </span>
                <?php endif; ?>
                <span class="office-announcement-title"><?= htmlspecialchars($annHeading, ENT_QUOTES) ?></span>
                <?php if ($annSnippet !== ''): ?>
                    <span class="office-announcement-snippet"><?= htmlspecialchars($annSnippet, ENT_QUOTES) ?></span>
                <?php endif; ?>
                <span class="office-announcement-foot">
                    <time class="office-announcement-date" datetime="<?= htmlspecialchars($annDateIso, ENT_QUOTES) ?>"><?= htmlspecialchars($annDateDisplay, ENT_QUOTES) ?></time>
                    <?php if ($hasTitle || $hasBody): ?>
                        <span class="office-announcement-more" aria-hidden="true">
                            Read more
                            <svg width="14" height="14" viewBox="0 0 24 24" focusable="false">
                                <use href="#arrow-right-icon" />
                            </svg>
                        </span>
                    <?php endif; ?>
                </span>
            </span>
        <?php else: ?>
            <time class="office-announcement-date office-announcement-date--photo" datetime="<?= htmlspecialchars($annDateIso, ENT_QUOTES) ?>"><?= htmlspecialchars($annDateDisplay, ENT_QUOTES) ?></time>
        <?php endif; ?>
    </button>

    <!-- ===== Announcement modal template ===== -->
    <template id="annModalTpl-<?= (int) $post['id'] ?>">
        <?php if ($hasImage): ?>
            <?php include "includes/announcement-modal-image.php"; ?>
        <?php endif; ?>
        <?php if ($hasTitle): ?>
            <h2 class="announcement-modal-title"><?= htmlspecialchars($annHeading, ENT_QUOTES) ?></h2>
        <?php endif; ?>
        <time class="announcement-modal-date" datetime="<?= htmlspecialchars($annDateIso, ENT_QUOTES) ?>"><?= htmlspecialchars($annDateDisplay, ENT_QUOTES) ?></time>
        <?php if ($hasBody): ?>
            <p class="announcement-modal-text"><?= htmlspecialchars($annBody, ENT_QUOTES) ?></p>
        <?php endif; ?>
    </template>
<?php
};
?>

<link rel="stylesheet" href="<?= asset_css('announcements.css') ?>">
<link rel="stylesheet" href="<?= asset_css('pagination.css') ?>">

<div id="fb-root"></div>

<div class="body">
    <?php include "includes/navigation.php"; ?>

    <!-- ===== Announcements page ===== -->
    <main class="main-content" id="main-content" tabindex="-1">

        <div class="page-banner">
            <div class="page-banner-text">
                <h1>Announcements</h1>
                <p class="page-subtitle">News and trainings from CCARD and our partners</p>
            </div>
        </div>

        <?php if (empty($officeAnnouncements)): ?>
            <p class="announcements-empty">No announcements yet. Check back soon.</p>
        <?php else: ?>
            <!-- ===== Latest announcements carousel ===== -->
            <section class="announcement-carousel" aria-roledescription="carousel" aria-label="Latest announcements">
                <div class="announcement-carousel-track" id="announcementTrack">
                    <?php foreach ($carouselPosts as $post) {
                        $renderAnnouncement($post, true);
                    } ?>
                </div>

                <div class="announcement-carousel-controls is-hidden" id="announcementControls">
                    <button type="button" class="carousel-arrow" id="announcementPrev" aria-label="Previous announcement">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <use href="#back-icon" />
                        </svg>
                    </button>
                    <div class="carousel-dots" id="announcementDots"></div>
                    <button type="button" class="carousel-arrow" id="announcementNext" aria-label="Next announcement">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <use href="#arrow-right-icon" />
                        </svg>
                    </button>
                </div>
            </section>
        <?php endif; ?>

        <div class="announcements-sections<?= empty($earlierPosts) ? ' is-partners-only' : '' ?>">
            <?php if (!empty($earlierPosts)): ?>
                <section class="announcements">
                    <h2>More Announcements</h2>

                    <!-- ===== More announcement cards ===== -->
                    <div class="office-announcements-list">
                        <?php foreach ($earlierPosts as $post) {
                            $renderAnnouncement($post, false);
                        } ?>
                    </div>

                    <!-- ===== Pagination ===== -->
                    <div class="pagination-bar" id="paginationBar">
                        <span class="pagination-info" id="paginationInfo"></span>
                        <div class="pagination-buttons" id="paginationButtons"></div>
                        <div class="rows-per-page-wrap">
                            <label for="rowsPerPageSelect">Rows per page:</label>
                            <select id="rowsPerPageSelect">
                                <option value="6">6</option>
                                <option value="12">12</option>
                                <option value="24">24</option>
                                <option value="48">48</option>
                            </select>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <section class="fb-cards">
                <h2>From Our Partner Pages</h2>

                <div class="fb-pages-grid">
                    <!-- BSU Research Services FB (Bsu Ors) -->
                    <section class="fb-page-section">
                        <div class="fb-page-label">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="var(--green)" aria-hidden="true">
                                <path d="M24 12.073C24 5.406 18.627 0 12 0S0 5.406 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.235 2.686.235v2.97h-1.513c-1.491 0-1.956.93-1.956 1.886v2.27h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z" />
                            </svg>
                            Office of the Vice President for Research and Extension - BSU
                        </div>
                        <div class="fb-embed-wrap">
                            <div class="fb-page"
                                data-href="https://www.facebook.com/bsuovpre"
                                data-tabs="timeline"
                                data-width=""
                                data-height="620"
                                data-small-header="false"
                                data-adapt-container-width="true"
                                data-hide-cover="false"
                                data-show-facepile="true">
                            </div>
                        </div>
                        <a class="fb-open-link" href="https://www.facebook.com/bsuovpre" target="_blank" rel="noopener noreferrer">
                            <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <use href="#external-link-icon" />
                            </svg>
                            Open on Facebook
                        </a>
                    </section>
                    <!-- BSU CCARD FB -->
                    <section class="fb-page-section">
                        <div class="fb-page-label">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="var(--green)" aria-hidden="true">
                                <path d="M24 12.073C24 5.406 18.627 0 12 0S0 5.406 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.235 2.686.235v2.97h-1.513c-1.491 0-1.956.93-1.956 1.886v2.27h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z" />
                            </svg>
                            BSU - Cordillera Center for Animal Research &amp; Development
                        </div>
                        <div class="fb-embed-wrap">
                            <div class="fb-page"
                                data-href="https://www.facebook.com/p/BSU-Cordillera-Center-for-Animal-Research-Development-100083273710247/"
                                data-tabs="timeline"
                                data-width=""
                                data-height="600"
                                data-small-header="false"
                                data-adapt-container-width="true"
                                data-hide-cover="false"
                                data-show-facepile="true">
                            </div>
                        </div>
                        <a class="fb-open-link" href="https://www.facebook.com/p/BSU-Cordillera-Center-for-Animal-Research-Development-100083273710247/" target="_blank" rel="noopener noreferrer">
                            <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <use href="#external-link-icon" />
                            </svg>
                            Open on Facebook
                        </a>
                    </section>
                </div>
            </section>
        </div>

        <?php if (!empty($officeAnnouncements)): ?>
            <!-- ===== Announcement modal ===== -->
            <div class="modal-backdrop" id="officeAnnouncementModal" role="dialog" aria-modal="true">
                <div class="modal-card announcement-modal-card">
                    <button type="button" class="modal-close" id="officeAnnouncementModalClose" aria-label="Close">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <use href="#close-icon" />
                        </svg>
                    </button>
                    <div id="officeAnnouncementModalBody"></div>
                </div>
            </div>
        <?php endif; ?>

    </main>
</div>

<?php include "includes/footer.php"; ?>

<script src="<?= asset_js('pagination.js') ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        initAnnouncementModal({
            modalId: 'officeAnnouncementModal',
            bodyId: 'officeAnnouncementModalBody',
            closeId: 'officeAnnouncementModalClose'
        });
        initAnnouncementReadMore();

        // ===== Carousel for the latest announcements =====
        const track = document.getElementById('announcementTrack');
        if (track) {
            const slides = [...track.querySelectorAll('.office-announcement-card')];
            const controls = document.getElementById('announcementControls');
            const dotsWrap = document.getElementById('announcementDots');
            const prevButton = document.getElementById('announcementPrev');
            const nextButton = document.getElementById('announcementNext');
            const scrollBehavior = () => matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

            const dots = slides.map((slide, index) => {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'carousel-dot';
                dot.setAttribute('aria-label', 'Go to announcement ' + (index + 1));
                dot.addEventListener('click', () => track.scrollTo({
                    left: slide.offsetLeft,
                    behavior: scrollBehavior()
                }));
                dotsWrap.appendChild(dot);
                return dot;
            });

            function updateCarousel() {
                const atStart = track.scrollLeft <= 1;
                const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
                let active = slides.reduce((best, slide, index) =>
                    Math.abs(slide.offsetLeft - track.scrollLeft) < Math.abs(slides[best].offsetLeft - track.scrollLeft) ? index : best, 0);
                if (atEnd) active = slides.length - 1;

                dots.forEach((dot, index) => {
                    dot.classList.toggle('is-active', index === active);
                    if (index === active) dot.setAttribute('aria-current', 'true');
                    else dot.removeAttribute('aria-current');
                });
                prevButton.disabled = atStart;
                nextButton.disabled = atEnd;
            }

            prevButton.addEventListener('click', () => track.scrollBy({
                left: -slides[0].offsetWidth,
                behavior: scrollBehavior()
            }));
            nextButton.addEventListener('click', () => track.scrollBy({
                left: slides[0].offsetWidth,
                behavior: scrollBehavior()
            }));
            track.addEventListener('scroll', updateCarousel, {
                passive: true
            });
            window.addEventListener('resize', updateCarousel);

            controls.classList.toggle('is-hidden', slides.length < 2);
            updateCarousel();
        }

        // ===== Load the Facebook SDK only when the partner pages come near the screen =====
        const partnerPages = document.querySelector('.fb-cards');
        if (partnerPages) {
            const facebookObserver = new IntersectionObserver((entries) => {
                if (!entries[0].isIntersecting) return;
                facebookObserver.disconnect();
                const sdk = document.createElement('script');
                sdk.async = true;
                sdk.crossOrigin = 'anonymous';
                sdk.src = 'https://connect.facebook.net/en_US/sdk.js#xfbml=1&version=v19.0&appId=1366404755375168';
                document.body.appendChild(sdk);
            }, {
                rootMargin: '400px'
            });
            facebookObserver.observe(partnerPages);
        }

        // ===== Pagination for the earlier announcement cards =====
        const list = document.querySelector('.office-announcements-list');
        if (!list) return;

        const cards = [...list.querySelectorAll('.office-announcement-card')];
        let firstRender = true;

        const pager = createPagination({
            info: document.getElementById('paginationInfo'),
            buttons: document.getElementById('paginationButtons'),
            rowsSelect: document.getElementById('rowsPerPageSelect'),
            defaultRows: 12,
            noun: 'announcements',
            storageKey: 'announcements',
            onChange: render
        });

        function render() {
            const pageCards = pager.paginate(cards);
            cards.forEach(card => card.classList.toggle('is-paged-out', !pageCards.includes(card)));

            // Bring the list back into view when moving between pages (not on first load)
            if (!firstRender) list.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
            firstRender = false;
        }

        render();
    });
</script>
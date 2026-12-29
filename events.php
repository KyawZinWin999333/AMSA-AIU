<?php
require_once 'config/database.php';

$allowedEventCategories = [
    'all',
    'news',
    'announcement',
    'workshop',
    'volunteer',
    'community_engagement'
];

$category = $_GET['category'] ?? 'all';
$categoryFilter = in_array($category, $allowedEventCategories, true) ? $category : 'all';

$contentPage = max(1, (int) ($_GET['page'] ?? 1));
$contentPerPage = (int) ($_GET['per_page'] ?? 9);
$contentPerPage = in_array($contentPerPage, [9, 18, 27], true) ? $contentPerPage : 9;

$selectedCategories = $categoryFilter === 'all'
    ? ['news', 'announcement', 'workshop', 'volunteer', 'community_engagement']
    : [$categoryFilter];

$postPageData = getPostsPaginated(
    $selectedCategories,
    $contentPage,
    $contentPerPage
);

$posts = $postPageData['posts'];
$totalPosts = $postPageData['total_count'];
$contentPage = $postPageData['current_page'];
$totalPages = $postPageData['total_pages'];
$contentPerPage = $postPageData['per_page'];

$totalNews = countPostsByCategory('news');
$totalEvents = countPostsByCategory('community_engagement');

$filterLabels = [
    'all' => 'All',
    'news' => 'News',
    'announcement' => 'Announcements',
    'workshop' => 'Workshops',
    'volunteer' => 'Volunteer',
    'community_engagement' => 'Events'
];

function countPostsByCategory($category)
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total FROM post WHERE category = ?"
    );

    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param('s', $category);
    $stmt->execute();

    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int) ($result['total'] ?? 0);
}

function postCategoryLabel($category)
{
    if ($category === 'community_engagement') {
        return 'Event';
    }

    return ucfirst(str_replace('_', ' ', $category));
}

function normalizePostContent($content)
{
    $content = (string) $content;

    // Decode old saved HTML entities.
    $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // Convert visible escaped line breaks into real line breaks.
    $content = str_replace(
        ["\\\\r\\\\n", "\\\\n", "\\\\r", "\\r\\n", "\\n", "\\r"],
        "\n",
        $content
    );

    // Fix escaped quotes saved with backslashes.
    $content = str_replace(
        ['\\\"', "\\'", '\\"'],
        ['"', "'", '"'],
        $content
    );

    // Normalize actual Windows and old Mac line endings.
    $content = preg_replace("/\r\n?/", "\n", $content);

    // Remove lines that contain only backslashes.
    $content = preg_replace('/^[ \t]*\\\\+[ \t]*$/m', '', $content);

    // Remove backslashes at the end of lines.
    $content = preg_replace('/[ \t]*\\\\+[ \t]*$/m', '', $content);

    // Remove remaining visible backslashes from old wrongly-saved posts.
    $content = str_replace('\\', '', $content);

    // Remove broken encoding replacement character.
    $content = str_replace('�', '', $content);

    return trim($content);
}

function postText($value)
{
    $text = normalizePostContent($value);
    $text = trim(preg_replace('/\s+/u', ' ', $text));

    return htmlspecialchars(
        $text,
        ENT_QUOTES,
        'UTF-8'
    );
}

function postExcerpt($content, $length = 135)
{
    $text = normalizePostContent($content);
    $text = trim(strip_tags($text));
    $text = preg_replace('/\s+/u', ' ', $text);

    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $length, '...', 'UTF-8');
    }

    if (strlen($text) <= $length) {
        return $text;
    }

    return substr($text, 0, $length) . '...';
}

function eventsPageUrl(array $overrides = [])
{
    global $categoryFilter, $contentPerPage, $contentPage;

    $params = array_merge([
        'category' => $categoryFilter,
        'per_page' => $contentPerPage,
        'page' => $contentPage,
    ], $overrides);

    return 'events.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>AMSA AIU | Events & News</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="AMSA events and news" name="keywords">
    <meta
        content="Read AMSA AIU events, announcements, workshops, volunteer updates, and community news."
        name="description"
    >

    <!-- Favicon -->
    <link href="img/logo.png" rel="icon" type="image/png">
    <link href="img/logo.png" rel="apple-touch-icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Rubik:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <!-- Icon Font Stylesheet -->
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css"
        rel="stylesheet"
    >
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <!-- Libraries Stylesheet -->
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="lib/animate/animate.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">

    <style>
        :root {
            --events-wine: #5b2021;
            --events-wine-dark: #2c0410;
            --events-red: #9f463f;
            --events-gold: #d3bd00;
            --events-blue: #071f49;
            --events-text: #182238;
            --events-muted: #6f7480;
            --events-bg: #eef9ff;
            --events-border: #ead8d1;
        }

        body {
            background: #ffffff;
            color: var(--events-text);
        }

        /* =========================
           HERO SECTION
        ========================== */
        .events-hero {
            min-height: 680px;
            padding: 150px 0 80px;
            background:
                linear-gradient(
                    90deg,
                    rgba(44, 4, 16, 0.92),
                    rgba(44, 4, 16, 0.58)
                ),
                url("img/pj_hope_4.JPG") center / cover no-repeat;
            display: flex;
            align-items: end;
        }

        .hero-kicker,
        .events-section-kicker {
            color: var(--events-gold);
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .events-hero h1 {
            max-width: 780px;
            margin: 12px 0 22px;
            color: #ffffff;
            font-size: clamp(2.4rem, 6vw, 5.8rem);
            line-height: 1;
        }

        .events-hero p {
            max-width: 650px;
            color: rgba(255, 255, 255, 0.86);
            font-size: 1.1rem;
        }

        .hero-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-top: 34px;
        }

        .hero-stat {
            min-width: 140px;
            padding: 18px 20px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.10);
            color: #ffffff;
            backdrop-filter: blur(12px);
        }

        .hero-stat strong {
            display: block;
            font-size: 2rem;
            line-height: 1;
        }

        /* =========================
           EVENTS SECTION
        ========================== */
        .events-list-section {
            background: var(--events-bg);
        }

        .events-section-heading {
            max-width: 760px;
            margin-right: auto;
            margin-left: auto;
        }

        .events-section-heading h2 {
            color: var(--events-blue);
            font-size: clamp(2rem, 4vw, 2.8rem);
            font-weight: 800;
        }

        .events-section-heading p {
            color: var(--events-muted);
        }

        /* =========================
           FILTER AND SEARCH
        ========================== */
        .events-toolbar {
            padding: 14px;
            border: 1px solid rgba(91, 32, 33, 0.10);
            border-radius: 15px;
            background: #ffffff;
            box-shadow: 0 12px 30px rgba(7, 31, 73, 0.08);
        }

        .events-filter-group {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }

        .events-filter-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 10px 15px;
            border: 1px solid rgba(91, 32, 33, 0.10);
            border-radius: 10px;
            background: #f8f5f2;
            color: var(--events-text);
            font-size: 0.9rem;
            font-weight: 700;
            line-height: 1;
            transition: all 0.2s ease;
        }

        .events-filter-button:hover,
        .events-filter-button.active {
            border-color: var(--events-wine-dark);
            background: var(--events-wine-dark);
            color: #ffffff;
            box-shadow: 0 9px 20px rgba(44, 4, 16, 0.18);
        }

        .events-search .input-group-text,
        .events-search .form-control {
            min-height: 48px;
            border-color: rgba(91, 32, 33, 0.10);
            background: #f8f5f2;
        }

        .events-search .input-group-text {
            border-right: 0;
            border-radius: 10px 0 0 10px;
            color: var(--events-wine);
        }

        .events-search .form-control {
            border-left: 0;
            border-radius: 0 10px 10px 0;
            color: var(--events-text);
            font-weight: 600;
        }

        .events-search .form-control:focus {
            border-color: rgba(91, 32, 33, 0.10);
            box-shadow: none;
        }

        /* =========================
           EQUAL EVENT / NEWS CARDS
        ========================== */
        .post-column {
            display: flex;
        }

        .post-card {
            width: 100%;
            height: 100%;
            overflow: hidden;
            border: 1px solid var(--events-border);
            border-radius: 11px;
            background: #ffffff;
            box-shadow: 0 8px 24px rgba(7, 31, 73, 0.07);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .post-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 17px 38px rgba(7, 31, 73, 0.14);
        }

        .post-card-media {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            overflow: hidden;
            background: #eee9e4;
        }

        .post-card-media > a,
        .post-card-media .post-gallery,
        .post-card-media .post-gallery a {
            display: block;
            width: 100%;
            height: 100%;
            min-height: 0;
        }

        /*
         * Smart image frame
         * -----------------
         * The shared frame supports two display modes:
         * cards use cover to fill the frame without large margins, while
         * modal images use contain so the complete uploaded image is visible.
         */
        .smart-image-frame {
            position: relative;
            display: block;
            width: 100%;
            height: 100%;
            overflow: hidden;
            isolation: isolate;
            background: linear-gradient(135deg, #eee9e4, #e3e8ef);
        }

        .smart-image-frame::after {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background:
                linear-gradient(180deg, rgba(255, 255, 255, 0.08), rgba(7, 31, 73, 0.10)),
                radial-gradient(circle at center, transparent 42%, rgba(7, 31, 73, 0.11) 100%);
        }

        .smart-image-frame .image-backdrop,
        .smart-image-frame .image-main {
            display: block;
            width: 100%;
            height: 100%;
            min-width: 0;
            min-height: 0;
            object-position: center;
        }

        .smart-image-frame .image-backdrop {
            position: absolute;
            inset: -12%;
            z-index: 0;
            width: 124%;
            height: 124%;
            object-fit: cover;
            opacity: 0.58;
            filter: blur(18px) saturate(0.92) brightness(0.88);
            transform: scale(1.08);
            transition: transform 0.4s ease;
        }

        .smart-image-frame .image-main {
            position: relative;
            z-index: 2;
            object-fit: contain;
            padding: 4px;
            filter: drop-shadow(0 5px 12px rgba(7, 31, 73, 0.18));
            transition: transform 0.35s ease;
        }

        /*
         * Card thumbnail mode
         * -------------------
         * Card images fill the complete frame, so portrait, square and
         * landscape uploads do not create large side or top margins.
         * The complete uncropped image is still available inside Read More.
         */
        .post-card-media .smart-image-frame .image-backdrop {
            display: none;
        }

        .post-card-media .smart-image-frame .image-main {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            padding: 0;
            object-fit: cover;
            object-position: center;
            filter: none;
        }

        .post-card:hover .post-card-media .smart-image-frame .image-main {
            transform: scale(1.035);
        }

        /* Keep modal images complete and easy to view. */
        .post-modal .smart-image-frame .image-main {
            position: relative;
            object-fit: contain;
            object-position: center;
        }

        .post-modal .smart-image-frame .image-backdrop {
            display: block;
        }

        .post-modal .smart-image-frame:hover .image-main {
            transform: scale(1.012);
        }

        .post-modal .smart-image-frame:hover .image-backdrop {
            transform: scale(1.13);
        }

        .post-gallery.gallery-count-3 .image-main,
        .post-gallery.gallery-count-4 .image-main,
        .post-gallery.gallery-count-5 .image-main {
            padding: 0;
        }

        .post-gallery {
            display: grid !important;
            gap: 5px;
        }

        .post-gallery a {
            position: relative;
            overflow: hidden;
        }

        .post-gallery.gallery-count-1 {
            grid-template-columns: 1fr;
        }

        .post-gallery.gallery-count-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .post-gallery.gallery-count-3 {
            grid-template-columns: 2fr 1fr;
            grid-template-rows: repeat(2, minmax(0, 1fr));
        }

        .post-gallery.gallery-count-3 a:first-child {
            grid-row: 1 / span 2;
        }

        .post-gallery.gallery-count-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            grid-template-rows: repeat(2, minmax(0, 1fr));
        }

        .post-gallery.gallery-count-5 {
            grid-template-columns: repeat(6, minmax(0, 1fr));
            grid-template-rows: repeat(2, minmax(0, 1fr));
        }

        .post-gallery.gallery-count-5 a:nth-child(1) {
            grid-column: 1 / span 2;
            grid-row: 1;
        }

        .post-gallery.gallery-count-5 a:nth-child(2) {
            grid-column: 3 / span 2;
            grid-row: 1;
        }

        .post-gallery.gallery-count-5 a:nth-child(3) {
            grid-column: 5 / span 2;
            grid-row: 1;
        }

        .post-gallery.gallery-count-5 a:nth-child(4) {
            grid-column: 1 / span 3;
            grid-row: 2;
        }

        .post-gallery.gallery-count-5 a:nth-child(5) {
            grid-column: 4 / span 3;
            grid-row: 2;
        }

        .post-more-images {
            position: absolute;
            inset: 0;
            z-index: 5;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(44, 4, 16, 0.62);
            color: #ffffff;
            font-size: 1.35rem;
            font-weight: 800;
        }

        .post-category-badge,
        .post-year-badge {
            position: absolute;
            z-index: 3;
            top: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 34px;
            border-radius: 50px;
            color: #ffffff;
            font-size: 0.76rem;
            font-weight: 800;
            box-shadow: 0 7px 18px rgba(44, 4, 16, 0.22);
        }

        .post-category-badge {
            left: 16px;
            gap: 6px;
            padding: 7px 12px;
            background: linear-gradient(135deg, #5b2021, #933f3e);
        }

        .post-year-badge {
            right: 16px;
            padding: 7px 14px;
            background: linear-gradient(135deg, #8b3a3a, #b55a4a);
        }

        .post-card-body {
            display: flex;
            flex: 1;
            flex-direction: column;
            min-height: 260px;
            padding: 20px 20px 18px;
        }

        .post-date-line {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 10px;
            color: var(--events-red);
            font-size: 0.82rem;
            font-weight: 700;
        }

        .post-title {
            display: -webkit-box;
            min-height: 0;
            margin: 0 0 14px;
            overflow: hidden;
            color: var(--events-blue);
            font-size: 1.25rem;
            font-weight: 800;
            line-height: 1.35;
            overflow-wrap: anywhere;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 3;
        }

        .post-excerpt {
            display: -webkit-box;
            min-height: 0;
            margin: 0 0 18px;
            overflow: hidden;
            color: var(--events-muted);
            font-size: 0.94rem;
            line-height: 1.65;
            overflow-wrap: anywhere;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 3;
        }

        .post-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-top: auto;
        }

        .post-read-button {
            padding: 8px 15px;
            border: 0;
            border-radius: 50px;
            background: linear-gradient(135deg, #79312f, #a54b43);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 800;
            box-shadow: 0 10px 22px rgba(121, 49, 47, 0.22);
            transition: all 0.2s ease;
        }

        .post-read-button:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, #632522, #8e3d37);
            color: #ffffff;
        }

        .post-card-icon {
            color: var(--events-gold);
            font-size: 1rem;
            white-space: nowrap;
        }

        /* =========================
           EMPTY STATES
        ========================== */
        .events-empty-state {
            padding: 65px 20px;
            border: 1px solid rgba(91, 32, 33, 0.08);
            border-radius: 16px;
            background: #ffffff;
            text-align: center;
            box-shadow: 0 12px 30px rgba(7, 31, 73, 0.07);
        }

        .events-empty-state i {
            margin-bottom: 18px;
            color: var(--events-wine);
            font-size: 3.3rem;
        }

        #noSearchResults {
            display: none;
        }

        /* =========================
           MODAL
        ========================== */
        .post-modal .modal-content {
            overflow: hidden;
            border: 0;
            border-radius: 15px;
            box-shadow: 0 25px 70px rgba(7, 31, 73, 0.22);
        }

        .post-modal .modal-header {
            align-items: flex-start;
            padding: 22px 24px;
            border-bottom: 1px solid rgba(91, 32, 33, 0.08);
        }

        .post-modal .modal-title {
            padding-right: 18px;
            color: var(--events-blue);
            font-size: 1.45rem;
            line-height: 1.35;
        }

        .modal-category-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 9px;
            padding: 7px 12px;
            border-radius: 50px;
            background: #f2e8e1;
            color: var(--events-wine);
            font-size: 0.8rem;
            font-weight: 800;
        }

        .post-modal .modal-body {
            padding: 24px;
        }

        .post-modal-date {
            color: var(--events-red);
            font-weight: 800;
        }

        .post-modal-content-text {
            color: #555c69;
            font-size: 1rem;
            line-height: 1.8;
            overflow-wrap: anywhere;
        }

        .modal-gallery {
            display: grid;
            gap: 12px;
            margin-bottom: 22px;
        }

        .modal-gallery a {
            display: block;
            overflow: hidden;
            border-radius: 11px;
            background: #f1efec;
            box-shadow: 0 8px 20px rgba(7, 31, 73, 0.10);
        }

        .modal-gallery .image-main {
            padding: 7px;
        }

        .modal-gallery a:hover .image-main {
            transform: scale(1.018);
        }

        .modal-gallery a:hover .image-backdrop {
            transform: scale(1.13);
        }

        .modal-gallery.modal-gallery-count-1 {
            grid-template-columns: 1fr;
        }

        .modal-gallery.modal-gallery-count-1 a {
            aspect-ratio: 16 / 9;
        }

        .modal-gallery.modal-gallery-count-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .modal-gallery.modal-gallery-count-2 a,
        .modal-gallery.modal-gallery-count-3 a,
        .modal-gallery.modal-gallery-count-4 a,
        .modal-gallery.modal-gallery-count-many a {
            aspect-ratio: 16 / 10;
        }

        .modal-gallery.modal-gallery-count-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .modal-gallery.modal-gallery-count-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .modal-gallery.modal-gallery-count-5 {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }

        .modal-gallery.modal-gallery-count-5 a {
            aspect-ratio: 16 / 10;
        }

        .modal-gallery.modal-gallery-count-5 a:nth-child(1) {
            grid-column: 1 / span 2;
        }

        .modal-gallery.modal-gallery-count-5 a:nth-child(2) {
            grid-column: 3 / span 2;
        }

        .modal-gallery.modal-gallery-count-5 a:nth-child(3) {
            grid-column: 5 / span 2;
        }

        .modal-gallery.modal-gallery-count-5 a:nth-child(4) {
            grid-column: 1 / span 3;
        }

        .modal-gallery.modal-gallery-count-5 a:nth-child(5) {
            grid-column: 4 / span 3;
        }

        .modal-gallery.modal-gallery-count-many {
            grid-template-columns: repeat(
                auto-fit,
                minmax(min(100%, 250px), 1fr)
            );
        }

        .modal-fallback-frame {
            width: 100%;
            aspect-ratio: 16 / 9;
            max-height: 560px;
            margin-bottom: 22px;
            border-radius: 11px;
            box-shadow: 0 8px 22px rgba(7, 31, 73, 0.10);
        }

        .modal-fallback-frame .image-main {
            padding: 8px;
        }

        /* =========================
           PAGINATION
        ========================== */
        .events-pagination-bar {
            padding: 16px 18px;
            border: 1px solid rgba(91, 32, 33, 0.08);
            border-radius: 13px;
            background: #ffffff;
            box-shadow: 0 10px 26px rgba(7, 31, 73, 0.06);
        }

        .events-pagination-bar .form-select {
            min-width: 80px;
            border-color: rgba(91, 32, 33, 0.13);
            border-radius: 9px;
        }

        /* =========================
           RESPONSIVE
        ========================== */
        @media (max-width: 991.98px) {
            .events-hero {
                min-height: 560px;
                padding-top: 120px;
            }

            .events-toolbar .row {
                row-gap: 12px;
            }
        }

        @media (max-width: 767.98px) {
            .events-filter-group {
                justify-content: center;
            }

            .events-filter-button {
                flex: 1 1 auto;
            }

            .post-card-body {
                min-height: 285px;
            }

            .modal-gallery.modal-gallery-count-2,
            .modal-gallery.modal-gallery-count-3,
            .modal-gallery.modal-gallery-count-4,
            .modal-gallery.modal-gallery-count-5,
            .modal-gallery.modal-gallery-count-many {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .modal-gallery.modal-gallery-count-5 a:nth-child(1),
            .modal-gallery.modal-gallery-count-5 a:nth-child(2),
            .modal-gallery.modal-gallery-count-5 a:nth-child(3),
            .modal-gallery.modal-gallery-count-5 a:nth-child(4),
            .modal-gallery.modal-gallery-count-5 a:nth-child(5) {
                grid-column: auto;
            }
        }

        @media (max-width: 575.98px) {
            .smart-image-frame .image-main {
                padding: 2px;
            }

            .modal-gallery .image-main,
            .modal-fallback-frame .image-main {
                padding: 4px;
            }

            .events-hero {
                min-height: 520px;
            }

            .events-toolbar {
                padding: 11px;
            }

            .post-category-badge,
            .post-year-badge {
                top: 11px;
                min-height: 30px;
                font-size: 0.7rem;
            }

            .post-category-badge {
                left: 11px;
            }

            .post-year-badge {
                right: 11px;
            }

            .post-card-body {
                min-height: 0;
            }

            .post-title,
            .post-excerpt {
                min-height: 0;
            }

            .modal-gallery.modal-gallery-count-2,
            .modal-gallery.modal-gallery-count-3,
            .modal-gallery.modal-gallery-count-4,
            .modal-gallery.modal-gallery-count-5,
            .modal-gallery.modal-gallery-count-many {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <!-- Topbar Start -->
    <div class="container-fluid bg-dark px-5 d-none d-lg-block">
        <div class="row gx-0">
            <div class="col-lg-8 text-center text-lg-start mb-2 mb-lg-0">
                <div class="d-inline-flex align-items-center" style="height: 45px;">
                    <small class="me-3 text-light">
                        <i class="fa fa-map-marker-alt me-2"></i>
                        Albukhary International University
                    </small>
                    <small class="text-light">
                        <i class="fa fa-envelope-open me-2"></i>
                        <a
                            class="text-light"
                            href="mailto:amsa@student.aiu.edu.my"
                        >amsa@student.aiu.edu.my</a>
                    </small>
                </div>
            </div>

            <div class="col-lg-4 text-center text-lg-end">
                <div class="d-inline-flex align-items-center" style="height: 45px;">
                    <a
                        class="btn btn-sm btn-outline-light btn-sm-square rounded-circle me-2"
                        href="https://www.facebook.com/amsa.aiu/about/?locale=ms_MY&_rdr"
                        target="_blank"
                        rel="noopener"
                        aria-label="AMSA Facebook"
                    ><i class="fab fa-facebook-f fw-normal"></i></a>

                    <a
                        class="btn btn-sm btn-outline-light btn-sm-square rounded-circle me-2"
                        href="https://my.linkedin.com/company/amsa-aiu-myanmar-student-association"
                        target="_blank"
                        rel="noopener"
                        aria-label="AMSA LinkedIn"
                    ><i class="fab fa-linkedin-in fw-normal"></i></a>

                    <a
                        class="btn btn-sm btn-outline-light btn-sm-square rounded-circle"
                        href="https://www.instagram.com/amsa_aiu/"
                        target="_blank"
                        rel="noopener"
                        aria-label="AMSA Instagram"
                    ><i class="fab fa-instagram fw-normal"></i></a>
                </div>
            </div>
        </div>
    </div>
    <!-- Topbar End -->

    <!-- Navbar and Hero Start -->
    <div class="container-fluid position-relative p-0">
        <nav class="navbar navbar-expand-lg navbar-dark px-5 py-3 py-lg-0">
            <a href="index.html" class="navbar-brand p-0">
                <img src="img/logo.png" alt="AMSA" class="navbar-logo">
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarCollapse"
            >
                <span class="fa fa-bars"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarCollapse">
                <div class="navbar-nav ms-auto py-0">
                    <a href="index.html" class="nav-item nav-link">Home</a>
                    <a href="events.php" class="nav-item nav-link active">
                        Events & News
                    </a>

                    <div class="nav-item dropdown">
                        <a
                            href="#"
                            class="nav-link dropdown-toggle"
                            data-bs-toggle="dropdown"
                        >About</a>
                        <div class="dropdown-menu m-0">
                            <a href="about.html" class="dropdown-item">About Us</a>
                            <a href="achievements.php" class="dropdown-item">
                                Achievements
                            </a>
                            <a href="committee.html" class="dropdown-item">
                                Top Management
                            </a>
                        </div>
                    </div>

                    <div class="nav-item dropdown">
                        <a
                            href="#"
                            class="nav-link dropdown-toggle"
                            data-bs-toggle="dropdown"
                        >Projects</a>
                        <div class="dropdown-menu m-0">
                            <a href="cme.php" class="dropdown-item">
                                Community Engagements
                            </a>
                            <a href="fundraising.php" class="dropdown-item">
                                Fundraising
                            </a>
                        </div>
                    </div>

                    <a href="contact.html" class="nav-item nav-link">Contact</a>
                    <a href="devteam.html" class="nav-item nav-link">Dev Team</a>
                </div>

                <a
                    href="point/login.php"
                    class="btn amsa-btn amsa-login-btn py-2 px-4 ms-3"
                >Login</a>

                <a
                    href="point/register.php"
                    class="btn btn-primary amsa-btn amsa-btn-primary amsa-register-btn py-2 px-4 ms-3"
                >Register</a>
            </div>
        </nav>

        <header class="events-hero amsa-page-header">
            <div class="container">
                <div class="amsa-hero-breadcrumb mb-3">
                    <a href="index.html">Home</a>
                    <span>Events & News</span>
                </div>

                <span class="hero-kicker">AMSA Updates</span>

                <h1>Stories, events, and student moments in one place.</h1>

                <p>
                    Follow AMSA announcements, community engagement programs,
                    workshops, and the latest news from our student community.
                </p>

                <div class="hero-stats">
                    <div class="hero-stat">
                        <strong><?php echo (int) $totalPosts; ?></strong>
                        <span>Current results</span>
                    </div>

                    <div class="hero-stat">
                        <strong><?php echo (int) $totalNews; ?></strong>
                        <span>News</span>
                    </div>

                    <div class="hero-stat">
                        <strong><?php echo (int) $totalEvents; ?></strong>
                        <span>Events</span>
                    </div>
                </div>
            </div>
        </header>
    </div>
    <!-- Navbar and Hero End -->

    <!-- Events and News Start -->
    <main class="events-list-section py-5">
        <div class="container py-5">
            <div
                class="events-section-heading text-center mb-4 wow fadeInUp"
                data-wow-delay="0.1s"
            >
                <h6 class="events-section-kicker mb-2">Our Latest Updates</h6>
                <h2 class="mb-3">Events & News</h2>
                <p class="mb-0">
                    Every frame below is filled automatically using the title,
                    content, category, date, and images posted from the admin panel.
                </p>
            </div>

            <!-- Filter and Search -->
            <div
                class="events-toolbar mb-5 wow fadeInUp"
                data-wow-delay="0.2s"
            >
                <div class="row g-3 align-items-center">
                    <div class="col-lg-8">
                        <div class="events-filter-group">
                            <?php foreach ($filterLabels as $filter => $label): ?>
                                <a
                                    class="events-filter-button text-decoration-none <?php echo $categoryFilter === $filter ? 'active' : ''; ?>"
                                    href="<?php echo htmlspecialchars(eventsPageUrl([
                                        'category' => $filter,
                                        'page' => 1
                                    ])); ?>"
                                >
                                    <?php echo htmlspecialchars($label); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="input-group events-search">
                            <span class="input-group-text">
                                <i class="fa fa-search"></i>
                            </span>
                            <input
                                id="postSearch"
                                type="search"
                                class="form-control"
                                placeholder="Search title or content"
                                aria-label="Search posts"
                            >
                        </div>
                    </div>
                </div>
            </div>

            <?php if (empty($posts)): ?>
                <div class="events-empty-state amsa-empty-state">
                    <i class="fas fa-newspaper"></i>
                    <h3>No News or Events Yet</h3>
                    <p class="mb-0">
                        Add a post from the admin dashboard and it will appear here
                        automatically.
                    </p>
                </div>
            <?php else: ?>
                <div class="row g-4 align-items-stretch" id="postGrid">
                    <?php foreach ($posts as $index => $post): ?>
                        <?php
                        $postId = (int) $post['id'];
                        $images = getEventImages($postId);
                        $displayImages = array_slice($images, 0, 5);
                        $galleryCount = count($displayImages);
                        $remainingImages = max(0, count($images) - 5);
                        $label = postCategoryLabel($post['category']);
                        $title = postText($post['title']);
                        $excerpt = postExcerpt($post['content'], 145);
                        $searchText = strtolower(
                            htmlspecialchars_decode((string) $post['title']) . ' ' .
                            strip_tags(normalizePostContent($post['content']))
                        );
                        $fallbackImage = 'img/blog-1.jpg';
                        $uploadTimestamp = !empty($post['upload_date'])
                            ? strtotime($post['upload_date'])
                            : false;
                        ?>

                        <div
                            class="col-lg-4 col-md-6 post-column post-item wow fadeInUp"
                            data-wow-delay="<?php echo number_format(
                                0.1 + (($index % 3) * 0.15),
                                2
                            ); ?>s"
                            data-search="<?php echo htmlspecialchars(
                                $searchText,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                        >
                            <article class="post-card d-flex flex-column amsa-card">
                                <div class="post-card-media">
                                    <?php if (!empty($displayImages)): ?>
                                        <div class="post-gallery gallery-count-<?php echo (int) $galleryCount; ?>">
                                            <?php foreach ($displayImages as $imageIndex => $cardImage): ?>
                                                <a
                                                    href="#"
                                                    class="smart-image-frame"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#postModal<?php echo $postId; ?>"
                                                    aria-label="Open <?php echo $title; ?>"
                                                >
                                                    <img
                                                        class="image-backdrop"
                                                        src="uploads/<?php echo htmlspecialchars(
                                                            basename($cardImage['img_name'])
                                                        ); ?>"
                                                        alt=""
                                                        aria-hidden="true"
                                                        loading="lazy"
                                                        decoding="async"
                                                    >
                                                    <img
                                                        class="image-main"
                                                        src="uploads/<?php echo htmlspecialchars(
                                                            basename($cardImage['img_name'])
                                                        ); ?>"
                                                        alt="<?php echo $title; ?> image <?php echo (int) $imageIndex + 1; ?>"
                                                        loading="lazy"
                                                        decoding="async"
                                                    >

                                                    <?php if (
                                                        $remainingImages > 0 &&
                                                        $imageIndex === 4
                                                    ): ?>
                                                        <span class="post-more-images">
                                                            +<?php echo (int) $remainingImages; ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <a
                                            href="#"
                                            class="smart-image-frame"
                                            data-bs-toggle="modal"
                                            data-bs-target="#postModal<?php echo $postId; ?>"
                                            aria-label="Open <?php echo $title; ?>"
                                        >
                                            <img
                                                class="image-backdrop"
                                                src="<?php echo htmlspecialchars($fallbackImage); ?>"
                                                alt=""
                                                aria-hidden="true"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                            <img
                                                class="image-main"
                                                src="<?php echo htmlspecialchars($fallbackImage); ?>"
                                                alt="<?php echo $title; ?>"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        </a>
                                    <?php endif; ?>

                                    <span class="post-category-badge">
                                        <i class="fa fa-tag"></i>
                                        <?php echo htmlspecialchars($label); ?>
                                    </span>

                                    <span class="post-year-badge">
                                        <?php echo $uploadTimestamp
                                            ? date('Y', $uploadTimestamp)
                                            : 'N/A'; ?>
                                    </span>
                                </div>

                                <div class="post-card-body">
                                    <div class="post-date-line">
                                        <i class="fa fa-calendar-alt"></i>
                                        <span>
                                            <?php echo $uploadTimestamp
                                                ? date('d F Y', $uploadTimestamp)
                                                : 'Date not available'; ?>
                                        </span>
                                    </div>

                                    <h3 class="post-title">
                                        <?php echo $title; ?>
                                    </h3>

                                    <p class="post-excerpt">
                                        <?php echo htmlspecialchars(
                                            $excerpt,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </p>

                                    <div class="post-card-footer">
                                        <button
                                            class="post-read-button"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#postModal<?php echo $postId; ?>"
                                        >
                                            Read More
                                        </button>

                                        <span class="post-card-icon">
                                            <i class="fas fa-calendar-check"></i>
                                        </span>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="noSearchResults" class="events-empty-state mt-4">
                    <i class="fas fa-search"></i>
                    <h3>No Matching Posts</h3>
                    <p class="mb-0">
                        Try another word or clear the search field.
                    </p>
                </div>

                <!-- Pagination -->
                <div
                    class="events-pagination-bar d-flex justify-content-between align-items-center flex-wrap gap-3 mt-5"
                >
                    <span class="text-muted">
                        Showing page <?php echo (int) $contentPage; ?> of
                        <?php echo (int) $totalPages; ?>
                        (<?php echo (int) $totalPosts; ?> posts)
                    </span>

                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <form method="GET" class="d-inline-flex gap-2">
                            <input
                                type="hidden"
                                name="category"
                                value="<?php echo htmlspecialchars($categoryFilter); ?>"
                            >
                            <input type="hidden" name="page" value="1">

                            <select
                                name="per_page"
                                class="form-select"
                                onchange="this.form.submit()"
                                aria-label="Posts per page"
                            >
                                <?php foreach ([9, 18, 27] as $option): ?>
                                    <option
                                        value="<?php echo $option; ?>"
                                        <?php echo $contentPerPage === $option
                                            ? 'selected'
                                            : ''; ?>
                                    >
                                        <?php echo $option; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <a
                            class="btn btn-outline-primary amsa-btn <?php echo $contentPage <= 1 ? 'disabled' : ''; ?>"
                            href="<?php echo htmlspecialchars(eventsPageUrl([
                                'page' => max(1, $contentPage - 1)
                            ])); ?>"
                            <?php echo $contentPage <= 1
                                ? 'aria-disabled="true" tabindex="-1"'
                                : ''; ?>
                        >Previous</a>

                        <a
                            class="btn btn-outline-primary amsa-btn <?php echo $contentPage >= $totalPages ? 'disabled' : ''; ?>"
                            href="<?php echo htmlspecialchars(eventsPageUrl([
                                'page' => min($totalPages, $contentPage + 1)
                            ])); ?>"
                            <?php echo $contentPage >= $totalPages
                                ? 'aria-disabled="true" tabindex="-1"'
                                : ''; ?>
                        >Next</a>
                    </div>
                </div>

                <!-- Post Modals -->
                <?php foreach ($posts as $post): ?>
                    <?php
                    $postId = (int) $post['id'];
                    $images = getEventImages($postId);
                    $imageCount = count($images);
                    $label = postCategoryLabel($post['category']);
                    $title = postText($post['title']);
                    $normalizedContent = normalizePostContent($post['content']);
                    $safeContent = htmlspecialchars(
                        $normalizedContent,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    $uploadTimestamp = !empty($post['upload_date'])
                        ? strtotime($post['upload_date'])
                        : false;

                    if ($imageCount <= 5) {
                        $modalGalleryClass = 'modal-gallery-count-' . max(1, $imageCount);
                    } else {
                        $modalGalleryClass = 'modal-gallery-count-many';
                    }
                    ?>

                    <div
                        class="modal fade post-modal"
                        id="postModal<?php echo $postId; ?>"
                        tabindex="-1"
                        aria-labelledby="postModalLabel<?php echo $postId; ?>"
                        aria-hidden="true"
                    >
                        <div class="modal-dialog modal-dialog-centered modal-xl">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <div>
                                        <span class="modal-category-badge">
                                            <i class="fa fa-tag"></i>
                                            <?php echo htmlspecialchars($label); ?>
                                        </span>

                                        <h5
                                            class="modal-title"
                                            id="postModalLabel<?php echo $postId; ?>"
                                        >
                                            <?php echo $title; ?>
                                        </h5>
                                    </div>

                                    <button
                                        type="button"
                                        class="btn-close"
                                        data-bs-dismiss="modal"
                                        aria-label="Close"
                                    ></button>
                                </div>

                                <div class="modal-body">
                                    <?php if (!empty($images)): ?>
                                        <div class="modal-gallery <?php echo $modalGalleryClass; ?>">
                                            <?php foreach ($images as $imageIndex => $modalImage): ?>
                                                <a
                                                    href="uploads/<?php echo htmlspecialchars(
                                                        basename($modalImage['img_name'])
                                                    ); ?>"
                                                    class="smart-image-frame"
                                                    target="_blank"
                                                    rel="noopener"
                                                >
                                                    <img
                                                        class="image-backdrop"
                                                        src="uploads/<?php echo htmlspecialchars(
                                                            basename($modalImage['img_name'])
                                                        ); ?>"
                                                        alt=""
                                                        aria-hidden="true"
                                                        loading="lazy"
                                                        decoding="async"
                                                    >
                                                    <img
                                                        class="image-main"
                                                        src="uploads/<?php echo htmlspecialchars(
                                                            basename($modalImage['img_name'])
                                                        ); ?>"
                                                        alt="<?php echo $title; ?> image <?php echo (int) $imageIndex + 1; ?>"
                                                        loading="lazy"
                                                        decoding="async"
                                                    >
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="modal-fallback-frame smart-image-frame">
                                            <img
                                                class="image-backdrop"
                                                src="img/blog-1.jpg"
                                                alt=""
                                                aria-hidden="true"
                                            >
                                            <img
                                                class="image-main"
                                                src="img/blog-1.jpg"
                                                alt="<?php echo $title; ?>"
                                            >
                                        </div>
                                    <?php endif; ?>

                                    <p class="post-modal-date mb-3">
                                        <i class="fa fa-calendar-alt me-2"></i>
                                        <?php echo $uploadTimestamp
                                            ? date('F d, Y', $uploadTimestamp)
                                            : 'Date not available'; ?>
                                    </p>

                                    <div class="post-modal-content-text">
                                        <?php echo nl2br($safeContent); ?>
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button
                                        type="button"
                                        class="btn btn-secondary"
                                        data-bs-dismiss="modal"
                                    >Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
    <!-- Events and News End -->

    <!-- Footer Start -->
    <div
        class="container-fluid bg-dark text-light mt-5 wow fadeInUp"
        data-wow-delay="0.1s"
    >
        <div class="container">
            <div class="row gx-5">
                <div class="col-lg-4 col-md-6 footer-about">
                    <div
                        class="d-flex flex-column align-items-center justify-content-center text-center h-100 bg-primary p-4"
                    >
                        <a href="index.html" class="navbar-brand p-0">
                            <img
                                src="img/logo.png"
                                alt="AMSA AIU"
                                class="navbar-logo"
                            >
                        </a>

                        <p class="mt-3 mb-4">
                            AMSA AIU supports Myanmar students at Albukhary
                            International University through community, culture,
                            leadership, and service.
                        </p>

                        <div class="d-flex">
                            <a
                                class="btn btn-primary btn-square me-2"
                                href="https://www.facebook.com/amsa.aiu/about/?locale=ms_MY&_rdr"
                                target="_blank"
                                rel="noopener"
                                aria-label="AMSA Facebook"
                            ><i class="fab fa-facebook-f fw-normal"></i></a>

                            <a
                                class="btn btn-primary btn-square me-2"
                                href="https://my.linkedin.com/company/amsa-aiu-myanmar-student-association"
                                target="_blank"
                                rel="noopener"
                                aria-label="AMSA LinkedIn"
                            ><i class="fab fa-linkedin-in fw-normal"></i></a>

                            <a
                                class="btn btn-primary btn-square"
                                href="https://www.instagram.com/amsa_aiu/"
                                target="_blank"
                                rel="noopener"
                                aria-label="AMSA Instagram"
                            ><i class="fab fa-instagram fw-normal"></i></a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8 col-md-6">
                    <div class="row gx-5">
                        <div class="col-lg-4 col-md-12 pt-5 mb-5">
                            <div
                                class="section-title section-title-sm position-relative pb-3 mb-4"
                            >
                                <h3 class="text-light mb-0">Contact</h3>
                            </div>

                            <div class="d-flex mb-2">
                                <i class="bi bi-geo-alt text-primary me-2"></i>
                                <p class="mb-0">
                                    Albukhary International University
                                </p>
                            </div>

                            <div class="d-flex mb-2">
                                <i class="bi bi-envelope-open text-primary me-2"></i>
                                <p class="mb-0">
                                    <a
                                        class="text-light"
                                        href="mailto:amsa@student.aiu.edu.my"
                                    >amsa@student.aiu.edu.my</a>
                                </p>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-12 pt-0 pt-lg-5 mb-5">
                            <div
                                class="section-title section-title-sm position-relative pb-3 mb-4"
                            >
                                <h3 class="text-light mb-0">AMSA</h3>
                            </div>

                            <div
                                class="link-animated d-flex flex-column justify-content-start"
                            >
                                <a class="text-light mb-2" href="index.html">
                                    <i class="bi bi-arrow-right text-primary me-2"></i>
                                    Home
                                </a>
                                <a class="text-light mb-2" href="about.html">
                                    <i class="bi bi-arrow-right text-primary me-2"></i>
                                    About AMSA
                                </a>
                                <a class="text-light mb-2" href="committee.html">
                                    <i class="bi bi-arrow-right text-primary me-2"></i>
                                    Committee
                                </a>
                                <a class="text-light" href="contact.html">
                                    <i class="bi bi-arrow-right text-primary me-2"></i>
                                    Contact
                                </a>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-12 pt-0 pt-lg-5 mb-5">
                            <div
                                class="section-title section-title-sm position-relative pb-3 mb-4"
                            >
                                <h3 class="text-light mb-0">Programs</h3>
                            </div>

                            <div
                                class="link-animated d-flex flex-column justify-content-start"
                            >
                                <a class="text-light mb-2" href="events.php">
                                    <i class="bi bi-arrow-right text-primary me-2"></i>
                                    Events & News
                                </a>
                                <a class="text-light mb-2" href="achievements.php">
                                    <i class="bi bi-arrow-right text-primary me-2"></i>
                                    Achievements
                                </a>
                                <a class="text-light mb-2" href="cme.php">
                                    <i class="bi bi-arrow-right text-primary me-2"></i>
                                    Community Engagement
                                </a>
                                <a class="text-light" href="fundraising.php">
                                    <i class="bi bi-arrow-right text-primary me-2"></i>
                                    Fundraising
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div
        class="container-fluid text-white footer-copyright"
        style="background: #320010; border-top: 1px solid rgba(255,255,255,0.08);"
    >
        <div class="container text-center">
            <div class="row justify-content-end">
                <div class="col-lg-8 col-md-6">
                    <div
                        class="d-flex align-items-center justify-content-center"
                        style="height: 75px;"
                    >
                        <p class="mb-0">
                            &copy;
                            <a
                                class="text-white border-bottom"
                                href="index.html"
                            >AMSA AIU</a>.
                            All Rights Reserved.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer End -->

    <!-- Back to Top -->
    <a
        href="#"
        class="btn btn-lg btn-primary btn-lg-square rounded back-to-top"
    ><i class="bi bi-arrow-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/counterup/counterup.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>

    <script>
        const searchInput = document.getElementById('postSearch');
        const postItems = document.querySelectorAll('.post-item');
        const noSearchResults = document.getElementById('noSearchResults');

        function applyPostSearch() {
            const query = (searchInput?.value || '').trim().toLowerCase();
            let visiblePosts = 0;

            postItems.forEach((post) => {
                const searchText = (post.dataset.search || '').toLowerCase();
                const isVisible = !query || searchText.includes(query);

                post.style.display = isVisible ? '' : 'none';

                if (isVisible) {
                    visiblePosts += 1;
                }
            });

            if (noSearchResults) {
                noSearchResults.style.display = visiblePosts === 0
                    ? 'block'
                    : 'none';
            }
        }

        searchInput?.addEventListener('input', applyPostSearch);
    </script>
</body>

</html>

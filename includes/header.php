<?php
/**
 * Header global aplikasi Si-Tani.
 * Memuat Google Fonts, Tailwind CSS CDN, Lucide Icons CDN, Chart.js CDN,
 * dan konfigurasi desain visual Everyday Utility.
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Si-Tani — Sistem Informasi Pertanian Terpadu';
$isAuthOrPublic = $isAuthOrPublic ?? false;
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        heading: ['Plus Jakarta Sans', 'Inter', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        primary: '#00A859',
                        primaryHover: '#008F4C',
                        primarySoft: '#ECFDF5',
                        canvas: '#F3F4F6',
                        ink: '#1E293B',
                        muted: '#64748B',
                    }
                }
            }
        };
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        html {
            font-size: 16px;
        }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: #F3F4F6;
            color: #1E293B;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, h4, .font-heading {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
        }
        .touch-target {
            min-height: 44px;
        }
        input:not([type="checkbox"]):not([type="radio"]),
        select,
        textarea {
            min-height: 44px;
        }
        button,
        a.btn-touch {
            min-height: 44px;
        }
        .modal-backdrop {
            background-color: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(2px);
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: #FFFFFF !important;
            }
        }
    </style>
    <script>
        window.SITANI_BASE_URL = <?= json_encode(base_url(''), JSON_UNESCAPED_SLASHES) ?>;
    </script>
</head>
<body class="min-h-screen bg-[#F3F4F6] text-[#1E293B]">
<?php if (!$isAuthOrPublic): ?>
<div class="min-h-screen flex">
<?php endif; ?>

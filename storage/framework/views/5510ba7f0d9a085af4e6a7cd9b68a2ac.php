<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>" />
    <title><?php echo $__env->yieldContent('title', 'Manajemen Pengguna & Hak Akses — Desa Tirta App'); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />

    <link rel="stylesheet" href="<?php echo e(asset('css/akun-peran.css')); ?>" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "surface-container-high": "#e0ebdf",
                        "on-secondary-container": "#55684d",
                        "background": "#f1fcf0",
                        "surface-container-highest": "#dae5da",
                        "surface-bright": "#f1fcf0",
                        "on-error": "#ffffff",
                        "on-primary-fixed-variant": "#344c3d",
                        "secondary": "#516449",
                        "on-tertiary-container": "#d7ad86",
                        "on-primary-container": "#a1bca8",
                        "primary-container": "#344c3d",
                        "surface-container-low": "#ebf7eb",
                        "primary": "#1e3527",
                        "error": "#ba1a1a",
                        "surface-container": "#e6f1e5",
                        "on-surface": "#141e17",
                        "on-error-container": "#93000a",
                        "on-surface-variant": "#424843",
                        "inverse-surface": "#29332b",
                        "on-background": "#141e17",
                        "on-tertiary-fixed-variant": "#5f4022",
                        "tertiary-container": "#5e4022",
                        "error-container": "#ffdad6",
                        "primary-fixed-dim": "#b2cdb9",
                        "surface-variant": "#dae5da",
                        "on-secondary": "#ffffff",
                        "on-tertiary": "#ffffff",
                        "outline-variant": "#c2c8c1",
                        "primary-fixed": "#cde9d5",
                        "on-primary": "#ffffff",
                        "surface": "#f1fcf0",
                        "surface-tint": "#4b6454",
                        "tertiary-fixed": "#ffdcbe",
                        "on-secondary-fixed-variant": "#394c33",
                        "secondary-container": "#d0e6c4",
                        "surface-dim": "#d2ddd1",
                        "on-secondary-fixed": "#0f1f0a",
                        "on-tertiary-fixed": "#2d1600",
                        "tertiary-fixed-dim": "#eabe96",
                        "tertiary": "#452a0e",
                        "on-primary-fixed": "#082013",
                        "inverse-on-surface": "#e9f4e8",
                        "outline": "#737973",
                        "surface-container-lowest": "#ffffff",
                        "inverse-primary": "#b2cdb9",
                        "secondary-fixed-dim": "#b7cdac",
                        "secondary-fixed": "#d3e9c7",
                        "on-primary-fixed": "#082013",
                        "on-secondary-container": "#55684d",
                        "surface": "#f1fcf0"
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    spacing: {
                        "gutter-desktop": "1.5rem",
                        "margin": "1rem",
                        "space-md": "1rem",
                        "space-sm": "0.5rem",
                        "space-xs": "0.25rem",
                        "space-lg": "1.5rem",
                        "margin-desktop": "1.75rem",
                        "gutter": "1.25rem",
                        "space-xl": "2rem"
                    },
                    fontFamily: {
                        "caption": ["Inter", "sans-serif"],
                        "headline-sm": ["Plus Jakarta Sans", "sans-serif"],
                        "display-lg": ["Plus Jakarta Sans", "sans-serif"],
                        "headline-lg": ["Plus Jakarta Sans", "sans-serif"],
                        "metric-lg": ["Inter", "sans-serif"],
                        "metric-md": ["Inter", "sans-serif"],
                        "body-md": ["Inter", "sans-serif"],
                        "label-md": ["Inter", "sans-serif"],
                        "title-md": ["Plus Jakarta Sans", "sans-serif"],
                        "body-semibold": ["Inter", "sans-serif"],
                        "headline-lg-mobile": ["Plus Jakarta Sans", "sans-serif"],
                        "label-sm": ["Inter", "sans-serif"],
                        "headline-md": ["Plus Jakarta Sans", "sans-serif"]
                    },
                    fontSize: {
                        "caption": ["12px", { "lineHeight": "16px", "fontWeight": "400" }],
                        "headline-sm": ["18px", { "lineHeight": "26px", "fontWeight": "600" }],
                        "display-lg": ["30px", { "lineHeight": "38px", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "headline-lg": ["26px", { "lineHeight": "34px", "letterSpacing": "-0.015em", "fontWeight": "600" }],
                        "metric-lg": ["28px", { "lineHeight": "34px", "letterSpacing": "-0.02em", "fontWeight": "600" }],
                        "metric-md": ["24px", { "lineHeight": "30px", "letterSpacing": "-0.01em", "fontWeight": "600" }],
                        "body-md": ["14px", { "lineHeight": "22px", "fontWeight": "400" }],
                        "label-md": ["13px", { "lineHeight": "18px", "fontWeight": "500" }],
                        "title-md": ["14px", { "lineHeight": "20px", "letterSpacing": "0.01em", "fontWeight": "600" }],
                        "body-semibold": ["14px", { "lineHeight": "22px", "fontWeight": "600" }],
                        "headline-lg-mobile": ["22px", { "lineHeight": "28px", "letterSpacing": "-0.01em", "fontWeight": "600" }],
                        "label-sm": ["12px", { "lineHeight": "16px", "fontWeight": "500" }],
                        "headline-md": ["20px", { "lineHeight": "28px", "letterSpacing": "-0.01em", "fontWeight": "600" }]
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-surface font-body-md text-body-md text-on-surface antialiased">
    <?php echo $__env->make('partials.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div id="main-shell" class="pl-[250px] max-lg:pl-0">
        <?php echo $__env->make('partials.topbar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <main class="w-full pt-[72px] min-h-screen bg-surface px-margin-desktop py-space-lg">
            <div class="flex flex-col w-full space-y-space-lg pb-space-xl">
                <?php echo $__env->yieldContent('content'); ?>
            </div>
        </main>
    </div>

    <script src="<?php echo e(asset('js/akun-peran.js')); ?>"></script>
    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH D:\Adam\Tugas Kuliah\S5\Prot Prot\BUMDes-ASP-\resources\views/layouts/app-akun.blade.php ENDPATH**/ ?>
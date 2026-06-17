<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - DapurCari' : 'DapurCari'; ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600&family=Quicksand:wght@600;700&display=swap" rel="stylesheet">
    
    <!-- Material Symbols Outlined -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />

    <!-- Tailwind CDN -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    
    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#a03c00',
                        'primary-container': '#c84d00',
                        'primary-fixed': '#ffdbcd',
                        'primary-fixed-dim': '#ffb596',
                        'on-primary': '#ffffff',
                        'on-primary-container': '#fffbff',
                        'on-primary-fixed': '#360f00',
                        'on-primary-fixed-variant': '#7d2d00',
                        secondary: '#8e4e14',
                        'secondary-container': '#ffab69',
                        'secondary-fixed': '#ffdcc4',
                        'secondary-fixed-dim': '#ffb780',
                        'on-secondary': '#ffffff',
                        'on-secondary-container': '#783d01',
                        'on-secondary-fixed': '#2f1400',
                        'on-secondary-fixed-variant': '#6f3800',
                        tertiary: '#00685d',
                        'tertiary-container': '#008376',
                        'tertiary-fixed': '#8cf5e4',
                        'tertiary-fixed-dim': '#6fd8c8',
                        'on-tertiary': '#ffffff',
                        'on-tertiary-container': '#f4fffb',
                        'on-tertiary-fixed': '#00201c',
                        'on-tertiary-fixed-variant': '#005048',
                        surface: '#fcf9f8',
                        'surface-dim': '#dcd9d9',
                        'surface-bright': '#fcf9f8',
                        'surface-tint': '#a43e00',
                        'surface-variant': '#e4e2e1',
                        'surface-container': '#f0eded',
                        'surface-container-low': '#f6f3f2',
                        'surface-container-high': '#eae7e7',
                        'surface-container-highest': '#e4e2e1',
                        'surface-container-lowest': '#ffffff',
                        'on-surface': '#1b1c1c',
                        'on-surface-variant': '#594238',
                        'on-background': '#1b1c1c',
                        background: '#fcf9f8',
                        outline: '#8d7166',
                        'outline-variant': '#e1c0b3',
                        error: '#ba1a1a',
                        'error-container': '#ffdad6',
                        'on-error': '#ffffff',
                        'on-error-container': '#93000a',
                        'inverse-surface': '#303030',
                        'inverse-on-surface': '#f3f0f0',
                        'inverse-primary': '#ffb596'
                    },
                    spacing: {
                        xs: '4px',
                        sm: '8px',
                        md: '16px',
                        lg: '24px',
                        xl: '40px',
                        gutter: '20px',
                        'margin-mobile': '16px',
                        unit: '4px'
                    },
                    maxWidth: {
                        'container-max': '1200px'
                    },
                    borderRadius: {
                        DEFAULT: '0.25rem',
                        lg: '0.5rem',
                        xl: '0.75rem',
                        full: '9999px'
                    },
                    fontFamily: {
                        'headline-xl': ['Quicksand', 'sans-serif'],
                        'headline-lg': ['Quicksand', 'sans-serif'],
                        'headline-md': ['Quicksand', 'sans-serif'],
                        'headline-sm': ['Quicksand', 'sans-serif'],
                        'body-lg': ['Plus Jakarta Sans', 'sans-serif'],
                        'body-md': ['Plus Jakarta Sans', 'sans-serif'],
                        'label-md': ['Plus Jakarta Sans', 'sans-serif']
                    },
                    fontSize: {
                        'headline-xl': ['40px', { lineHeight: '48px', letterSpacing: '-0.02em', fontWeight: '700' }],
                        'headline-lg': ['32px', { lineHeight: '40px', letterSpacing: '-0.01em', fontWeight: '700' }],
                        'headline-md': ['24px', { lineHeight: '32px', fontWeight: '600' }],
                        'headline-sm': ['20px', { lineHeight: '28px', fontWeight: '600' }],
                        'body-lg': ['18px', { lineHeight: '28px', fontWeight: '400' }],
                        'body-md': ['16px', { lineHeight: '24px', fontWeight: '400' }],
                        'label-md': ['14px', { lineHeight: '20px', letterSpacing: '0.05em', fontWeight: '600' }]
                    }
                }
            }
        }
    </script>

    <!-- Material Symbols Custom Styles (Standard CSS to avoid Tailwind parser issues) -->
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            font-display: block;
        }
        .fill-1 {
            font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24 !important;
        }
    </style>

    <!-- Base Styles -->
    <style type="text/tailwindcss">
        @layer base {
            body {
                background-color: theme('colors.surface');
                color: theme('colors.on-surface');
            }
        }
    </style>
</head>

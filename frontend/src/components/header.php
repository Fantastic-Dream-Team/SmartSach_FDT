<?php
// Determinar ruta base para los enlaces relativos
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

// Determinar ruta actual normalizada para resaltar el enlace activo en el menú
$rawUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$baseTrim = rtrim($base, '/');
if ($baseTrim !== '' && str_starts_with($rawUri, $baseTrim)) {
    $currentRoute = substr($rawUri, strlen($baseTrim));
} else {
    $currentRoute = $rawUri;
}
$currentRoute = ($currentRoute === '' || $currentRoute === '/' || $currentRoute === '/index.php')
    ? '/'
    : '/' . trim($currentRoute, '/');

$navClass = static function (array $routes, bool $withFlex = false) use ($currentRoute): string {
    $isActive = in_array($currentRoute, $routes, true);
    $layout = $withFlex ? 'flex items-center gap-1.5 ' : '';
    if ($isActive) {
        return $layout . 'text-[#69ff87] font-bold border-b-2 border-[#00c46a] pb-1 transition-all';
    }
    return $layout . 'text-white/90 hover:text-[#9fcfb6] border-b-2 border-transparent pb-1 transition-all';
};

$mobileNavClass = static function (array $routes) use ($currentRoute): string {
    $isActive = in_array($currentRoute, $routes, true);
    if ($isActive) {
        return 'block text-[#69ff87] font-bold bg-white/10 border-l-4 border-[#00c46a] pl-3 py-1.5 rounded-r-lg';
    }
    return 'block text-white/90 hover:text-[#9fcfb6] hover:bg-white/5 pl-3 py-1.5 rounded-lg transition-colors';
};

// Contador de notificaciones provisto por los controladores (sin consultas en vista)
$notifRepliesCount = (int)($notifRepliesCount ?? 0);

// Carga condicional de librerías de mapas (definida por cada vista antes de incluir header.php)
$loadLeaflet = !empty($loadLeaflet);
$loadLeafletRouting = !empty($loadLeafletRouting);
?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>smartSACH - Servicios Ambientales de Chiriquí</title>

    <!-- Tailwind CSS v3.4.17 con plugins -->
    <script src="https://cdn.tailwindcss.com/3.4.17?plugins=forms,container-queries"></script>

    <!-- Google Fonts (Inter + Material Symbols Outlined) -->
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" crossorigin="anonymous"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet" crossorigin="anonymous"/>

    <?php if ($loadLeaflet): ?>
        <!-- Leaflet.js v1.9.4 con Subresource Integrity (SRI) -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous"/>
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
    <?php endif; ?>

    <?php if ($loadLeaflet && $loadLeafletRouting): ?>
        <!-- Leaflet Routing Machine v3.2.12 con Subresource Integrity (SRI) -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet-routing-machine/3.2.12/leaflet-routing-machine.css" integrity="sha512-eD3SR/R7bcJ9YJeaUe7KX8u8naADgalpY/oNJ6AHvp1ODHF3iR8V9W4UgU611SD/jI0GsFbijyDBAzSOg+n+iQ==" crossorigin="anonymous" referrerpolicy="no-referrer"/>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-routing-machine/3.2.12/leaflet-routing-machine.min.js" integrity="sha512-FW2A4pYfHjQKc2ATccIPeCaQpgSQE1pMrEsZqfHNohWKqooGsMYCo3WOJ9ZtZRzikxtMAJft+Kz0Lybli0cbxQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <?php endif; ?>

    <!-- Configuración del tema Tailwind -->
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#2d5a46",
                        "primary-container": "#2d5a46",
                        "on-primary": "#ffffff",
                        surface: "#fbf9f8",
                        "surface-container": "#f0eded",
                        "on-surface": "#1b1c1c",
                        "on-surface-variant": "#414944",
                        outline: "#717973",
                        secondary: "#006e2a",
                        tertiary: "#163a6c"
                    },
                    borderRadius: {
                        DEFAULT: "0.5rem",
                        lg: "1rem",
                        xl: "1.5rem",
                        full: "9999px"
                    },
                    spacing: {
                        md: "24px",
                        xl: "80px",
                        sm: "12px",
                        lg: "48px",
                        gutter: "16px",
                        xs: "4px",
                        "max-width": "1200px",
                        "margin-mobile": "20px",
                        "margin-desktop": "auto",
                        base: "8px"
                    },
                    fontFamily: {
                        sans: ["Inter", "sans-serif"]
                    }
                },
            },
        }
    </script>
    <!-- Estilos Separados -->
    <link rel="stylesheet" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>assets/css/style.css"/>
</head>
<body class="bg-surface text-on-surface min-h-screen flex flex-col">
    <!-- Navbar -->
    <header class="bg-primary text-on-primary shadow-md sticky top-0 z-[1000]">
        <div class="max-w-[1200px] mx-auto px-4 py-3 flex items-center justify-between">
            <!-- Logo Oficial y Nombre de la Empresa -->
            <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>" class="flex items-center gap-2.5 group focus:outline-none">
                <div class="w-10 h-10 overflow-hidden rounded-full flex items-center justify-center flex-shrink-0 transition-transform duration-200 group-hover:scale-105">
                    <img alt="smartSACH Logo" class="h-10 w-auto max-w-none select-none" src="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>assets/sachlogo.png"/>
                </div>
                <span class="font-extrabold text-xl tracking-tight text-white leading-none">smartSACH</span>
            </a>

            <!-- Navegación Dinámica por Rol -->
            <nav class="hidden md:flex items-center gap-6 font-medium text-sm">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php $rol = $_SESSION['user_rol'] ?? 'cliente'; ?>
                    
                    <?php if ($rol === 'cliente'): ?>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>home" class="<?= $navClass(['/', '/home']) ?>">Inicio</a>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard" class="<?= $navClass(['/dashboard']) ?>">Dashboard</a>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>payments" class="<?= $navClass(['/payments']) ?>">Pagos</a>
                        
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>help" class="<?= $navClass(['/help', '/report'], true) ?>">
                            <span>Reportes y Ayuda</span>
                            <span id="badge-unread-replies" class="<?= ($notifRepliesCount > 0) ? 'inline-block' : 'hidden' ?> bg-red-500 text-white text-[10px] px-1.5 py-0.5 rounded-full font-bold leading-none">
                                <?= $notifRepliesCount ?>
                            </span>
                        </a>
                        
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile" class="<?= $navClass(['/profile']) ?>">Perfil</a>

                    <?php elseif ($rol === 'gestor'): ?>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>home" class="<?= $navClass(['/', '/home']) ?>">Inicio</a>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard" class="<?= $navClass(['/dashboard']) ?>">Dashboard</a>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>help" class="<?= $navClass(['/help', '/report']) ?>">Administrar Reportes</a>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile" class="<?= $navClass(['/profile']) ?>">Zonas y Personal</a>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>news" class="<?= $navClass(['/news']) ?>">Gestionar Noticias</a>

                    <?php elseif ($rol === 'conductor'): ?>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard" class="<?= $navClass(['/dashboard', '/conductor/dashboard']) ?>">Mi Ruta</a>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>conductor/clientes" class="<?= $navClass(['/conductor/clientes']) ?>">Clientes</a>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>conductor/avisos" class="<?= $navClass(['/conductor/avisos']) ?>">Avisos y Bitácora</a>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile" class="<?= $navClass(['/profile', '/conductor/profile']) ?>">Mi Perfil</a>
                    <?php endif; ?>

                <?php else: ?>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>" class="<?= $navClass(['/', '/home']) ?>">Inicio</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>home#nosotros" class="text-white/90 hover:text-[#9fcfb6] border-b-2 border-transparent pb-1 transition-all">Nosotros</a>
                <?php endif; ?>
            </nav>

            <!-- Acciones -->
            <div class="flex items-center gap-4">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>logout" class="bg-red-700 hover:bg-red-800 text-white px-4 py-2 rounded-full text-xs font-semibold transition-all shadow-sm">Cerrar Sesión</a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>auth" class="bg-[#00c46a] hover:bg-[#00ab5d] text-white px-5 py-2 rounded-full text-xs font-semibold transition-all shadow-md">Iniciar Sesión</a>
                <?php endif; ?>
                
                <!-- Hamburguesa móvil -->
                <button type="button" aria-label="Abrir menú de navegación" class="md:hidden flex items-center text-white p-1 rounded-lg hover:bg-white/10 transition-colors" onclick="toggleMobileMenu()">
                    <span class="material-symbols-outlined text-2xl">menu</span>
                </button>
            </div>
        </div>

        <!-- Menú Móvil -->
        <div id="mobile-menu" class="hidden md:hidden bg-primary/95 border-t border-white/10 px-4 py-4 space-y-2">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php $rol = $_SESSION['user_rol'] ?? 'cliente'; ?>
                <?php if ($rol === 'cliente'): ?>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>home" class="<?= $mobileNavClass(['/', '/home']) ?>">Inicio</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard" class="<?= $mobileNavClass(['/dashboard']) ?>">Dashboard</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>payments" class="<?= $mobileNavClass(['/payments']) ?>">Pagos</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>help" class="<?= $mobileNavClass(['/help', '/report']) ?>">
                        Reportes y Ayuda<?= ($notifRepliesCount > 0) ? ' (' . $notifRepliesCount . ')' : '' ?>
                    </a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile" class="<?= $mobileNavClass(['/profile']) ?>">Perfil</a>
                <?php elseif ($rol === 'gestor'): ?>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>home" class="<?= $mobileNavClass(['/', '/home']) ?>">Inicio</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard" class="<?= $mobileNavClass(['/dashboard']) ?>">Dashboard</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>help" class="<?= $mobileNavClass(['/help', '/report']) ?>">Administrar Reportes</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile" class="<?= $mobileNavClass(['/profile']) ?>">Zonas y Personal</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>news" class="<?= $mobileNavClass(['/news']) ?>">Gestionar Noticias</a>
                <?php elseif ($rol === 'conductor'): ?>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard" class="<?= $mobileNavClass(['/dashboard', '/conductor/dashboard']) ?>">Mi Ruta</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>conductor/clientes" class="<?= $mobileNavClass(['/conductor/clientes']) ?>">Clientes</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>conductor/avisos" class="<?= $mobileNavClass(['/conductor/avisos']) ?>">Avisos y Bitácora</a>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile" class="<?= $mobileNavClass(['/profile', '/conductor/profile']) ?>">Mi Perfil</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>" class="<?= $mobileNavClass(['/', '/home']) ?>">Inicio</a>
                <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>home#nosotros" class="block text-white/90 hover:bg-white/5 pl-3 py-1.5 rounded-lg">Nosotros</a>
                <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>auth" class="<?= $mobileNavClass(['/auth']) ?>">Iniciar Sesión</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Botón flotante Volver Arriba -->
    <button id="btn-scroll-top" type="button" aria-label="Volver arriba" onclick="scrollToTop()" class="hidden fixed bottom-6 right-6 z-[9999] bg-secondary hover:bg-[#00ab5d] text-white p-3 rounded-full shadow-lg transition-all transform hover:scale-110 active:scale-95 items-center justify-center">
        <span class="material-symbols-outlined">arrow_upward</span>
    </button>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        }

        // Mostrar / Ocultar botón Volver Arriba al scrollear
        window.addEventListener('scroll', function() {
            var btn = document.getElementById("btn-scroll-top");
            if (!btn) return;
            if (document.body.scrollTop > 300 || document.documentElement.scrollTop > 300) {
                btn.classList.remove('hidden');
                btn.classList.add('flex');
            } else {
                btn.classList.remove('flex');
                btn.classList.add('hidden');
            }
        }, { passive: true });

        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // AJAX Polling para actualizar en tiempo real las notificaciones
        function checkUnreadNotifications() {
            fetch(<?= json_encode($base . 'notifications', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        var badge = document.getElementById('badge-unread-replies');
                        if (badge) {
                            var count = parseInt(data.unread_count, 10);
                            if (count > 0) {
                                badge.innerText = count;
                                badge.classList.remove('hidden');
                                badge.classList.add('inline-block');
                            } else {
                                badge.classList.add('hidden');
                                badge.classList.remove('inline-block');
                            }
                        }
                    }
                })
                .catch(err => console.error('Error fetching notifications:', err));
        }

        <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_rol'] ?? '') === 'cliente'): ?>
            document.addEventListener("DOMContentLoaded", function() {
                checkUnreadNotifications();
                setInterval(checkUnreadNotifications, 10000);
            });
        <?php endif; ?>
    </script>

    <main class="flex-grow">
        <!-- Notificaciones de éxito/error de sesión -->
        <?php if (isset($_SESSION['success'])): ?>
            <div id="flash-success-alert" class="max-w-[1200px] mx-auto mt-4 px-4 transition-all duration-500 ease-out">
                <div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-xl relative flex items-center justify-between gap-3 shadow-sm" role="alert">
                    <div class="flex items-center gap-2 text-sm">
                        <span class="material-symbols-outlined text-[#006e2a] text-[20px]">check_circle</span>
                        <div>
                            <strong class="font-bold">¡Éxito!</strong>
                            <span class="ml-1"><?= htmlspecialchars((string)$_SESSION['success'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <button type="button" aria-label="Cerrar alerta" onclick="dismissFlashAlert('flash-success-alert')" class="text-green-700 hover:text-green-950 hover:bg-green-200/70 rounded-full w-7 h-7 flex items-center justify-center font-bold text-lg leading-none transition-colors flex-shrink-0">&times;</button>
                    <?php unset($_SESSION['success']); ?>
                </div>
            </div>
            <script>
                function dismissFlashAlert(id) {
                    var el = document.getElementById(id);
                    if (!el) return;
                    el.style.opacity = '0';
                    el.style.transform = 'translateY(-6px)';
                    setTimeout(function() {
                        if (el && el.parentNode) el.parentNode.removeChild(el);
                    }, 450);
                }
                setTimeout(function() {
                    dismissFlashAlert('flash-success-alert');
                }, 5000);
            </script>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div id="flash-error-alert" class="max-w-[1200px] mx-auto mt-4 px-4 transition-all duration-300 ease-out">
                <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-xl relative flex items-center justify-between gap-3 shadow-sm" role="alert">
                    <div class="flex items-center gap-2 text-sm">
                        <span class="material-symbols-outlined text-red-600 text-[20px]">error</span>
                        <div>
                            <strong class="font-bold">Error:</strong>
                            <span class="ml-1"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <button type="button" aria-label="Cerrar alerta" onclick="var e=document.getElementById('flash-error-alert');if(e)e.remove();" class="text-red-700 hover:text-red-950 hover:bg-red-200/70 rounded-full w-7 h-7 flex items-center justify-center font-bold text-lg leading-none transition-colors flex-shrink-0">&times;</button>
                    <?php unset($_SESSION['error']); ?>
                </div>
            </div>
        <?php endif; ?>

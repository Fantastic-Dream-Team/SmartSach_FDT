<?php
require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($base, -1) !== '/') {
    $base .= '/';
}
?>

<!-- Hero Section -->
<section class="relative bg-primary text-white py-20 px-6 overflow-hidden">
    <div class="absolute inset-0 opacity-15 bg-[radial-gradient(circle_at_top_right,_#69ff87_0%,_transparent_55%)] pointer-events-none"></div>
    <div class="max-w-[1200px] mx-auto relative z-10 grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
        <div>
            <span class="bg-[#00c46a] text-white text-xs font-bold uppercase tracking-wider px-3.5 py-1.5 rounded-full inline-block shadow-sm">
                Servicios Ambientales de Chiriquí
            </span>
            <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight mt-4 leading-tight">
                Hacia una provincia limpia, verde y sostenible
            </h1>
            <p class="text-lg opacity-90 mt-6 max-w-lg leading-relaxed">
                SmartSACH es el sistema inteligente de recolección de residuos urbanos y rurales en la provincia de Chiriquí. Facilitamos la administración del servicio para su hogar o empresa.
            </p>
            <div class="flex flex-wrap gap-4 mt-8">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard" class="bg-[#00c46a] hover:bg-[#00ab5d] text-white px-8 py-3 rounded-full font-bold shadow-lg transition-all active:scale-95">
                        Ir a mi Panel de Control
                    </a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>auth" class="bg-[#00c46a] hover:bg-[#00ab5d] text-white px-8 py-3 rounded-full font-bold shadow-lg transition-all active:scale-95">
                        Comenzar Ahora
                    </a>
                    <a href="#nosotros" class="border-2 border-white/60 hover:border-white text-white px-8 py-3 rounded-full font-bold transition-all hover:bg-white/10">
                        Saber Más
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Emblema Oficial SmartSACH -->
        <div class="hidden md:flex flex-col items-center justify-center">
            <div class="relative flex items-center justify-center">
                <div class="absolute w-80 h-80 rounded-full border border-white/15"></div>
                <div class="w-64 h-64 bg-white/10 backdrop-blur-md border border-white/25 rounded-full shadow-2xl flex items-center justify-center overflow-hidden">
                    <img alt="Emblema oficial SmartSACH" class="h-52 w-auto max-w-none select-none drop-shadow-md" src="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>assets/sachlogo.png"/>
                </div>
            </div>
            <div class="mt-5 inline-flex items-center gap-2 bg-white/10 backdrop-blur-sm border border-white/15 px-4 py-1.5 rounded-full text-xs font-medium text-white/90">
                <span class="w-2 h-2 rounded-full bg-[#69ff87]"></span>
                Gestión Ambiental Digital • Chiriquí, Panamá
            </div>
        </div>
    </div>
</section>

<!-- Misión, Visión, Historia -->
<section id="nosotros" class="py-16 max-w-[1200px] mx-auto px-6">
    <div class="text-center mb-12">
        <h2 class="text-3xl font-bold text-primary">Nuestra Organización</h2>
        <div class="w-20 h-1 bg-[#00c46a] mx-auto mt-2 rounded-full"></div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Misión -->
        <div class="group bg-white p-8 rounded-xl border border-surface-container shadow-sm hover:shadow-xl hover:-translate-y-1.5 hover:border-primary/30 transition-all duration-300 ease-out">
            <div class="w-12 h-12 bg-primary/10 group-hover:bg-primary rounded-full flex items-center justify-center text-primary group-hover:text-white mb-6 transition-colors duration-300">
                <span class="material-symbols-outlined text-2xl font-bold">assignment_ind</span>
            </div>
            <h3 class="text-xl font-bold text-primary mb-3">Nuestra Misión</h3>
            <p class="text-on-surface-variant text-sm leading-relaxed">
                Brindar soluciones integrales en la gestión y recolección de residuos sólidos en Chiriquí, utilizando tecnología de punta para optimizar rutas, mitigar el impacto ecológico y elevar la calidad de vida de nuestra comunidad.
            </p>
        </div>

        <!-- Visión -->
        <div class="group bg-white p-8 rounded-xl border border-surface-container shadow-sm hover:shadow-xl hover:-translate-y-1.5 hover:border-primary/30 transition-all duration-300 ease-out">
            <div class="w-12 h-12 bg-primary/10 group-hover:bg-primary rounded-full flex items-center justify-center text-primary group-hover:text-white mb-6 transition-colors duration-300">
                <span class="material-symbols-outlined text-2xl font-bold">visibility</span>
            </div>
            <h3 class="text-xl font-bold text-primary mb-3">Nuestra Visión</h3>
            <p class="text-on-surface-variant text-sm leading-relaxed">
                Convertirnos para el año 2030 en la empresa líder de servicios ambientales de Panamá Occidental, reconocidos por nuestra innovación digital, eficiencia operativa y el fomento de una cultura cívica de reciclaje.
            </p>
        </div>

        <!-- Historia -->
        <div class="group bg-white p-8 rounded-xl border border-surface-container shadow-sm hover:shadow-xl hover:-translate-y-1.5 hover:border-primary/30 transition-all duration-300 ease-out">
            <div class="w-12 h-12 bg-primary/10 group-hover:bg-primary rounded-full flex items-center justify-center text-primary group-hover:text-white mb-6 transition-colors duration-300">
                <span class="material-symbols-outlined text-2xl font-bold">history</span>
            </div>
            <h3 class="text-xl font-bold text-primary mb-3">Nuestra Historia</h3>
            <p class="text-on-surface-variant text-sm leading-relaxed">
                Fundados en David, Chiriquí, comenzamos como un servicio de recolección vecinal. Hoy, adaptándonos al crecimiento tecnológico y de población, impulsamos SmartSACH para conectar directamente a los ciudadanos con su ruta en tiempo real.
            </p>
        </div>
    </div>
</section>

<!-- Beneficios del Sistema -->
<section class="bg-surface-container py-16 px-6">
    <div class="max-w-[1200px] mx-auto grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
        <div>
            <h2 class="text-3xl font-bold text-primary">¿Por qué usar la plataforma SmartSACH?</h2>
            <p class="text-on-surface-variant mt-4 leading-relaxed">
                Nuestra plataforma moderniza el servicio de recolección de residuos en Chiriquí y pone el control directamente en manos del ciudadano:
            </p>
            <ul class="space-y-4 mt-6">
                <li class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-secondary mt-0.5">check_circle</span>
                    <div>
                        <strong>Seguimiento de rutas en tiempo real:</strong> Consulte la ubicación del camión recolector asignado a su sector y la distancia hacia su vivienda.
                    </div>
                </li>
                <li class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-secondary mt-0.5">check_circle</span>
                    <div>
                        <strong>Pagos en línea e historial transparente:</strong> Realice sus pagos en línea, verifique su estado de cuenta (Paz y Salvo o Moroso), descargue sus recibos en PDF y evite cortes del servicio.
                    </div>
                </li>
                <li class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-secondary mt-0.5">check_circle</span>
                    <div>
                        <strong>Atención y reportes de servicio:</strong> Registre incidencias de recolección, demoras o novedades en su ubicación para recibir seguimiento y notificaciones oportunas de nuestro equipo.
                    </div>
                </li>
            </ul>
        </div>

        <!-- Ilustración / Panel Visual Institucional en Español (Paleta SmartSACH) -->
        <div class="bg-gradient-to-br from-[#1e4638] via-primary to-[#163a6c] rounded-2xl p-8 text-white shadow-xl border border-primary/20 relative overflow-hidden">
            <div class="absolute -right-10 -top-10 w-44 h-44 rounded-full bg-[#00c46a]/15 blur-xl pointer-events-none"></div>
            <div class="absolute -left-10 -bottom-10 w-44 h-44 rounded-full bg-white/5 blur-xl pointer-events-none"></div>

            <div class="relative z-10 space-y-6">
                <div class="flex items-center justify-between border-b border-white/15 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-[#00c46a]/20 border border-[#00c46a]/40 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[#69ff87]">recycling</span>
                        </div>
                        <div>
                            <span class="text-xs uppercase tracking-wider text-[#9fcfb6] font-semibold block">Ecosistema Digital</span>
                            <h3 class="text-lg font-bold leading-tight">Operación Ambiental Inteligente</h3>
                        </div>
                    </div>
                    <span class="bg-[#00c46a] text-white text-[10px] font-bold uppercase px-3 py-1 rounded-full">Activo</span>
                </div>

                <!-- Ilustración vectorial limpia de ruta y camión recolector -->
                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-5 border border-white/15">
                    <svg viewBox="0 0 420 150" class="w-full h-36" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustración de ruta de recolección SmartSACH">
                        <!-- Cuadrícula sutil de mapa -->
                        <path d="M20 35H400M20 75H400M20 115H400M90 15V135M210 15V135M330 15V135" stroke="rgba(255,255,255,0.08)" stroke-width="1"/>
                        <!-- Trazado de ruta -->
                        <path d="M45 110 C 115 110, 125 45, 205 55 C 280 65, 295 105, 370 50" stroke="#69ff87" stroke-width="4" stroke-dasharray="8 6" stroke-linecap="round"/>
                        <!-- Punto de origen / camión -->
                        <circle cx="205" cy="55" r="18" fill="#00c46a" fill-opacity="0.25"/>
                        <circle cx="205" cy="55" r="10" fill="#00c46a"/>
                        <path d="M201 55h8M205 51v8" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/>
                        <!-- Punto de vivienda cliente -->
                        <circle cx="370" cy="50" r="14" fill="#ffffff"/>
                        <path d="M364 52l6-5 6 5v6h-12v-6z" fill="#2d5a46"/>
                        <!-- Punto completado -->
                        <circle cx="45" cy="110" r="9" fill="#9fcfb6"/>
                    </svg>
                    <div class="flex items-center justify-between text-xs text-white/90 mt-2 pt-2 border-t border-white/10">
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm text-[#69ff87]">local_shipping</span>
                            Rutas geolocalizadas
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm text-[#69ff87]">verified</span>
                            Cobertura en Chiriquí
                        </span>
                    </div>
                </div>

                <!-- Indicadores de servicio en español -->
                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="bg-white/10 rounded-lg p-3 border border-white/10">
                        <span class="material-symbols-outlined text-[#69ff87] text-xl">location_on</span>
                        <span class="block text-xs font-bold mt-1">Monitoreo GPS</span>
                    </div>
                    <div class="bg-white/10 rounded-lg p-3 border border-white/10">
                        <span class="material-symbols-outlined text-[#69ff87] text-xl">receipt_long</span>
                        <span class="block text-xs font-bold mt-1">Facturación PDF</span>
                    </div>
                    <div class="bg-white/10 rounded-lg p-3 border border-white/10">
                        <span class="material-symbols-outlined text-[#69ff87] text-xl">support_agent</span>
                        <span class="block text-xs font-bold mt-1">Soporte Directo</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/../components/footer.php';
?>

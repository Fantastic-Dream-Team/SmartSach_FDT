<?php
use App\Helpers\Csrf;

/** @var array|null $notificaciones */
/** @var int|null $noLeidasCount */
/** @var array|null $noticias */
/** @var array|null $historialTurnos */
/** @var int|null $turnosMes */
/** @var array|null $turnoActivo */
/** @var array|null $ultimoTurno */

require_once __DIR__ . '/../components/header.php';

$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$notificaciones = $notificaciones ?? [];
$noLeidasCount = (int)($noLeidasCount ?? 0);
$noticias = $noticias ?? [];
$historialTurnos = $historialTurnos ?? [];
$turnosMes = (int)($turnosMes ?? 0);
$turnoActivo = $turnoActivo ?? null;
$ultimoTurno = $ultimoTurno ?? null;

$activeTab = (($_GET['tab'] ?? '') === 'bitacora') ? 'bitacora' : 'avisos';

$formatearFechaEs = static function (?string $fechaIso): string {
    $ts = $fechaIso ? strtotime($fechaIso) : false;
    if (!$ts) {
        return '—';
    }
    $meses = [
        1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr',
        5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic'
    ];
    return date('d', $ts) . ' ' . ($meses[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
};

$formatearDuracion = static function (?string $inicio, ?string $fin, string $estado): string {
    if ($estado === 'en_curso' || empty($fin)) {
        return 'En curso';
    }
    $t1 = $inicio ? strtotime($inicio) : false;
    $t2 = strtotime($fin);
    if (!$t1 || !$t2 || $t2 < $t1) {
        return '—';
    }
    $diffSeg = $t2 - $t1;
    $horas = (int)floor($diffSeg / 3600);
    $minutos = (int)floor(($diffSeg % 3600) / 60);
    if ($horas > 0) {
        return $horas . 'h ' . $minutos . 'm';
    }
    if ($minutos > 0) {
        return $minutos . 'm';
    }
    return '< 1m';
};

$tipoNotifMeta = [
    'ruta'       => ['label' => 'Ruta', 'class' => 'bg-emerald-100 text-[#006e2a]'],
    'incidencia' => ['label' => 'Incidencia', 'class' => 'bg-amber-100 text-amber-800'],
    'pago'       => ['label' => 'Pago', 'class' => 'bg-blue-100 text-blue-800'],
    'sistema'    => ['label' => 'Sistema', 'class' => 'bg-primary/10 text-primary'],
];
?>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <!-- Cabecera -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-primary">Avisos y Bitácora de Turnos</h1>
            <p class="text-on-surface-variant text-sm mt-1">Consulte sus notificaciones operativas, comunicados recientes y el historial de recorridos completados.</p>
        </div>
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>conductor/dashboard" class="inline-flex items-center justify-center gap-1.5 bg-primary hover:bg-[#224f3c] text-white px-5 py-2.5 rounded-full text-xs font-bold shadow-sm transition-all self-start md:self-auto">
            <span class="material-symbols-outlined text-[16px]">navigation</span>
            Ir a Mi Ruta
        </a>
    </div>

    <!-- Navegación de Pestañas (Tabs) -->
    <div class="border-b border-surface-container-high mb-6 flex items-center gap-2 overflow-x-auto" role="tablist" aria-label="Secciones de Avisos y Bitácora">
        <button type="button"
                id="tab-btn-avisos"
                role="tab"
                aria-selected="<?= $activeTab === 'avisos' ? 'true' : 'false' ?>"
                onclick="switchConductorTab('avisos')"
                class="tab-btn inline-flex items-center gap-2 px-5 py-3 text-sm font-bold border-b-2 transition-all whitespace-nowrap <?= $activeTab === 'avisos' ? 'border-primary text-primary' : 'border-transparent text-on-surface-variant hover:text-primary' ?>">
            <span class="material-symbols-outlined text-[18px]">notifications</span>
            <span>Avisos y Comunicados</span>
            <?php if ($noLeidasCount > 0): ?>
                <span class="bg-red-500 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full leading-none">
                    <?= $noLeidasCount ?>
                </span>
            <?php endif; ?>
        </button>

        <button type="button"
                id="tab-btn-bitacora"
                role="tab"
                aria-selected="<?= $activeTab === 'bitacora' ? 'true' : 'false' ?>"
                onclick="switchConductorTab('bitacora')"
                class="tab-btn inline-flex items-center gap-2 px-5 py-3 text-sm font-bold border-b-2 transition-all whitespace-nowrap <?= $activeTab === 'bitacora' ? 'border-primary text-primary' : 'border-transparent text-on-surface-variant hover:text-primary' ?>">
            <span class="material-symbols-outlined text-[18px]">history</span>
            <span>Bitácora de Turnos</span>
            <?php if ($turnoActivo): ?>
                <span class="w-2.5 h-2.5 rounded-full bg-[#00c46a] animate-pulse inline-block" title="Turno activo en curso"></span>
            <?php endif; ?>
        </button>
    </div>

    <!-- ========================================================== -->
    <!-- SECCIÓN 1: AVISOS Y COMUNICADOS                            -->
    <!-- ========================================================== -->
    <section id="tab-panel-avisos" role="tabpanel" class="<?= $activeTab === 'avisos' ? '' : 'hidden' ?> space-y-8">
        <!-- Notificaciones Operativas del Conductor -->
        <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                <h2 class="text-xl font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">notifications_active</span>
                    Notificaciones Operativas
                </h2>
                <span class="text-xs font-semibold text-on-surface-variant">
                    <?= $noLeidasCount ?> <?= $noLeidasCount === 1 ? 'sin leer' : 'sin leer' ?>
                </span>
            </div>

            <?php if (empty($notificaciones)): ?>
                <div class="py-10 text-center text-on-surface-variant">
                    <span class="material-symbols-outlined text-4xl text-primary/30 block mb-2">notifications_off</span>
                    <p class="font-semibold text-sm text-on-surface">Sin notificaciones pendientes</p>
                    <p class="text-xs text-on-surface-variant/80 mt-1">Aquí aparecerán los avisos operativos enviados por el gestor o el sistema.</p>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($notificaciones as $n): ?>
                        <?php
                        $notifId = (int)($n['notificacion_id'] ?? 0);
                        $leido = !empty($n['leido']);
                        $tipo = strtolower((string)($n['tipo_notificacion'] ?? 'sistema'));
                        $meta = $tipoNotifMeta[$tipo] ?? $tipoNotifMeta['sistema'];
                        $fechaEnvio = !empty($n['fecha_envio']) ? date('d/m/Y h:i A', strtotime((string)$n['fecha_envio'])) : '';
                        ?>
                        <div class="p-4 rounded-xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-4 <?= !$leido ? 'bg-emerald-50/50 border-emerald-200' : 'bg-surface-container/15 border-surface-container' ?>">
                            <div class="flex items-start gap-3 flex-grow">
                                <span class="mt-1.5 w-2.5 h-2.5 rounded-full flex-shrink-0 <?= !$leido ? 'bg-[#00c46a]' : 'bg-slate-300' ?>" title="<?= !$leido ? 'No leída' : 'Leída' ?>"></span>
                                <div class="space-y-1 flex-grow">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-bold text-on-surface">
                                            <?= htmlspecialchars((string)($n['titulo'] ?? 'Aviso'), ENT_QUOTES, 'UTF-8') ?>
                                        </h3>
                                        <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $meta['class'] ?>">
                                            <?= htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php if (!$leido): ?>
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary text-white">Nueva</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs text-on-surface-variant leading-relaxed whitespace-pre-wrap">
                                        <?= htmlspecialchars((string)($n['mensaje'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <?php if ($fechaEnvio !== ''): ?>
                                        <span class="block text-[10px] text-on-surface-variant/75 pt-0.5">
                                            <?= htmlspecialchars($fechaEnvio, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="flex-shrink-0">
                                <?php if (!$leido): ?>
                                    <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>conductor/notificaciones/leida" method="POST">
                                        <?= Csrf::input() ?>
                                        <input type="hidden" name="notificacion_id" value="<?= $notifId ?>"/>
                                        <button type="submit" class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full text-xs font-bold bg-white border border-primary/30 text-primary hover:bg-primary hover:text-white transition-all shadow-2xs">
                                            <span class="material-symbols-outlined text-[15px]">done</span>
                                            Marcar como leída
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-on-surface-variant/70 px-2 py-1">
                                        <span class="material-symbols-outlined text-[15px] text-secondary">done_all</span>
                                        Leída
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Comunicados y Noticias Recientes de la Plataforma -->
        <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
            <h2 class="text-xl font-bold text-primary mb-5 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">campaign</span>
                Comunicados Recientes de smartSACH
            </h2>

            <?php if (empty($noticias)): ?>
                <div class="py-10 text-center text-on-surface-variant">
                    <span class="material-symbols-outlined text-4xl text-primary/30 block mb-2">newspaper</span>
                    <p class="font-semibold text-sm text-on-surface">No hay comunicados publicados</p>
                    <p class="text-xs text-on-surface-variant/80 mt-1">Los anuncios generales y avisos de horario del gestor aparecerán en esta sección.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <?php foreach ($noticias as $not): ?>
                        <?php
                        $autor = trim((string)($not['autor_nombre'] ?? '')) ?: 'Equipo smartSACH';
                        $fechaPub = $formatearFechaEs($not['fecha_publicacion'] ?? null);
                        ?>
                        <article class="bg-surface-container/20 rounded-xl border border-surface-container p-5 flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <span class="font-bold uppercase text-[#006e2a]">Comunicado</span>
                                    <span class="text-on-surface-variant/80"><?= htmlspecialchars($fechaPub, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <h3 class="font-bold text-sm text-primary mt-2">
                                    <?= htmlspecialchars((string)($not['titulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <p class="text-xs text-on-surface-variant mt-2 leading-relaxed whitespace-pre-line">
                                    <?= htmlspecialchars((string)($not['contenido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>
                            <div class="pt-2 border-t border-surface-container/70 flex items-center justify-between gap-2 text-[10px] text-on-surface-variant/80">
                                <span>Por: <strong class="text-on-surface"><?= htmlspecialchars($autor, ENT_QUOTES, 'UTF-8') ?></strong></span>
                                <?php if (!empty($not['nombre_ruta'])): ?>
                                    <span class="bg-primary/10 text-primary font-bold px-2 py-0.5 rounded-full">
                                        <?= htmlspecialchars((string)$not['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ========================================================== -->
    <!-- SECCIÓN 2: BITÁCORA DE TURNOS                              -->
    <!-- ========================================================== -->
    <section id="tab-panel-bitacora" role="tabpanel" class="<?= $activeTab === 'bitacora' ? '' : 'hidden' ?> space-y-6">
        <!-- Tarjetas Resumen de Turnos -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white p-5 rounded-xl border border-surface-container-high shadow-sm">
                <span class="text-xs font-semibold text-on-surface-variant/80 uppercase tracking-wider block">Turnos Completados (Este Mes)</span>
                <div class="flex items-baseline gap-2 mt-2">
                    <span class="text-3xl font-black text-primary"><?= $turnosMes ?></span>
                    <span class="text-xs text-on-surface-variant"><?= $turnosMes === 1 ? 'recorrido finalizado' : 'recorridos finalizados' ?></span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-xl border border-surface-container-high shadow-sm">
                <span class="text-xs font-semibold text-on-surface-variant/80 uppercase tracking-wider block">Turno Activo</span>
                <?php if ($turnoActivo): ?>
                    <div class="mt-2">
                        <span class="inline-flex items-center gap-1.5 bg-amber-100 text-amber-900 border border-amber-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            En curso
                        </span>
                        <p class="text-sm font-bold text-primary mt-1.5">
                            <?= htmlspecialchars((string)($turnoActivo['nombre_ruta'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <span class="text-[11px] text-on-surface-variant">
                            Iniciado: <?= htmlspecialchars(date('h:i A', strtotime((string)$turnoActivo['fecha_inicio'])), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                <?php else: ?>
                    <p class="text-base font-bold text-on-surface-variant mt-2">Sin turno activo</p>
                    <span class="text-[11px] text-on-surface-variant/80">Inicie una ruta en "Mi Ruta" para registrar un turno.</span>
                <?php endif; ?>
            </div>

            <div class="bg-white p-5 rounded-xl border border-surface-container-high shadow-sm">
                <span class="text-xs font-semibold text-on-surface-variant/80 uppercase tracking-wider block">Último Turno Registrado</span>
                <?php if ($ultimoTurno): ?>
                    <p class="text-base font-bold text-primary mt-2">
                        <?= htmlspecialchars((string)($ultimoTurno['nombre_ruta'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <span class="text-xs text-on-surface-variant block mt-0.5">
                        <?= htmlspecialchars($formatearFechaEs($ultimoTurno['fecha_inicio'] ?? null), ENT_QUOTES, 'UTF-8') ?>
                        • <?= htmlspecialchars(date('h:i A', strtotime((string)$ultimoTurno['fecha_inicio'])), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php else: ?>
                    <p class="text-base font-bold text-on-surface-variant mt-2">Sin registros aún</p>
                    <span class="text-[11px] text-on-surface-variant/80">Sus recorridos se guardarán automáticamente.</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabla Responsiva del Historial de Turnos -->
        <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
            <h2 class="text-xl font-bold text-primary mb-5 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">fact_check</span>
                Historial de Recorridos
            </h2>

            <?php if (empty($historialTurnos)): ?>
                <div class="py-12 text-center text-on-surface-variant">
                    <span class="material-symbols-outlined text-5xl text-primary/30 block mb-2">event_note</span>
                    <p class="font-bold text-sm text-on-surface">Aún no has registrado recorridos</p>
                    <p class="text-xs text-on-surface-variant/80 mt-1 max-w-md mx-auto">
                        Cada vez que presiones "Iniciar Ruta" y "Finalizar Ruta" en la vista Mi Ruta, tu turno quedará registrado automáticamente en esta bitácora.
                    </p>
                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>conductor/dashboard" class="mt-4 inline-flex items-center gap-1.5 bg-secondary hover:bg-[#00ab5d] text-white px-5 py-2 rounded-full text-xs font-bold shadow-sm transition-all">
                        <span class="material-symbols-outlined text-[16px]">play_arrow</span>
                        Ir a Mi Ruta
                    </a>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-surface-container text-on-surface-variant font-semibold text-xs uppercase tracking-wider">
                                <th class="pb-3 font-semibold">Fecha</th>
                                <th class="pb-3 font-semibold">Ruta</th>
                                <th class="pb-3 font-semibold text-center">Hora Inicio</th>
                                <th class="pb-3 font-semibold text-center">Hora Fin</th>
                                <th class="pb-3 font-semibold text-center">Duración</th>
                                <th class="pb-3 font-semibold text-right">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historialTurnos as $t): ?>
                                <?php
                                $estadoT = strtolower((string)($t['estado'] ?? 'en_curso'));
                                $fechaDia = $formatearFechaEs($t['fecha_inicio'] ?? null);
                                $horaInicio = !empty($t['fecha_inicio']) ? date('h:i A', strtotime((string)$t['fecha_inicio'])) : '—';
                                $horaFin = !empty($t['fecha_fin']) ? date('h:i A', strtotime((string)$t['fecha_fin'])) : '—';
                                $duracion = $formatearDuracion($t['fecha_inicio'] ?? null, $t['fecha_fin'] ?? null, $estadoT);
                                ?>
                                <tr class="border-b border-surface-container/60 hover:bg-surface-container/25 transition-colors">
                                    <td class="py-3.5 font-semibold text-on-surface whitespace-nowrap">
                                        <?= htmlspecialchars($fechaDia, ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="py-3.5">
                                        <div class="font-bold text-primary">
                                            <?= htmlspecialchars((string)($t['nombre_ruta'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <?php if (!empty($t['zona_sector'])): ?>
                                            <div class="text-[11px] text-on-surface-variant">
                                                <?= htmlspecialchars((string)$t['zona_sector'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 text-center font-mono text-xs text-on-surface whitespace-nowrap">
                                        <?= htmlspecialchars($horaInicio, ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="py-3.5 text-center font-mono text-xs text-on-surface whitespace-nowrap">
                                        <?= htmlspecialchars($horaFin, ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="py-3.5 text-center font-semibold text-xs text-on-surface-variant whitespace-nowrap">
                                        <?= htmlspecialchars($duracion, ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="py-3.5 text-right whitespace-nowrap">
                                        <?php if ($estadoT === 'finalizado'): ?>
                                            <span class="inline-flex items-center gap-1 bg-emerald-100 text-[#006e2a] text-xs font-bold px-3 py-1 rounded-full">
                                                <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                                Finalizado
                                            </span>
                                        <?php elseif ($estadoT === 'en_curso'): ?>
                                            <span class="inline-flex items-center gap-1.5 bg-amber-100 text-amber-900 border border-amber-200 text-xs font-bold px-3 py-1 rounded-full">
                                                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                                En curso
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-block bg-slate-200 text-slate-700 text-xs font-bold px-3 py-1 rounded-full">
                                                Cancelado
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<script>
    function switchConductorTab(tabName) {
        var panelAvisos = document.getElementById('tab-panel-avisos');
        var panelBitacora = document.getElementById('tab-panel-bitacora');
        var btnAvisos = document.getElementById('tab-btn-avisos');
        var btnBitacora = document.getElementById('tab-btn-bitacora');

        if (!panelAvisos || !panelBitacora || !btnAvisos || !btnBitacora) return;

        var isBitacora = (tabName === 'bitacora');
        panelAvisos.classList.toggle('hidden', isBitacora);
        panelBitacora.classList.toggle('hidden', !isBitacora);

        btnAvisos.setAttribute('aria-selected', isBitacora ? 'false' : 'true');
        btnBitacora.setAttribute('aria-selected', isBitacora ? 'true' : 'false');

        if (isBitacora) {
            btnBitacora.classList.add('border-primary', 'text-primary');
            btnBitacora.classList.remove('border-transparent', 'text-on-surface-variant');
            btnAvisos.classList.remove('border-primary', 'text-primary');
            btnAvisos.classList.add('border-transparent', 'text-on-surface-variant');
        } else {
            btnAvisos.classList.add('border-primary', 'text-primary');
            btnAvisos.classList.remove('border-transparent', 'text-on-surface-variant');
            btnBitacora.classList.remove('border-primary', 'text-primary');
            btnBitacora.classList.add('border-transparent', 'text-on-surface-variant');
        }
    }
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>

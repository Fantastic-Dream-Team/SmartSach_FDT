<?php
use App\Helpers\Csrf;

require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$noticias = $noticias ?? [];
$rutas = $rutas ?? [];
?>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <div class="mb-8 flex justify-between items-center flex-wrap gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-primary">Gestión de Novedades y Noticias</h1>
            <p class="text-on-surface-variant text-sm mt-1">Publique, edite o elimine consejos de reciclaje, cambios de horario o comunicados segmentados por ruta.</p>
        </div>
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard" class="bg-primary/10 text-primary hover:bg-primary/20 px-4 py-2 rounded-full font-bold text-xs flex items-center gap-1">
            <span class="material-symbols-outlined text-base">arrow_back</span>
            Volver al Dashboard
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Formulario para publicar noticia -->
        <div class="lg:col-span-1">
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm sticky top-24">
                <h3 class="text-lg font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#00c46a]">rate_review</span>
                    Publicar Novedad
                </h3>
                
                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>news?action=create" method="POST" class="space-y-4">
                    <?= Csrf::input() ?>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Título del Comunicado:</label>
                        <input name="titulo" maxlength="200" placeholder="Ej. Cambio de horario por festivos" type="text" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none"/>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Segmentar por Ruta (Opcional):</label>
                        <select name="ruta_id" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none">
                            <option value="">Todas las rutas (General)</option>
                            <?php foreach ($rutas as $rt): ?>
                                <option value="<?= (int)$rt['ruta_id'] ?>">
                                    <?= htmlspecialchars((string)$rt['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Contenido / Cuerpo:</label>
                        <textarea name="contenido" rows="6" placeholder="Escriba aquí los detalles del anuncio..." required class="w-full bg-surface-container/60 border-none rounded-xl py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none resize-none"></textarea>
                    </div>
                    
                    <button type="submit" class="w-full bg-secondary hover:bg-[#00ab5d] text-white py-2.5 rounded-full font-bold shadow-md transition-all active:scale-95 text-xs flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-base">send</span>
                        Publicar Noticia
                    </button>
                </form>
            </div>
        </div>

        <!-- Listado de Noticias Publicadas -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">newspaper</span>
                    Noticias Publicadas (<?= (int)count($noticias) ?>)
                </h3>

                <?php if (empty($noticias)): ?>
                    <div class="text-center py-12 text-on-surface-variant/70 italic text-xs">
                        <span class="material-symbols-outlined text-4xl block mb-2 opacity-50">drafts</span>
                        No hay noticias publicadas en el sistema.
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($noticias as $n): ?>
                            <?php
                            $noticiaId = (int)($n['noticia_id'] ?? 0);
                            $autorTexto = trim((string)($n['autor_nombre'] ?? '')) ?: 'Sistema';
                            $noticiaRutaId = isset($n['ruta_id']) && $n['ruta_id'] !== null ? (int)$n['ruta_id'] : 0;
                            ?>
                            <div class="p-5 rounded-xl border border-surface-container/80 bg-surface-container/10 space-y-3">
                                <div class="flex justify-between items-start gap-4">
                                    <div class="space-y-2 flex-grow">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h4 class="font-bold text-base text-primary"><?= htmlspecialchars((string)($n['titulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h4>
                                            <?php if (!empty($n['nombre_ruta'])): ?>
                                                <span class="text-[10px] bg-primary/10 text-primary font-bold px-2 py-0.5 rounded-full">
                                                    <?= htmlspecialchars((string)$n['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-xs text-on-surface leading-relaxed whitespace-pre-wrap"><?= htmlspecialchars((string)($n['contenido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                        
                                        <div class="flex items-center gap-3 text-[10px] text-on-surface-variant/80 pt-2 border-t border-surface-container/60">
                                            <span class="flex items-center gap-0.5">
                                                <span class="material-symbols-outlined text-xs">person</span>
                                                Autor: <?= htmlspecialchars($autorTexto, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <span>•</span>
                                            <span class="flex items-center gap-0.5">
                                                <span class="material-symbols-outlined text-xs">calendar_month</span>
                                                <?= htmlspecialchars(date('d M Y, h:i A', strtotime((string)($n['fecha_publicacion'] ?? 'now'))), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 flex-shrink-0">
                                        <button type="button" onclick="toggleNewsEdit(<?= $noticiaId ?>)" title="Editar noticia" class="bg-primary/10 hover:bg-primary/20 text-primary p-2 rounded-full transition-all">
                                            <span class="material-symbols-outlined text-base">edit</span>
                                        </button>

                                        <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>news?action=delete" method="POST" onsubmit="return confirm('¿Seguro que desea eliminar esta noticia?');">
                                            <?= Csrf::input() ?>
                                            <input type="hidden" name="noticia_id" value="<?= $noticiaId ?>"/>
                                            <button type="submit" title="Eliminar noticia" class="bg-red-50 hover:bg-red-100 text-red-600 hover:text-red-800 p-2 rounded-full transition-all">
                                                <span class="material-symbols-outlined text-base">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Formulario colapsable de edición -->
                                <form id="edit-news-<?= $noticiaId ?>" action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>news?action=update" method="POST" class="hidden pt-3 border-t border-surface-container space-y-3">
                                    <?= Csrf::input() ?>
                                    <input type="hidden" name="noticia_id" value="<?= $noticiaId ?>"/>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[10px] font-semibold text-primary uppercase mb-1">Título:</label>
                                            <input name="titulo" maxlength="200" value="<?= htmlspecialchars((string)($n['titulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" required class="w-full bg-white border border-surface-container-high rounded-full py-2 px-3 text-xs text-on-surface outline-none"/>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-primary uppercase mb-1">Ruta:</label>
                                            <select name="ruta_id" class="w-full bg-white border border-surface-container-high rounded-full py-2 px-3 text-xs text-on-surface outline-none">
                                                <option value="">Todas las rutas (General)</option>
                                                <?php foreach ($rutas as $rt): ?>
                                                    <option value="<?= (int)$rt['ruta_id'] ?>" <?= ($noticiaRutaId === (int)$rt['ruta_id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars((string)$rt['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-primary uppercase mb-1">Contenido:</label>
                                        <textarea name="contenido" rows="4" required class="w-full bg-white border border-surface-container-high rounded-xl py-2 px-3 text-xs text-on-surface outline-none"><?= htmlspecialchars((string)($n['contenido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                    </div>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" onclick="toggleNewsEdit(<?= $noticiaId ?>)" class="bg-surface-container text-on-surface px-4 py-1.5 rounded-full text-xs font-bold">
                                            Cancelar
                                        </button>
                                        <button type="submit" class="bg-primary text-white px-4 py-1.5 rounded-full text-xs font-bold hover:opacity-90">
                                            Guardar Cambios
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script>
    function toggleNewsEdit(noticiaId) {
        var el = document.getElementById('edit-news-' + noticiaId);
        if (el) {
            el.classList.toggle('hidden');
        }
    }
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>

<?php
/**
 * VISOR DE ADJUNTOS (PDF de referencia / contrarreferencia) — pieza única para todas las pantallas.
 *
 *   va_recursos()                     <link> + <script> del visor (se imprimen una sola vez por página)
 *   va_tarjeta($archivo, $tipo, $op)  tarjeta "ADJUNTOS DE LA ..." con VER / OCULTAR y ABRIR EN VENTANA.
 *                                     Devuelve '' si el archivo no existe: la sección NO aparece.
 *       $tipo: 'REF' (verde) | 'CREF' (celeste)
 *       $op:   'titulo', 'texto' (reemplazan a los textos por defecto), 'compacta' => true (sin sombra, para cuadros internos)
 *   va_info($archivo)                 fecha (del nombre), tamaño y páginas del PDF, o null si no existe
 *
 * Los PDF se sirven siempre por ../comun/ver_adjunto.php (la carpeta files_ref/ no es accesible directamente).
 * Las páginas que lo usan están en una subcarpeta del sistema (referencia_safci/), por eso las rutas empiezan con ../
 */

if (!function_exists('va_recursos')) {

    function va_h($v)
    {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }

    function va_recursos()
    {
        static $impreso = false;
        if ($impreso) {
            return '';
        }
        $impreso = true;
        $dir = __DIR__;
        $vc = @filemtime($dir . '/visor_adjunto.css');
        $vj = @filemtime($dir . '/visor_adjunto.js');
        return '<link rel="stylesheet" href="../comun/visor_adjunto.css?v=' . (int)$vc . '">'
             . '<script src="../comun/visor_adjunto.js?v=' . (int)$vj . '"></script>';
    }

    function va_tamano($bytes)
    {
        $bytes = (float)$bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        return max(1, (int)round($bytes / 1024)) . ' KB';
    }

    /** Cuenta las páginas del PDF (también las que pdf-lib guarda comprimidas en "object streams"). 0 = no se pudo saber. */
    function va_paginas($ruta)
    {
        $tam = @filesize($ruta);
        if (!$tam || $tam > 25 * 1048576) {
            return 0;
        }
        $pdf = @file_get_contents($ruta);
        if ($pdf === false) {
            return 0;
        }
        $patron = '#/Type\s*/Page(?![A-Za-z])#';
        $n = preg_match_all($patron, $pdf, $m);
        // Objetos comprimidos: solo se descomprimen los "ObjStm" (pequeños), nunca las imágenes
        // (búsqueda simple de texto: una expresión regular sobre todo el archivo binario agota el límite de PCRE)
        $pos = 0;
        while (($p = strpos($pdf, '/ObjStm', $pos)) !== false) {
            $pos = $p + 7;
            $s = strpos($pdf, 'stream', $p);
            if ($s === false || $s - $p > 300) {
                continue;
            }
            $ini = $s + 6;
            if (substr($pdf, $ini, 2) === "\r\n") { $ini += 2; } elseif ($pdf[$ini] === "\n" || $pdf[$ini] === "\r") { $ini += 1; }
            $fin = strpos($pdf, 'endstream', $ini);
            if ($fin === false) {
                continue;
            }
            $crudo = rtrim(substr($pdf, $ini, $fin - $ini), "\r\n");
            $datos = @gzuncompress($crudo);
            if ($datos === false) {
                $datos = @gzinflate(substr($crudo, 2));
            }
            if ($datos !== false) {
                $n += preg_match_all($patron, $datos, $m);
            }
            $pos = $fin;
        }
        return (int)$n;
    }

    function va_info($archivo)
    {
        $archivo = basename(trim((string)$archivo));   // solo el nombre, nunca una ruta
        if ($archivo === '') {
            return null;
        }
        $ruta = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'files_ref' . DIRECTORY_SEPARATOR . $archivo;
        if (!is_file($ruta)) {
            return null;
        }
        $fecha = '';
        if (preg_match('/_(\d{4})(\d{2})(\d{2})_(\d{2})(\d{2})\d{2}_\d{4}\.pdf$/', $archivo, $f)) {
            $fecha = $f[3] . '/' . $f[2] . '/' . $f[1] . ' ' . $f[4] . ':' . $f[5];
        }
        return array(
            'archivo' => $archivo,
            'url'     => '../comun/ver_adjunto.php?f=' . rawurlencode($archivo),
            'fecha'   => $fecha,
            'tamano'  => va_tamano(filesize($ruta)),
            'paginas' => va_paginas($ruta),
        );
    }

    function va_tarjeta($archivo, $tipo = 'REF', $op = array())
    {
        static $n = 0;
        $info = va_info($archivo);
        if ($info === null) {
            return '';
        }
        $n++;
        $id  = 'va-visor-' . $n;
        $ref = ($tipo !== 'CREF');
        $titulo = isset($op['titulo']) ? $op['titulo'] : ($ref ? 'ADJUNTOS DE LA REFERENCIA' : 'ADJUNTOS DE LA CONTRARREFERENCIA');
        $texto  = isset($op['texto']) ? $op['texto']
                : ($ref ? 'El personal de salud que realizó la referencia adjuntó documentos.'
                        : 'El personal de salud que valoró el caso adjuntó documentos.');
        $ventana = ($ref ? 'Adjunto de la referencia' : 'Adjunto de la contrarreferencia');

        $meta = '';
        if ($info['fecha'] !== '') {
            $meta .= '<span><i class="far fa-calendar-alt"></i> ' . va_h($info['fecha']) . '</span>';
        }
        $meta .= '<span><i class="fas fa-weight-hanging"></i> ' . va_h($info['tamano']) . '</span>';
        if ($info['paginas'] > 0) {
            $meta .= '<span><i class="far fa-copy"></i> ' . $info['paginas'] . ($info['paginas'] === 1 ? ' página' : ' páginas') . '</span>';
        }

        $clases = 'va-tarjeta ' . ($ref ? 'va-ref' : 'va-cref') . (!empty($op['compacta']) ? ' va-compacta' : '');
        return va_recursos()
            . '<div class="' . $clases . '">'
            .   '<div class="va-cab">'
            .     '<div class="va-ico"><i class="fas ' . ($ref ? 'fa-file-pdf' : 'fa-file-medical') . '"></i></div>'
            .     '<div class="va-txt">'
            .       '<div class="va-tit"><i class="fas fa-paperclip"></i> ' . va_h($titulo) . '</div>'
            .       '<div class="va-sub">' . va_h($texto) . '</div>'
            .       '<div class="va-meta">' . $meta . '</div>'
            .     '</div>'
            .     '<div class="va-bots">'
            .       '<button type="button" class="va-bp va-sol" data-va-ver="' . $id . '" aria-expanded="false" aria-controls="' . $id . '"'
            .         ' data-va-url="' . va_h($info['url']) . '" data-va-nombre="' . va_h($info['archivo']) . '"><i class="fas fa-eye"></i> <span>VER</span></button>'
            .       '<button type="button" class="va-bp va-lin" data-va-ventana data-va-url="' . va_h($info['url']) . '" data-va-nombre="' . va_h($info['archivo']) . '"'
            .         ' title="' . va_h($ventana) . ' en una ventana aparte"><i class="far fa-window-restore"></i> ABRIR EN VENTANA</button>'
            .     '</div>'
            .   '</div>'
            .   '<div class="va-visor" id="' . $id . '" hidden>'
            .     '<iframe data-src="' . va_h($info['url']) . '" title="' . va_h($ventana) . '"></iframe>'
            .   '</div>'
            . '</div>';
    }

    /**
     * Zona para ADJUNTAR (formularios de referencia y contrarreferencia). Mantiene los id que usa el JavaScript de cada formulario.
     *   $op: raiz, color ('azul'|'cref'), id_dropzone, id_input, id_galeria, id_oculto, name_oculto, id_iframe,
     *        t1, t2 (textos de la zona), limite_mb, titulo_listo, texto_listo, nombre_pdf
     */
    function va_subida($op)
    {
        $o = function ($k, $def = '') use ($op) { return isset($op[$k]) ? $op[$k] : $def; };
        $raiz = $o('raiz', 'va-subida');
        $idv  = $raiz . '-visor';
        return va_recursos()
            . '<div class="va-subida va-' . va_h($o('color', 'azul')) . '" id="' . va_h($raiz) . '">'
            .   '<div id="' . va_h($o('id_dropzone')) . '" class="va-dz" onclick="document.getElementById(\'' . va_h($o('id_input')) . '\').click()">'
            .     '<div class="va-dz-nube"><i class="fas fa-cloud-upload-alt va-vacio"></i><i class="fas fa-plus va-lleno"></i></div>'
            .     '<div>'
            .       '<div class="va-dz-t1"><span class="va-vacio">' . va_h($o('t1')) . '</span><span class="va-lleno">Agregar más archivos</span></div>'
            .       '<div class="va-dz-t2"><span class="va-vacio">' . va_h($o('t2')) . '</span><span class="va-lleno">Arrastre aquí o use el botón</span></div>'
            .       '<div class="va-chips"><span>JPG</span><span>PNG</span><span>PDF</span><span>Máx. ' . va_h($o('limite_mb')) . ' MB en total</span></div>'
            .     '</div>'
            .     '<span class="va-bp va-sol"><i class="fas fa-folder-open"></i> <span class="va-vacio">SELECCIONAR ARCHIVOS</span><span class="va-lleno">SELECCIONAR</span></span>'
            .     '<input type="file" id="' . va_h($o('id_input')) . '" multiple accept="image/jpeg, image/png, application/pdf" style="display: none;">'
            .   '</div>'
            .   '<div id="' . va_h($o('id_galeria')) . '" class="va-grid"></div>'
            .   '<div class="va-barra" hidden><i class="fas fa-weight-hanging"></i> <span class="va-barra-txt"></span>'
            .     '<div class="va-pista"><div class="va-lleno-barra"></div></div><span class="va-barra-estado"></span></div>'
            .   '<input type="file" id="' . va_h($o('id_oculto')) . '" name="' . va_h($o('name_oculto')) . '" style="display: none;">'
            .   '<div class="va-listo" hidden>'
            .     '<div class="va-tarjeta va-compacta">'
            .       '<div class="va-cab">'
            .         '<div class="va-ico"><i class="fas fa-file-pdf"></i></div>'
            .         '<div class="va-txt">'
            .           '<div class="va-tit"><i class="fas fa-check"></i> ' . va_h($o('titulo_listo', 'PDF LISTO PARA ENVIAR')) . '</div>'
            .           '<div class="va-sub">' . va_h($o('texto_listo', 'Así lo verá el establecimiento que recibe.')) . '</div>'
            .           '<div class="va-meta"></div>'
            .         '</div>'
            .         '<div class="va-bots">'
            .           '<button type="button" class="va-bp va-sol" data-va-ver="' . va_h($idv) . '" aria-expanded="false" aria-controls="' . va_h($idv) . '"'
            .             ' data-va-url="" data-va-nombre="' . va_h($o('nombre_pdf', 'adjuntos')) . '"><i class="fas fa-eye"></i> <span>VER</span></button>'
            .           '<button type="button" class="va-bp va-lin" data-va-ventana data-va-url="" data-va-nombre="' . va_h($o('nombre_pdf', 'adjuntos')) . '"'
            .             ' title="Abrir el PDF en una ventana aparte"><i class="far fa-window-restore"></i> ABRIR EN VENTANA</button>'
            .         '</div>'
            .       '</div>'
            .       '<div class="va-visor" id="' . va_h($idv) . '" hidden><iframe id="' . va_h($o('id_iframe')) . '" title="Vista previa del PDF"></iframe></div>'
            .     '</div>'
            .   '</div>'
            . '</div>';
    }
}

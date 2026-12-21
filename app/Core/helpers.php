<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Auth;

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $path = ltrim($path, '/');
        $base = Config::baseUrl();
        return $path === '' ? $base . '/' : $base . '/' . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path = ''): void
    {
        header('Location: ' . url($path));
        exit;
    }
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('view')) {
    function view(string $name, array $data = [], string $layout = ''): void
    {
        $viewsDir = dirname(__DIR__) . '/Views/';
        $viewFile = $viewsDir . str_replace('.', '/', $name) . '.php';

        if (!is_file($viewFile)) {
            http_response_code(500);
            echo "Vista no encontrada: " . e($name);
            return;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === '') {
            echo $content;
            return;
        }

        $layoutFile = $viewsDir . 'layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            echo $content;
            return;
        }
        require $layoutFile;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('flash')) {
    function flash(string $key, string $message): void
    {
        $_SESSION['_flash'][$key] = $message;
    }
}

if (!function_exists('get_flash')) {
    function get_flash(string $key): ?string
    {
        $msg = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $msg;
    }
}

if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        return e($_SESSION['_old'][$key] ?? $default);
    }
}

if (!function_exists('set_old')) {
    function set_old(array $data): void
    {
        unset($data['_csrf'], $data['password']);
        $_SESSION['_old'] = $data;
    }
}

if (!function_exists('clear_old')) {
    function clear_old(): void
    {
        unset($_SESSION['_old']);
    }
}

if (!function_exists('auth')) {
    function auth(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('negocio')) {
    /**
     * Datos del negocio (Configuración): nombre, RFC, dirección, teléfono, email.
     * Se usa junto al logo, en el recibo impreso, etc. Cacheado por request.
     * Si la tabla aún no existe (p. ej. migración pendiente) cae en el nombre del config.php.
     */
    function negocio(): array
    {
        static $cache = null;
        if ($cache === null) {
            try {
                $cache = (new \App\Models\Configuracion())->obtener();
            } catch (\Throwable $e) {
                $cache = [
                    'id'            => 1,
                    'nombre_taller' => Config::get('app')['name'] ?? 'Taller',
                    'rfc'           => null,
                    'direccion'     => null,
                    'telefono'      => null,
                    'email'         => null,
                ];
            }
        }
        return $cache;
    }
}

if (!function_exists('active')) {
    function active(string $segment): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        return str_contains($uri, '/' . $segment) ? 'active' : '';
    }
}

if (!function_exists('formato_moneda')) {
    function formato_moneda(float|string|null $monto, string $symbol = '$'): string
    {
        return $symbol . number_format((float) $monto, 2, '.', ',');
    }
}

if (!function_exists('fecha_legible')) {
    function fecha_legible(?string $fecha): string
    {
        if (empty($fecha)) return '';
        try {
            return (new DateTime($fecha))->format('d/m/Y H:i');
        } catch (\Throwable $e) {
            return '';
        }
    }
}

if (!function_exists('catalogo_regimenes_fiscales')) {
    /**
     * Catálogo SAT c_RegimenFiscal (CFDI 4.0) — regímenes vigentes para personas
     * físicas y morales en México, usado en el select de "Régimen fiscal" del cliente.
     */
    function catalogo_regimenes_fiscales(): array
    {
        return [
            '601 - General de Ley Personas Morales',
            '603 - Personas Morales con Fines no Lucrativos',
            '605 - Sueldos y Salarios e Ingresos Asimilados a Salarios',
            '606 - Arrendamiento',
            '607 - Régimen de Enajenación o Adquisición de Bienes',
            '608 - Demás ingresos',
            '610 - Residentes en el Extranjero sin Establecimiento Permanente en México',
            '611 - Ingresos por Dividendos (socios y accionistas)',
            '612 - Personas Físicas con Actividades Empresariales y Profesionales',
            '614 - Ingresos por intereses',
            '615 - Régimen de los ingresos por obtención de premios',
            '616 - Sin obligaciones fiscales',
            '620 - Sociedades Cooperativas de Producción que optan por diferir sus ingresos',
            '621 - Incorporación Fiscal',
            '622 - Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras',
            '623 - Opcional para Grupos de Sociedades',
            '624 - Coordinados',
            '625 - Régimen de las Actividades Empresariales con ingresos a través de Plataformas Tecnológicas',
            '626 - Régimen Simplificado de Confianza (RESICO)',
        ];
    }
}

if (!function_exists('catalogo_colores_vehiculo')) {
    /**
     * Colores de vehículo más comunes, con su hex, para el selector con swatch
     * en Ventas/Trabajos. "Otro color" se maneja aparte en el formulario.
     */
    function catalogo_colores_vehiculo(): array
    {
        return [
            ['nombre' => 'Blanco',        'hex' => '#FFFFFF'],
            ['nombre' => 'Negro',         'hex' => '#000000'],
            ['nombre' => 'Gris',          'hex' => '#808080'],
            ['nombre' => 'Plata',         'hex' => '#C0C0C0'],
            ['nombre' => 'Rojo',          'hex' => '#DC2626'],
            ['nombre' => 'Vino',          'hex' => '#7B1E3A'],
            ['nombre' => 'Azul',          'hex' => '#2563EB'],
            ['nombre' => 'Azul marino',   'hex' => '#1E3A8A'],
            ['nombre' => 'Verde',         'hex' => '#16A34A'],
            ['nombre' => 'Amarillo',      'hex' => '#FACC15'],
            ['nombre' => 'Naranja',       'hex' => '#F97316'],
            ['nombre' => 'Café',          'hex' => '#7C4A26'],
            ['nombre' => 'Beige',         'hex' => '#E8DCC5'],
            ['nombre' => 'Dorado',        'hex' => '#D4AF37'],
            ['nombre' => 'Morado',        'hex' => '#7C3AED'],
            ['nombre' => 'Rosa',          'hex' => '#EC4899'],
            ['nombre' => 'Turquesa',      'hex' => '#14B8A6'],
            ['nombre' => 'Champagne',     'hex' => '#F0E4C8'],
        ];
    }
}

if (!function_exists('catalogo_anios_vehiculo')) {
    /**
     * Años para el selector de "Año" del vehículo: del actual hacia 50 años atrás.
     */
    function catalogo_anios_vehiculo(): array
    {
        $actual = (int) date('Y');
        return range($actual, $actual - 50);
    }
}

if (!function_exists('vehiculo_resumen')) {
    /**
     * Texto corto "Marca Modelo (Año) · Color" para listados y detalle.
     * Tolera registros previos a la migración de modelo/año (quedan en NULL).
     */
    function vehiculo_resumen(array $row): string
    {
        $partes = [trim((string) ($row['vehiculo_marca'] ?? ''))];
        if (!empty($row['vehiculo_modelo'])) {
            $partes[] = $row['vehiculo_modelo'];
        }
        $vehiculo = trim(implode(' ', array_filter($partes)));

        if (!empty($row['vehiculo_anio'])) {
            $vehiculo .= ' (' . (int) $row['vehiculo_anio'] . ')';
        }

        $color = trim((string) ($row['vehiculo_color'] ?? ''));
        return $color !== '' ? trim($vehiculo . ' · ' . $color, ' ·') : $vehiculo;
    }
}

if (!function_exists('metodo_pago_badge')) {
    function metodo_pago_badge(?string $metodo): string
    {
        [$bg, $label] = match ($metodo) {
            'Efectivo'           => ['success', 'Efectivo'],
            'Tarjeta de Débito'  => ['primary', 'Tarjeta de Débito'],
            'Tarjeta de Crédito' => ['warning', 'Tarjeta de Crédito'],
            'Transferencia'      => ['info',    'Transferencia'],
            default              => ['secondary', $metodo ?? '—'],
        };
        return '<span class="badge text-bg-' . $bg . '">' . e($label) . '</span>';
    }
}

if (!function_exists('trabajo_estado_badge')) {
    function trabajo_estado_badge(?string $estado): string
    {
        [$bg, $label] = match ($estado) {
            'Abierto' => ['warning', 'Abierto'],
            'Cerrado' => ['success', 'Cerrado'],
            default   => ['secondary', $estado ?? '—'],
        };
        return '<span class="badge text-bg-' . $bg . '">' . e($label) . '</span>';
    }
}

if (!function_exists('procesar_subida_avatar')) {
    /**
     * Valida un archivo subido por <input type="file">, lo recorta al centro a un
     * cuadrado y lo guarda como JPG en assets/img/avatars. Compartido por Perfil
     * (foto propia) y Usuarios (un admin sube la foto de otro usuario). No borra
     * el archivo anterior ni toca la BD — eso lo hace el controlador que llama.
     *
     * @return array{ok: bool, archivo: ?string, error: ?string}
     */
    function procesar_subida_avatar(?array $file, string $prefijo): array
    {
        $dir      = BASE_DIR . '/assets/img/avatars';
        $maxBytes = 3 * 1024 * 1024; // 3MB
        $tamano   = 400; // px, imagen cuadrada final

        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'archivo' => null, 'error' => 'Selecciona una imagen.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'archivo' => null, 'error' => 'Ocurrió un error al subir la imagen.'];
        }
        if ($file['size'] > $maxBytes) {
            return ['ok' => false, 'archivo' => null, 'error' => 'La imagen no debe superar 3MB.'];
        }

        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            return ['ok' => false, 'archivo' => null, 'error' => 'El archivo no es una imagen válida.'];
        }

        $origen = match ($info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png'  => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
            default      => null,
        };
        if ($origen === false || $origen === null) {
            return ['ok' => false, 'archivo' => null, 'error' => 'Formato de imagen no soportado. Usa JPG, PNG o WEBP.'];
        }

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $nombreArchivo = $prefijo . '_' . time() . '_' . random_int(1000, 9999) . '.jpg';
        $destino       = $dir . '/' . $nombreArchivo;

        $anchoOrig = imagesx($origen);
        $altoOrig  = imagesy($origen);
        $lado      = min($anchoOrig, $altoOrig);
        $srcX      = intdiv($anchoOrig - $lado, 2);
        $srcY      = intdiv($altoOrig - $lado, 2);

        $destinoImg = imagecreatetruecolor($tamano, $tamano);
        imagecopyresampled($destinoImg, $origen, 0, 0, $srcX, $srcY, $tamano, $tamano, $lado, $lado);
        imagejpeg($destinoImg, $destino, 85);

        imagedestroy($destinoImg);
        imagedestroy($origen);

        return ['ok' => true, 'archivo' => $nombreArchivo, 'error' => null];
    }
}

if (!function_exists('eliminar_avatar_anterior')) {
    /** Borra del disco un archivo de avatar previo, si existe. */
    function eliminar_avatar_anterior(?string $archivo): void
    {
        if (!$archivo) {
            return;
        }
        $ruta = BASE_DIR . '/assets/img/avatars/' . $archivo;
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}

if (!function_exists('formato_duracion')) {
    /**
     * Segundos → "05:12:33" o, si pasa de un día, "2 d 05:12:33".
     * Mismo formato que el contador en vivo del layout (data-contador), para
     * que el texto inicial que pinta el servidor no "brinque" al arrancar el JS.
     */
    function formato_duracion(int $segundos): string
    {
        $segundos = max(0, $segundos);
        $d = intdiv($segundos, 86400);
        $h = intdiv($segundos % 86400, 3600);
        $m = intdiv($segundos % 3600, 60);
        $s = $segundos % 60;
        $hms = sprintf('%02d:%02d:%02d', $h, $m, $s);
        return $d > 0 ? $d . ' d ' . $hms : $hms;
    }
}

if (!function_exists('contador_abierto')) {
    /**
     * <span> con el tiempo transcurrido que el layout actualiza cada segundo.
     * Se basa en segundos calculados por MySQL (no en la hora del navegador),
     * así no importa si el reloj de la PC está mal o en otra zona horaria.
     * A partir de 7 días se pinta en rojo (mismo criterio que el KPI "+7 días").
     */
    function contador_abierto(int $segundos, string $claseExtra = ''): string
    {
        $clase = $segundos >= 7 * 86400 ? 'text-danger fw-semibold' : 'text-warning-emphasis fw-semibold';
        return '<span class="contador-abierto font-monospace ' . $clase . ' ' . e($claseExtra) . '"'
             . ' data-contador="' . max(0, $segundos) . '" style="white-space:nowrap;">'
             . '<i class="bi bi-stopwatch me-1"></i><span class="contador-texto">' . formato_duracion($segundos) . '</span>'
             . '</span>';
    }
}

if (!function_exists('monto_en_letras')) {
    /**
     * 1234.5 → "MIL DOSCIENTOS TREINTA Y CUATRO PESOS 50/100 M.N."
     * Formato usual en notas de venta / recibos en México. Soporta hasta 999,999,999.99.
     */
    function monto_en_letras(float|string $monto): string
    {
        $monto    = round((float) $monto, 2);
        $enteros  = (int) floor($monto);
        $centavos = (int) round(($monto - $enteros) * 100);

        $menorMil = static function (int $n): string {
            $esp = [
                0 => '', 1 => 'UN', 2 => 'DOS', 3 => 'TRES', 4 => 'CUATRO', 5 => 'CINCO', 6 => 'SEIS',
                7 => 'SIETE', 8 => 'OCHO', 9 => 'NUEVE', 10 => 'DIEZ', 11 => 'ONCE', 12 => 'DOCE',
                13 => 'TRECE', 14 => 'CATORCE', 15 => 'QUINCE', 16 => 'DIECISÉIS', 17 => 'DIECISIETE',
                18 => 'DIECIOCHO', 19 => 'DIECINUEVE', 20 => 'VEINTE', 21 => 'VEINTIÚN', 22 => 'VEINTIDÓS',
                23 => 'VEINTITRÉS', 24 => 'VEINTICUATRO', 25 => 'VEINTICINCO', 26 => 'VEINTISÉIS',
                27 => 'VEINTISIETE', 28 => 'VEINTIOCHO', 29 => 'VEINTINUEVE',
            ];
            $dec = [3 => 'TREINTA', 4 => 'CUARENTA', 5 => 'CINCUENTA', 6 => 'SESENTA', 7 => 'SETENTA', 8 => 'OCHENTA', 9 => 'NOVENTA'];
            $cen = [1 => 'CIENTO', 2 => 'DOSCIENTOS', 3 => 'TRESCIENTOS', 4 => 'CUATROCIENTOS', 5 => 'QUINIENTOS',
                    6 => 'SEISCIENTOS', 7 => 'SETECIENTOS', 8 => 'OCHOCIENTOS', 9 => 'NOVECIENTOS'];

            if ($n === 100) return 'CIEN';
            $c = intdiv($n, 100);
            $r = $n % 100;
            $txt = $c > 0 ? $cen[$c] : '';
            if ($r > 0) {
                if ($r < 30) {
                    $parte = $esp[$r];
                } else {
                    $parte = $dec[intdiv($r, 10)] . ($r % 10 > 0 ? ' Y ' . $esp[$r % 10] : '');
                }
                $txt = trim($txt . ' ' . $parte);
            }
            return $txt;
        };

        if ($enteros === 0) {
            $letras = 'CERO';
        } else {
            $millones = intdiv($enteros, 1000000);
            $miles    = intdiv($enteros % 1000000, 1000);
            $resto    = $enteros % 1000;
            $partes   = [];
            if ($millones > 0) $partes[] = $millones === 1 ? 'UN MILLÓN' : $menorMil($millones) . ' MILLONES';
            if ($miles > 0)    $partes[] = $miles === 1 ? 'MIL' : $menorMil($miles) . ' MIL';
            if ($resto > 0)    $partes[] = $menorMil($resto);
            $letras = implode(' ', $partes);
            // "UN MILLÓN DE PESOS" cuando el monto es millones exactos.
            if ($millones > 0 && $miles === 0 && $resto === 0) $letras .= ' DE';
        }

        $moneda = $enteros === 1 ? 'PESO' : 'PESOS';
        return $letras . ' ' . $moneda . ' ' . str_pad((string) $centavos, 2, '0', STR_PAD_LEFT) . '/100 M.N.';
    }
}

if (!function_exists('fecha_larga')) {
    /** "2026-12-20 15:30:00" → "20 de diciembre de 2026" */
    function fecha_larga(\DateTimeInterface|string|null $fecha): string
    {
        if (empty($fecha)) return '';
        try {
            $d = $fecha instanceof \DateTimeInterface ? $fecha : new DateTime($fecha);
        } catch (\Throwable $e) {
            return '';
        }
        $meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
                  'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        return $d->format('j') . ' de ' . $meses[(int) $d->format('n')] . ' de ' . $d->format('Y');
    }
}

if (!function_exists('es_servicio_afinacion')) {
    /**
     * ¿El nombre del servicio es una afinación? (Afinación mayor/menor, "afinacion" sin acento, etc.)
     * Se usa para imprimir en el recibo la recomendación de mantenimiento a 6 meses.
     */
    function es_servicio_afinacion(?string $nombre): bool
    {
        return $nombre !== null && preg_match('/afinaci[oó]n/iu', $nombre) === 1;
    }
}

if (!function_exists('normalizar_km')) {
    /**
     * Kilometraje capturado (opcional) → int o null. Acepta "85,000", "85000 km", etc.
     * Vacío, 0 o basura → null (no se capturó).
     */
    function normalizar_km(mixed $valor): ?int
    {
        $digitos = preg_replace('/\D+/', '', (string) ($valor ?? ''));
        if ($digitos === '' || (int) $digitos <= 0) {
            return null;
        }
        return min((int) $digitos, 9999999);
    }
}

if (!function_exists('formato_km')) {
    /** 85000 → "85,000 km"; null → '' */
    function formato_km(mixed $km): string
    {
        return ($km === null || $km === '' || (int) $km <= 0) ? '' : number_format((int) $km) . ' km';
    }
}

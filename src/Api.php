<?php
namespace Cloudari\Onebox;

use Cloudari\Onebox\Domain\Billboard\VenueBillboard;
use Cloudari\Onebox\Domain\Events\EventOverridesRepository;
use Cloudari\Onebox\Domain\Hero\HeroRepository;
use Cloudari\Onebox\Domain\Theatre\ProfileRepository;
use Cloudari\Onebox\Infrastructure\Onebox\Sessions;
use Cloudari\Onebox\Support\CacheVersion;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Puerta de entrada estable para otros plugins y temas.
 *
 * Permite pintar calendario, cartelera y carrusel con widgets propios
 * (por ejemplo los de un tema o un plugin de diseño) sin depender de las
 * clases internas de la suite, que pueden cambiar entre versiones. Los datos
 * son los mismos que usan los widgets de Cloudari: credenciales y perfil
 * activos, eventos manuales ya fusionados, redirecciones y categorías forzadas
 * del panel, y los carteles del Hero que se editan en el panel del teatro.
 *
 * Uso: `if (class_exists('\Cloudari\Onebox\Api')) { $data = \Cloudari\Onebox\Api::billboard(); }`
 * Comprueba `Api::VERSION` antes de usar algo añadido en versiones posteriores.
 *
 * Avisos que se pueden escuchar:
 * - `cloudari_onebox_cache_flushed` (int $version): la suite ha invalidado su caché
 *   (eventos manuales, ajustes, carteles…). Vacía aquí las cachés propias.
 * Filtros:
 * - `cloudari_onebox_hero_widget_types` (string[]): tipos de widget de Elementor cuyos
 *   carteles (repetidor `slides`, mismo formato que «Cloudari Hero Carrusel») edita el panel.
 */
final class Api
{
    /** Versión del contrato de esta clase (no del plugin). */
    public const VERSION = 1;

    /** Categorías canónicas de la cartelera, en el orden del filtro. */
    public const CATEGORIES = [
        'teatro'  => 'Teatro',
        'musica'  => 'Música',
        'musical' => 'Musical',
        'humor'   => 'Humor',
        'talk'    => 'Talk',
    ];

    /** Códigos de categoría de OneBox → clave canónica (igual que billboard-pavon.js). El orden importa. */
    private const CATEGORY_CODES = [
        'ARTET' => 'teatro', 'ART' => 'teatro', 'ARTE' => 'teatro', 'TEATRO' => 'teatro', 'CIRCO' => 'teatro', 'DANZA' => 'teatro',
        'ARTCLA' => 'musica', 'ARTMU' => 'musica', 'MUS' => 'musica', 'MUSICA' => 'musica', 'MUSIC' => 'musica', 'CONCIERTO' => 'musica',
        'ARTHU' => 'humor', 'HUMOR' => 'humor', 'HUM' => 'humor', 'COMEDIA' => 'humor',
        'ARTMS' => 'musical', 'ARTMUS' => 'musical', 'MUSICAL' => 'musical',
        'TALK' => 'talk', 'CONF' => 'talk', 'CONFERENCIA' => 'talk', 'CHARLA' => 'talk',
    ];

    /** Palabras clave por categoría, sobre título y textos de la categoría (sin tildes). */
    private const CATEGORY_KEYWORDS = [
        'teatro'  => ['teatro', 'drama', 'obra', 'circo', 'danza'],
        'musica'  => ['musica', 'music', 'concierto', 'banda', 'recital'],
        'musical' => ['musical'],
        'humor'   => ['humor', 'comedia', 'monologo', 'standup', 'stand up', 'impro'],
        'talk'    => ['talk', 'charla', 'conferencia', 'coloquio', 'debate', 'ponencia'],
    ];

    /**
     * Funciones entre dos fechas `Y-m-d` (OneBox + eventos manuales, ordenadas, caché de 5 min).
     *
     * @return array{data:list<array<string,mixed>>,metadata:array<string,mixed>}
     */
    public static function sessions(string $from, string $to): array
    {
        return Sessions::getRangeSessions($from, $to);
    }

    /**
     * Funciones de hoy a fin del mes siguiente (el rango inicial del calendario).
     *
     * @return array{data:list<array<string,mixed>>,metadata:array<string,mixed>}
     */
    public static function defaultSessions(): array
    {
        return Sessions::getDefaultRangeSessions();
    }

    /**
     * Cartelera agrupada por espacios, con nombres y orden del perfil (caché de 5 min).
     *
     * @return array{data:list<array<string,mixed>>,metadata:array<string,mixed>}
     */
    public static function billboard(): array
    {
        return VenueBillboard::get();
    }

    /**
     * Redirecciones y categorías forzadas por id de evento (pantalla «Overrides» y panel).
     *
     * @return array{specialRedirects:array<int,string>,categoryOverrides:array<int,string>}
     */
    public static function overrides(): array
    {
        static $maps = null;

        return $maps ??= EventOverridesRepository::getEnvMaps();
    }

    /**
     * URL de compra final, con la misma prioridad que los widgets de Cloudari:
     * redirección especial del evento > URL de la sesión > base de compra + id del evento.
     *
     * @param int|string $eventId
     */
    public static function purchaseUrl($eventId, string $sessionUrl = ''): string
    {
        $key = trim((string) $eventId);
        $redirects = self::overrides()['specialRedirects'];

        if ($key !== '' && !empty($redirects[$key])) {
            return trim((string) $redirects[$key]);
        }

        $url = trim($sessionUrl);

        if ($url === '' && $key !== '') {
            $integration = ProfileRepository::getActive()->getDefaultIntegration();
            $base = $integration ? trim((string) $integration->purchaseBaseUrl) : '';
            $url = $base !== '' ? rtrim($base, '/') . '/' . $key : '';
        }

        return $url;
    }

    /**
     * Clave canónica de categoría (teatro, musica, musical, humor, talk) de un evento de la
     * cartelera o de una sesión, o '' si no se reconoce (p. ej. una categoría propia de un
     * evento manual, que conserva su nombre y su `category_color`).
     *
     * Orden: categoría forzada en Overrides > código de OneBox (exacto y parcial) > palabras clave.
     *
     * @param array<string,mixed> $event
     */
    public static function categoryKey(array $event): string
    {
        $lookup = self::str($event['event_id'] ?? ($event['event']['id'] ?? ($event['id'] ?? '')));
        $forced = self::overrides()['categoryOverrides'];

        if ($lookup !== '' && isset($forced[$lookup], self::CATEGORIES[strtolower((string) $forced[$lookup])])) {
            return strtolower((string) $forced[$lookup]);
        }

        $cat = is_array($event['category'] ?? null) ? $event['category'] : [];
        $custom = is_array($cat['custom'] ?? null) ? $cat['custom'] : [];
        $parent = is_array($cat['parent'] ?? null) ? $cat['parent'] : [];

        foreach ([$custom['code'] ?? '', $cat['code'] ?? '', $parent['code'] ?? '', $cat['slug'] ?? '', $custom['slug'] ?? ''] as $code) {
            $code = strtoupper(self::str($code));

            if ($code === '') {
                continue;
            }

            if (isset(self::CATEGORY_CODES[$code])) {
                return self::CATEGORY_CODES[$code];
            }

            foreach (self::CATEGORY_CODES as $candidate => $key) {
                if (strpos($code, $candidate) !== false) {
                    return $key;
                }
            }
        }

        $title = $event['title'] ?? ($event['event']['texts']['title']['es-ES'] ?? ($event['name'] ?? ''));
        $haystack = self::normalize(implode(' ', array_filter(array_map([self::class, 'str'], [
            $title,
            $cat['name'] ?? '',
            $cat['description'] ?? '',
            $cat['code'] ?? '',
            $cat['slug'] ?? '',
            $custom['description'] ?? '',
            $custom['code'] ?? '',
            $custom['slug'] ?? '',
        ]))));

        if ($haystack !== '') {
            foreach (self::CATEGORY_KEYWORDS as $key => $words) {
                foreach ($words as $word) {
                    if (strpos($haystack, $word) !== false) {
                        return $key;
                    }
                }
            }
        }

        return '';
    }

    /**
     * Fragmento de versión de caché (p. ej. "cv7_") para incluir en claves de caché propias:
     * cambia cada vez que la suite invalida la suya.
     */
    public static function cacheToken(): string
    {
        return CacheVersion::token();
    }

    /**
     * Tipos de widget de Elementor cuyos carteles edita el panel del teatro.
     *
     * @return list<string>
     */
    public static function heroWidgetTypes(): array
    {
        return HeroRepository::widgetNames();
    }

    private static function str($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function normalize(string $value): string
    {
        return trim(remove_accents(function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value)));
    }
}

=== Cloudari OneBox Suite ===
Contributors: cloudari
Tags: onebox, theatre, calendar, billboard, events
Requires at least: 6.0
Requires PHP: 8.0
Stable tag: 1.9.0

Suite Cloudari para integrar OneBox en WordPress: calendario, cartelera, cartelera por espacios, contador y eventos manuales, con soporte para multiples integraciones por teatro.

== Description ==
Cloudari OneBox Suite conecta OneBox con WordPress y pinta las experiencias principales de cartelera:

- Calendario con sesiones de OneBox y eventos manuales.
- Calendario opcional con el venue visible por sesion.
- Cartelera clasica con eventos de OneBox y manuales.
- Cartelera agrupada por espacios / venues.
- Contador de proximas sesiones por evento.
- Popup destacado de Jorge Blass en la portada, conectado a las sesiones de OneBox.

El modelo de datos se basa en un Perfil MAIN del teatro y una o varias integraciones OneBox dentro de ese perfil. Esto permite trabajar con carteleras multicanal, unificar venues equivalentes y mantener eventos manuales dentro del mismo flujo visual.

== Installation ==
1. Sube la carpeta `cloudari-onebox-suite` a `wp-content/plugins/`.
2. Activa el plugin en el panel de WordPress.
3. Ve a Cloudari OneBox > Perfil MAIN.
4. Configura los datos del teatro, las integraciones OneBox y la paleta.
5. Inserta los shortcodes en tus paginas o pega los widgets HTML donde corresponda.

El popup destacado no se inyecta automaticamente. Para usarlo, inserta `[cloudari_event_popup]` en la portada deseada. El shortcode no genera el popup en paginas interiores, no expone las credenciales en Elementor y deja de mostrarse cuando no quedan sesiones futuras.
El boton de compra usa la URL base de la integracion y, para este evento, dispone tambien de la ruta oficial de Gran Castillo de Pedraza como fallback.

== Configuration ==
Perfil MAIN:

- Nombre del perfil interno.
- Nombre del teatro usado como fallback en eventos manuales.
- Paleta global: primary, accent, bg, text y selected day.
- Overrides de color por widget.
- Prioridad manual de espacios para la cartelera por venues.
- Equivalencias de venues entre OneBox y eventos manuales.

Integraciones OneBox:

- Label.
- Channel ID.
- Client Secret.
- Catalog API URL.
- Auth API URL.
- Purchase base URL.

Notas:

- Debe existir al menos una integracion.
- Puedes marcar una integracion como default para el fallback de `purchaseBase`.
- Si un venue llega desde canales distintos, puedes unificarlo desde la tabla de equivalencias del Perfil MAIN.

Opcionales en `wp-config.php`:

- `define('CLOUDARI_ONEBOX_PUBLIC_REST', false);` restringe REST publico a administradores.
- `define('CLOUDARI_ONEBOX_REQUIRE_AJAX_NONCE', false);` desactiva el nonce AJAX si hay cache agresiva.
- `define('CLOUDARI_ONEBOX_DEBUG_LOG', true);` activa logs internos del plugin de forma explicita.
- `define('CLOUDARI_ONEBOX_GITHUB_TOKEN', '...');` permite updates desde repositorios privados.

== Shortcodes ==
`[cloudari_calendar]`

- Muestra el calendario principal con sesiones OneBox y eventos manuales.
- Es la opcion recomendada para la vista de calendario estandar.

`[cloudari_calendar_venues]`

- Muestra el calendario con el nombre del espacio en el detalle de cada sesion.
- Es util en instalaciones multisala o multiteatro.

`[cloudari_billboard]`

- Muestra la cartelera clasica con eventos OneBox y manuales.
- Mantiene el listado de eventos sin agrupar por espacios.

`[cloudari_billboard_venues]`

- Muestra la cartelera agrupada por espacios / venues.
- Permite priorizar manualmente espacios desde el Perfil MAIN.
- Permite unificar espacios equivalentes entre canales.
- Integra eventos manuales dentro del mismo agrupador.

`[cloudari_billboard_spaces]`

- Alias de `[cloudari_billboard_venues]`.

`[cloudari_event_countdown event_id="123" extra_days="180" duration="90 min" age="12+"]`

- Muestra un bloque de contador o ficha resumida para un evento concreto.
- `event_id` indica el evento objetivo.
- `extra_days`, `duration` y `age` permiten ajustar la ficha.

`[cloudari_event_popup]`

- Muestra el popup de Jorge Blass conectado a las sesiones de OneBox.
- Solo genera salida cuando el shortcode esta colocado en la portada.
- No afecta a otras instalaciones del plugin que no incluyan este shortcode.

== Widgets HTML ==
Los widgets HTML estan en la carpeta `widgets/`.

Para usarlos en Elementor, anade un Widget HTML y pega el contenido del archivo correspondiente.

== Widgets de Elementor ==
Con Elementor activo, el plugin anade la categoria Cloudari al panel de widgets:

- Cloudari Hero Carrusel: carrusel de carteles con enlace de compra.
- Cartelera - Gran Teatro Pavon: cartelera por espacios con el diseno del Pavon. Lee los mismos datos que `[cloudari_billboard_venues]`. En Contenido se eligen los filtros visibles y los textos del diseno; en Estilo, los colores y tipografias de cada parte. Un color vacio usa el del diseno.

== Manual events ==
Los eventos manuales se crean con el CPT `evento_manual` y la taxonomia `evento_manual_cat`.

Se incluyen automaticamente en calendario, cartelera y cartelera por espacios.

Campos relevantes:

- URL del evento.
- Imagen.
- Categoria manual.
- Sesiones, rango de fechas o ficha permanente.
- Venue opcional.
- Texto de CTA opcional.

Modos de evento manual:

- `Funciones (sesiones)`: fechas concretas con hora de inicio opcional y hora fin opcional. Si la hora de inicio se deja vacia, el calendario muestra "Horario pendiente" en lugar de `00:00`.
- `Evento por rango`: genera sesiones diarias dentro de un rango con horarios por defecto para entre semana, fin de semana y excepciones.
- `Ficha permanente`: para espacios, servicios o propuestas sin fecha de cierre, como un Ambigu. Aparece en cartelera y cartelera por espacios con "Informacion permanente", pero no genera una sesion diaria en el calendario.

Venue manual:

- El campo `Espacio / venue` se muestra como un selector alimentado por los espacios detectados desde OneBox.
- Si se deja vacio, se usa el nombre del teatro del Perfil MAIN.
- Si un evento tenia guardado un venue antiguo que ya no aparece en OneBox, el selector conserva ese valor para no perder datos al editar.
- La cartelera por venues genera el slug con `sanitize_title(...)`, salvo que exista una equivalencia canonica configurada.
- Para identificar slugs reales, consulta `GET /wp-json/cloudari/v1/billboard-venues` y mira el campo `slug`.

Categorias manuales:

- Si una categoria manual coincide con una categoria canonica (`teatro`, `musica`, `musical`, `humor`, `talk`), el frontend mantiene el color tradicional de esa categoria.
- Los colores personalizados de la taxonomia solo se usan para categorias manuales no canonicas.

== REST ==
Endpoints:

- `GET /wp-json/cloudari/v1/ping`
- `GET /wp-json/cloudari/v1/billboard-events`
- `GET /wp-json/cloudari/v1/billboard-venues`
- `GET /wp-json/cloudari/v1/manual-events`

Notas:

- `ping` queda reservado para administradores autenticados.
- `billboard-events` devuelve la cartelera clasica.
- `billboard-venues` devuelve la cartelera agrupada por venue, con `id`, `name`, `slug`, `next_start`, `event_count` y `events`.
- `manual-events` devuelve los eventos manuales normalizados para el frontend.

== Data storage ==
Options:

- `cloudari_onebox_profiles`
- `cloudari_onebox_active_profile`
- `cloudari_onebox_event_overrides`

Transients:

- `cloudari_onebox_jwt_token_{integration}`
- `cloudari_onebox_refresh_token_{integration}`
- `cloudari_onebox_billboard_events_v2_{profile}`
- `cloudari_onebox_billboard_venues_v1_{profile}`
- `cloudari_onebox_sessions_v1_{profile}_{inicio}_{fin}`

Meta relevante en eventos manuales:

- `_manual_event_venue`
- `_manual_event_cta_label`
- `_manual_event_mode`
- `_manual_event_range_start`
- `_manual_event_range_end`
- `_manual_event_schedule_rules`
- `_manual_event_schedule_exceptions`
- `_sesiones_evento`
- `_url_evento`
- `_imagen_evento_id`

Custom post types / taxonomy:

- `evento_manual`
- `evento_manual_cat`

== Caching ==
- Cartelera: cache server-side de 5 minutos.
- Cartelera por espacios: cache server-side de 5 minutos.
- Sesiones calendario/contador: cache server-side por rango de 5 minutos.
- Tokens OneBox: cache por integracion con transients.
- Cartelera clasica en navegador: cache local con versionado interno.

Para limpiar caches server-side, guarda el Perfil MAIN o actualiza un evento manual.
Desde la version 1.3.7, esta limpieza tambien borra las caches de sesiones por rango para que los eventos manuales se reflejen inmediatamente en calendario, contador y carteleras por espacios.

== Production checklist ==
- Definir `WP_DEBUG` en false.
- Verificar credenciales OneBox y endpoints.
- Verificar que el Perfil MAIN tiene una integracion default.
- Revisar equivalencias de venues si hay varias integraciones o eventos manuales que deban caer en el mismo espacio.
- Comprobar que los slugs de `billboard-venues` son los esperados.
- Revisar que no haya colision de IDs entre integraciones cuando se usen overrides.
- Usar HTTPS y cache a nivel de servidor si aplica.

== Changelog ==

= 1.9.0 =
- Compatibilidad con widgets de diseño propios (por ejemplo los de un plugin del teatro): nueva clase publica \Cloudari\Onebox\Api con funciones, cartelera por espacios, URL de compra final, categoria canonica y redirecciones, para no depender de clases internas.
- El Panel del teatro puede editar los carteles de otros carruseles que guarden sus carteles con el mismo formato que el Hero Carrusel (filtro cloudari_onebox_hero_widget_types).
- Nuevo aviso cloudari_onebox_cache_flushed cuando la suite vacia su cache, para que esos widgets se refresquen a la vez.
- Sin cambios para los widgets y shortcodes de Cloudari: todo sigue funcionando igual.
= 1.8.1 =
- Panel del teatro: las vistas previas de imagen y video se ven enteras, en su proporcion, en lugar de recortarse al marco.
- El aviso de "Guardado" abajo a la derecha vuelve a verse (salia como una caja blanca sin texto).

= 1.8.0 =
- Nuevo "Panel del teatro" en el menu de WordPress, con el sistema visual de Abonoteatro: desde una sola pantalla se gestionan los eventos manuales y los carteles del Hero Carrusel sin entrar en Elementor.
- Carteles de portada: lista en el orden de la web con miniaturas reales; se pueden subir y bajar, anadir, quitar y cambiar nombre, imagen o video de ordenador, de movil/tablet, imagen de reserva del video y enlace de compra. Se guarda en la misma pagina de Elementor (encuadre, texto alternativo y estilo se conservan).
- Eventos manuales: alta y edicion en una ficha guiada (fechas concretas, varios dias seguidos o siempre visible), imagen, categoria, espacio, enlace, texto del boton y visible/oculto. Quitar un evento lo manda a la papelera.
- Los usuarios con rol Editor entran directamente al panel al iniciar sesion. Las pantallas clasicas de "Eventos manuales" siguen disponibles.
- El metabox clasico y el panel guardan con el mismo codigo (EventStore), asi que los datos son identicos.
- Barlow se sirve desde el propio plugin (sin llamadas a Google Fonts).

= 1.7.4 =
- Cloudari Hero Carrusel: en el panel del editor, los campos "Medio de escritorio" y "Medio para movil y tablet" vuelven a previsualizar el archivo elegido. Elementor dejaba el cuadro vacio en los campos que aceptan imagen o video.
- Si el medio es un video se muestra su miniatura: la "Imagen de reserva del video" del cartel, la imagen destacada del adjunto o, si no hay ninguna, el primer fotograma.

= 1.7.3 =
- Cartelera - Gran Teatro Pavon: los titulos de las tarjetas crecen (de 16 px a 19 px en movil y 24 px desde tablet) y dejan la negrita sintetica, que emborronaba la tipografia.
- El selector de espacios muestra solo los nombres, centrados. El numero de espectaculos queda desactivado por defecto y se puede volver a activar en Contenido > Espacios.
- Nuevo control "Nombres en el selector" para acortar el nombre de un espacio en el selector (por defecto, "Ambigu Gran Teatro Pavon" se muestra como "Ambigu").

= 1.7.2 =
- Cartelera - Gran Teatro Pavon: se retira la caja de fondo del espacio destacado. Todos los espacios se pintan igual y la unica distincion es el selector.
- Desaparecen el control "Espacios destacados en caja" y la seccion de estilo de la caja.

= 1.7.1 =
- Cartelera - Gran Teatro Pavon: en movil el selector de espacios pasa a una lista vertical, un espacio por fila con su contador a la derecha.
- Los nombres de espacio largos ya no obligan a desplazar el selector en horizontal: parten linea.

= 1.7.0 =
- Anade el widget de Elementor "Cartelera - Gran Teatro Pavon" en la categoria Cloudari: la cartelera por espacios con el diseno propio del Pavon.
- El selector de espacios pasa a ser un control segmentado con una pastilla que se desliza bajo el espacio activo y el numero de espectaculos de cada uno; en escritorio comparte fila con el buscador y las categorias.
- La cartelera de los espacios destacados (por defecto, Ambigu) se pinta dentro de una caja con cabecera.
- El widget lee el mismo endpoint que `[cloudari_billboard_venues]` (OneBox + eventos manuales) y respeta las redirecciones y categorias de Overrides de eventos.
- El diseno viene por defecto en el widget y no depende de la paleta del Perfil MAIN; colores, tipografias y textos del diseno (placeholders, boton, mensajes) se pueden editar desde el editor de Elementor.
- El shortcode `[cloudari_billboard_venues]` no cambia.

= 1.6.1 =
- Corrige la carga lenta del video en movil: el medio movil del primer cartel se quedaba sin prioridad, asi que en el telefono el medio visible era justo el que esperaba a descargarse.
- El video del primer cartel empieza a bufferear con el HTML en vez de esperar al JS.
- Sin medio movil propio, el archivo heredado ya no se emite dos veces.
- Avisa en el control de que heredar un video de escritorio implica descargarlo entero por datos moviles.

= 1.6.0 =
- Los iconos de las flechas y del boton de pausa pasan a SVG: simetricos por construccion y sin bordes rotados que los temas descuadren.
- Blinda los controles frente a temas y a Elementor: el hover ya no hereda el color de marca ni el borde del tema.
- El encuadre del cartel (posicion X/Y) se aplica al momento aunque el tema fuerce object-fit u object-position.
- El color de la curva se aplica sobre el trazado, no via `color`, para que no lo pise el tema.
- Elimina la opcion de invertir la curva.

= 1.5.0 =
- El Hero Carrusel admite video de la Mediateca, ademas de imagen, en escritorio y en movil.
- Cada cartel puede combinar tipos: por ejemplo video en escritorio e imagen en movil.
- Anade imagen de reserva del video, que se ve mientras carga y sustituye al video si se piden menos animaciones.
- Los videos van silenciados, en bucle y sin controles; solo se reproduce el del cartel visible y el resto ni se descarga.
- El boton de pausa aparece tambien cuando hay video aunque el carrusel no avance solo, y detiene los videos.

= 1.4.0 =
- Anade el widget de Elementor "Cloudari Hero Carrusel" en la categoria Cloudari.
- Permite editar por cartel: texto alternativo, imagen de escritorio, imagen movil y enlace de compra.
- Anade control de encuadre (posicion X/Y responsive) para reencuadrar carteles con texto incrustado sin recortarlo.
- Anade curva inferior configurable: color, profundidad, altura por dispositivo e inversion.
- Renderiza el markup en servidor, con la primera imagen priorizada para LCP.
- Cumple WCAG 2.1 AA: patron ARIA de carrusel, boton de pausa, foco visible y respeto a `prefers-reduced-motion`.

= 1.3.17 =
- Aisla el popup con clases y atributos exclusivos del evento OneBox 56934.
- Refuerza los estilos criticos con `!important` para impedir overrides del tema y Elementor.
- Normaliza botones, enlaces, SVG, tipografia y espaciado dentro del dialogo.

= 1.3.16 =
- Publica oficialmente el popup de Jorge Blass como shortcode opt-in `[cloudari_event_popup]`.
- Mantiene el popup desconectado de cualquier inyeccion automatica para no afectar a otras instalaciones.
- Incluye contador OneBox, cartel oficial, CTA de compra y ocultacion al terminar las funciones.

= 1.3.15 =
- Anade el popup destacado de Jorge Blass conectado a OneBox.
- Limita el popup a la portada mediante WordPress y una segunda comprobacion en el navegador.
- Convierte el popup en el shortcode opt-in `[cloudari_event_popup]`, sin inyeccion automatica.
- Oculta el popup cuando no quedan sesiones futuras o la API no esta disponible.
- Calcula los dias de show restantes por fechas distintas y avanza el contador a la siguiente sesion.
= 1.3.14 =
* Fix: las horas y fechas de los eventos en calendario, cartelera y cartelera por espacios se muestran siempre en horario de Espana (Europe/Madrid), sin depender de la zona horaria/IP del dispositivo del visitante.
* Antes, visitantes fuera de Espana (p. ej. Portugal) veian las horas desplazadas y algunos eventos cerca de medianoche caian en el dia equivocado.
* Fix: la invalidacion de cache (cartelera, cartelera por espacios y sesiones) pasa a un sistema de versionado en lugar de borrar transients por SQL. Ahora funciona tambien en instalaciones con object cache persistente (Redis/Memcached), donde antes la cache no se limpiaba al editar o borrar eventos.
* Seguridad: el client_secret de OneBox se guarda ahora cifrado (libsodium o AES-256-GCM) en lugar de en texto plano, y deja de mostrarse en el formulario de ajustes. Los secretos existentes se cifran automaticamente al actualizar. Opcional: define CLOUDARI_ONEBOX_ENC_KEY en wp-config.php para una clave de cifrado estable.

= 1.3.13 =
* Fix: borrar, mandar a papelera, restaurar o cambiar el estado de un evento manual limpia inmediatamente las caches de cartelera, cartelera por espacios y sesiones.
* La rutina de mantenimiento por version limpia caches al actualizar, para retirar manuales ya borrados antes de instalar este fix.
* Nueva clave de cache local de cartelera clasica para evitar que navegadores con datos antiguos sigan mostrando manuales eliminados.

= 1.3.12 =
* Downgrade funcional: se retira la seccion Hero semanal, su shortcode y sus assets.
* El plugin vuelve al alcance previo a `1.3.9`, manteniendo las mejoras publicadas hasta `1.3.8`.

= 1.3.8 =
* El campo `Espacio / venue` de eventos manuales pasa de texto libre a selector con los espacios detectados desde OneBox.
* El selector conserva valores manuales ya guardados aunque no aparezcan en la API, para evitar perdida accidental de datos.
* Documentacion actualizada para explicar el nuevo selector de venues manuales.

= 1.3.7 =
* Nuevo modo de evento manual `Ficha permanente` para espacios o servicios estables sin fecha de cierre.
* Los eventos manuales sin hora de inicio ya no se muestran como `00:00`; el frontend los marca como "Horario pendiente".
* Las respuestas REST publicas conservan `cloudari.mode`, `cloudari.permanent` y `cloudari.time_tba` para que los widgets puedan pintar estos estados.
* Guardar el Perfil MAIN o un evento manual limpia tambien las caches de sesiones por rango.
* Nueva clave de cache local de cartelera clasica para recoger la normalizacion de modos manuales.

= 1.3.6 =
* Fix de colores de categorias en eventos manuales: las categorias canonicas vuelven a respetar la identidad visual tradicional (`teatro`, `musica`, `musical`, `humor`, `talk`).
* Los colores personalizados de taxonomia manual ya no pisan las clases canonicas cuando el frontend reconoce la categoria.
* La cartelera clasica fuerza una nueva clave de cache local para evitar normalizaciones antiguas en navegador.
* Documentacion ampliada sobre slugs de venues, eventos manuales y endpoint `billboard-venues`.

= 1.3.5 =
* Nueva unificacion manual de espacios entre canales desde el Perfil MAIN para evitar venues duplicados en carteleras multicanal.
* La unificacion tambien soporta eventos manuales sin romper el fallback actual cuando no hay reglas configuradas.
* Metadatos de release alineados para despliegue a produccion.

= 1.3.4 =
* Nueva prioridad manual de espacios en la cartelera por venues desde el Perfil MAIN con orden drag and drop.
* Hardening de release: los logs internos del plugin solo se activan con `CLOUDARI_ONEBOX_DEBUG_LOG`.
* Metadatos de version y documentacion alineados para despliegue a produccion.

= 1.2.8 =
* Preparacion de release: versionado y metadatos alineados para `v1.2.8`.
* Fix del shortcode `[cloudari_event_countdown]` para reiniciar correctamente el contador cuando cambia la proxima sesion cacheada.
* Limpieza de frontend para release, con debug de cartelera desactivado en produccion.

= 1.2.4 =
* Nueva cartelera opcional por espacios con shortcodes `[cloudari_billboard_venues]` y `[cloudari_billboard_spaces]`.
* Nuevo endpoint interno `GET /wp-json/cloudari/v1/billboard-venues`.
* Agrupacion por venue usando `session.venue` como fuente principal y fallback a `event.venues[0]`.
* Integracion de eventos manuales en la cartelera por espacios.
* Nuevo campo opcional de `venue` para eventos manuales.
* Nueva documentacion y metadatos de release alineados para merge a `main`.

= 1.1 =
* Fix de autoupdates con plugin-update-checker.
* AJAX del calendario/contador con nonce y URL admin-ajax dinamica.
* Cache de sesiones por rango.

= 1.0 =
* Release inicial con multi-integracion, eventos manuales y overrides.

== Upgrade Notice ==
= 1.3.14 =
Los horarios de los eventos se fijan a la hora de Espana (Madrid) para todos los visitantes, corrigiendo el desfase que veian desde otras zonas horarias. Ademas se corrige la invalidacion de cache en sitios con object cache (Redis/Memcached) y el client_secret de OneBox pasa a guardarse cifrado.

= 1.3.13 =
Limpia caches al actualizar y sincroniza borrados de eventos manuales con todas las carteleras.

= 1.3.12 =
Se retira el Hero semanal introducido en `1.3.9`; usa esta version para volver al comportamiento previo.

= 1.3.8 =
El venue de eventos manuales ahora se elige desde un selector alimentado por OneBox, manteniendo valores antiguos guardados.

= 1.3.7 =
Anade fichas permanentes, horario pendiente para manuales sin hora y limpieza completa de caches de sesiones al guardar manuales o el Perfil MAIN.

= 1.3.6 =
Corrige los colores de categorias canonicas en eventos manuales y actualiza la documentacion de venues/slugs.

= 1.3.5 =
Nueva unificacion manual de espacios entre canales para carteleras multicanal sin romper eventos manuales.

= 1.3.4 =
Nueva prioridad manual de espacios y endurecimiento de logs para release de produccion.

= 1.2.8 =
Actualizacion de release con fix del countdown cacheado y limpieza del frontend para produccion.

= 1.2.4 =
Nueva cartelera opcional por espacios, soporte de venue manual y documentacion de release alineada.

= 1.1 =
Actualizacion interna: autoupdates, nonce AJAX y cache de sesiones.

= 1.0 =
Primera version estable.

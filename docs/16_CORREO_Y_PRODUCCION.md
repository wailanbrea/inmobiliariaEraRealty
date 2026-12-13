# 16 — Correo empresarial y producción de ERA Realty RD

Configuración de referencia del 12 de diciembre de 2026. Antes de intervenir, comparar con el estado actual de Cloudflare, Brevo, Gmail y Laravel. No guardar secretos, códigos de verificación ni copias de `.env` en el repositorio.

## Cómo usar el correo

El cliente lee el correo en su Gmail habitual. **`info@erarealtyrd.com` es una dirección de reenvío y un remitente verificado**, no un buzón independiente con contraseña propia.

| Operación | Recorrido |
|---|---|
| Recibir | Correo externo → `info@erarealtyrd.com` → Cloudflare Email Routing → `erarealtyrd@gmail.com` |
| Responder | Gmail → `info@erarealtyrd.com` como remitente → SMTP de Brevo → destinatario |
| Redactar | Gmail → Redactar → **De** → `ERA Realty RD <info@erarealtyrd.com>` |
| Formulario web | Laravel guarda el contacto → Brevo envía desde `no-reply@erarealtyrd.com` a `info@erarealtyrd.com` → Cloudflare reenvía a Gmail |

Gmail está configurado para responder desde la misma dirección a la que llegó el mensaje. En mensajes nuevos comprobar **De** antes de enviar. Para contestar a una consulta web, usar el correo o teléfono del interesado que figura en la solicitud: el aviso automático viene de `no-reply`, no del visitante.

## Dominio y DNS

Hostinger sigue siendo el registrador. Los servidores delegados son `bjorn.ns.cloudflare.com` y `jill.ns.cloudflare.com`. Administrar la zona `erarealtyrd.com` en Cloudflare. El cambio desde Titan afectó al dominio completo; no trasladó el historial de los buzones antiguos. Solo se configuró el alias `info`, sin captura global.

| Registro | Función y valor de referencia |
|---|---|
| `A @`, `CNAME www` | Origen Windows y alias al dominio raíz, ambos con proxy. Apache redirige `www` al dominio raíz por HTTPS. |
| `MX @` | `route1.mx.cloudflare.net`, `route2.mx.cloudflare.net` y `route3.mx.cloudflare.net`. Conservar las prioridades indicadas por Email Routing en esta zona. |
| `TXT @` SPF | `v=spf1 include:_spf.mx.cloudflare.net ~all`. Mantener un solo SPF por nombre. |
| `TXT cf2024-1._domainkey` | DKIM de Cloudflare. Conservarlo junto a los selectores de Brevo. |
| `TXT @` adicionales | Verificaciones de Google y de Brevo. Obtener los valores del panel correspondiente. |
| `CNAME brevo1._domainkey` | `b1.erarealtyrd-com.dkim.brevo.com`, solo DNS. |
| `CNAME brevo2._domainkey` | `b2.erarealtyrd-com.dkim.brevo.com`, solo DNS. |
| `TXT _dmarc` | `v=DMARC1; p=none; rua=mailto:rua@dmarc.brevo.com`. Recoge informes agregados; `p=none` es supervisión. |

No volver a publicar los MX de Titan junto a los de Cloudflare. Antes de modificar registros, exportar y verificar la zona, comprobar otros alias y preparar la reversión. Si cambia el proveedor, usar los valores actuales que este genere, no copiar los de otra cuenta.

## Configurar o recuperar el servicio

1. **Recepción.** En Cloudflare → Email Routing, verificar el destino Gmail con su titular. Revisar que la regla literal para `info` esté habilitada y que el estado sea `ready`. Consultar el registro de actividad ante un fallo.
2. **Autenticación.** En Brevo → Remitentes, dominios e IP → Dominios, verificar el código TXT, ambos DKIM y DMARC. En Remitentes comprobar `info@erarealtyrd.com` y `no-reply@erarealtyrd.com`. Ambos se registraron como **ERA Realty RD**.
3. **Credenciales.** En Brevo → SMTP y API → SMTP, usar el usuario SMTP que muestra la cuenta y una clave SMTP distinta para cada integración. La aplicación utiliza `ERA Realty - produccion`; Gmail utiliza `ERA Realty - Gmail info`. Son etiquetas, no contraseñas. El servidor es `smtp-relay.brevo.com`, puerto `587`, TLS mediante STARTTLS. No introducir la contraseña de Google ni una clave de la API HTTP.
4. **Gmail.** En Configuración → Ver todos los ajustes → Cuentas e importación → Enviar como, editar la identidad existente o añadirla si falta. Usar el alias `info`, el servidor anterior y la clave específica de Gmail. El titular completa la confirmación de Google. Recargar y verificar que ya no aparece «sin verificar». Seleccionar «Responder desde la misma dirección a la que se ha enviado el mensaje».
5. **Rotación.** Comprobar en Brevo la fecha de cada clave y la última actividad. Al crear las claves, Brevo indicaba caducidad tras 90 días de inactividad y se seleccionó un año para la de Gmail (12/12/2027). Renovar antes del vencimiento. Probar la nueva clave en su integración antes de retirar la anterior. No modificar las de otros proyectos de BSolutions.

## Laravel: configuración efectiva

En producción se configuró SMTP mediante variables privadas del servidor. El siguiente fragmento **omite** `MAIL_USERNAME` y `MAIL_PASSWORD`, que deben aprovisionarse de forma segura.

```dotenv
APP_URL=https://erarealtyrd.com
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_FROM_ADDRESS=no-reply@erarealtyrd.com
MAIL_FROM_NAME="ERA Realty RD"
```

El [servicio de configuración](../app/Modules/Settings/Services/MailConfigService.php) aplica los ajustes de `/admin/configuracion/correo` cuando existen `mail_host`, `mail_port` y `mail_from_address`. Si se completan esos campos, el panel puede sustituir incluso credenciales válidas del entorno. En la revisión, faltaba `mail_host` en el panel. El transporte anterior `log` registraba mensajes sin enviarlos.

El [controlador de contacto](../app/Modules/Pages/Controllers/Public/ContactController.php) recibe `/contactanos` y `/en/contact`. [LeadService](../app/Modules/Leads/Services/LeadService.php) guarda primero la consulta. Si no se marca como spam, intenta notificar a `contact_form_recipient_email` o, si está vacío, a `contact_email`. Ambos apuntaban a `info@erarealtyrd.com`. `mail_send_client_confirmation` estaba desactivado. La cola era `sync`; si se cambia, verificar el proceso que consume los trabajos.

El mensaje de éxito del formulario acredita que se registró la solicitud, no que Gmail la recibió. Si hay un incidente, revisar primero el panel de contactos. No reenviar mensajes históricos sin autorización.

## Pruebas y diagnóstico

| Comprobación | Evidencia y siguiente paso |
|---|---|
| Formulario | Pasaron las seis [pruebas locales](../tests/Feature/Public/ContactTest.php) con SQLite en memoria y correo simulado. Verifican validación, antispam y persistencia incluso ante fallos. |
| Aplicación → Brevo | El envío directo desde Laravel `ERA-1212-BR` apareció como «Entregado» en Brevo. Fue una prueba SMTP, no una publicación del formulario. |
| Cloudflare → Gmail | Se recibió la confirmación de Google y Gmail verificó el alias. Faltó correlacionar el mensaje `ERA-1212-BR` con su recepción final en Gmail. |
| Gmail → externo | Identidad habilitada por TLS en el puerto 587. Queda por confirmar la entrega en una cuenta externa y revisar `From`, DKIM y DMARC. |

Para una prueba completa autorizada, usar un identificador único, una cuenta externa distinta del destino y datos sintéticos. Enviar desde el formulario, esperar al menos tres segundos tras cargarlo y dejar vacío el campo trampa. Seguir el mismo mensaje en el panel de contactos, los eventos de Brevo, la actividad de Cloudflare y Gmail (incluido spam). Probar aparte el intercambio externo con `info`. Si falla, anotar el último salto verificado sin incluir datos del visitante.

## Infraestructura relacionada

- Laravel y MariaDB permanecen en el VPS Windows de BSolutions, proyecto `C:\xampp\htdocs\eraroyalty`. La administración se hace por Tailscale. El dominio anterior de pruebas es `erarealtyrd.bsolutions.dev`.
- El disco Laravel `public` conserva las rutas relativas y usa Cloudflare R2 (`erarealty-media`, `https://era-media.bsolutions.dev`) con `ERA_R2_ENABLED=true`. Las cargas temporales de Livewire permanecen locales. El inventario inicial verificó 1.522 imágenes por SHA-256 y conservó los originales. **Las nuevas cargas no se replican automáticamente al disco local**: reconciliarlas antes de revertir el disco.
- **Pendiente de infraestructura:** el origen Apache se preparó con un certificado temporal de 30 días. La zona se comprobó en SSL `Full`. Revisar el certificado instalado y su vencimiento; instalar un certificado válido para `erarealtyrd.com` y `www.erarealtyrd.com` antes de activar `Full (Strict)`. Validar ambos hosts y el resto de los sitios de Apache. El TLS del sitio es independiente del SMTP.

Referencias: [Correo y WhatsApp](06_EMAIL_AND_WHATSAPP.md) · [Despliegue](09_DEPLOYMENT.md) · [Cloudflare Email Routing](https://developers.cloudflare.com/email-service/get-started/route-emails/) · [SMTP de Brevo](https://app.brevo.com/settings/keys/smtp) · [Enviar como en Gmail](https://support.google.com/mail/answer/22370?hl=es).

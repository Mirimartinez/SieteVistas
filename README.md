# Siete Vistas — sietevistas.com

Sitio estático de una página, servido con Apache en Ferozo (DonWeb). El HTML viene prerenderizado: no hay framework en el cliente, solo un JS de ~5 KB que maneja menú, tarjetas que giran, formulario y video del hero.

## Estructura

```
index.html              página principal (HTML ya compilado, editar con cuidado)
404.html                página de error propia
.htaccess               redirects, caché, compresión y headers de seguridad
robots.txt              indexación + referencia al sitemap
sitemap.xml
site.webmanifest        iconos y color para cuando se guarda en el celular
favicon.png             256x256 (fallback)
favicon-32.png          pestaña del navegador
apple-touch-icon.png    icono en iOS
assets/
  index-*.css           estilos (el nombre cambia cuando cambia el contenido)
  index-*.js            comportamiento
fonts/                  tipografías autoalojadas (Sora, Source Sans 3, Instrument Serif)
media/                  imágenes optimizadas (AVIF + WebP) y videos
contact.php             procesa el formulario por SMTP con PHPMailer
vendor/phpmailer/       librería de envío
PRIVATE/                plantilla de configuración SMTP (sin credenciales)
```

## Deploy

### Automático (GitHub Actions)

`.github/workflows/deploy.yml` sube el sitio por FTP cada vez que se lanza. Para activarlo:

1. GitHub → Settings → Secrets and variables → Actions → **New repository secret**:
   - `FTP_SERVER` = `ftp.sietevistas.com`
   - `FTP_USERNAME` = usuario FTP de Ferozo
   - `FTP_PASSWORD` = contraseña FTP de Ferozo
2. Pestaña **Actions** → "Deploy a DonWeb" → **Run workflow**.
3. Si funciona, descomentar el bloque `push:` del workflow para que cada push a `main` deploye solo.

El action sincroniza: sube lo nuevo, actualiza lo cambiado y **borra del servidor lo que ya no está en el repo**. Eso es lo que limpia los archivos viejos. Si el hosting rechaza FTPS, cambiar `protocol: ftps` por `protocol: ftp`.

### Manual

1. Borrar en `public_html`: `/__manus__/`, `/api/`, `/manus-routes.json`, `/SieteVistas-DonWeb-Ferozo.zip` y los assets viejos (`index-C2AxOQH3.js`, `index-BCly50KC.css`).
2. Subir todo el contenido del repo a `public_html`, **menos** `PRIVATE/`, `README.md`, `.gitignore` y `.github/`.
3. El archivo de configuración SMTP va **un nivel arriba** de `public_html`:
   `../private/sietevistas-smtp.php` (copiar desde `PRIVATE/sietevistas-smtp.example.php`).
4. `.htaccess` necesita que `AllowOverride` esté habilitado (en Ferozo lo está por defecto).
5. Si algún cambio no se ve, es el HTML en caché del navegador: los assets tienen hash en el nombre y se actualizan solos, el HTML no.

## Convención de assets

Los archivos de `assets/` y las imágenes con `-NNNw` en el nombre llevan hash o ancho en el nombre, y el `.htaccess` los cachea 1 año. **Si cambiás el contenido de un archivo cacheado, cambiá también su nombre** (o regenerá el hash) y actualizá la referencia en `index.html`. Si no, los visitantes que ya lo tienen en caché van a seguir viendo la versión vieja.

## Imágenes

Cada imagen tiene tres versiones: el original (fuente), AVIF y WebP en dos anchos. El HTML usa `<picture>` con `srcset`, así el navegador baja la más chica que necesita.

| Archivo | Tamaño | Uso |
|---|---|---|
| `card-<herramienta>-364w` / `-728w` | 364x498 / 728x996 | fotos de las tarjetas |
| `cta-club-background-824w` / `-1440w` | 824x382 / 1440x667 | fondo del bloque CTA |
| `contact-824w` / `-1600w` | 824x464 / 1600x900 | banner antes del formulario |
| `sietevistas-logo-light-310w` / `dark-310w` | 310x37 | logo (cambia según el fondo) |
| `og-image.jpg` | 1200x630 | imagen que aparece al compartir el link |

Para regenerarlas con otra foto: reemplazá el original y volvé a exportar AVIF + WebP con el ancho que corresponde (calidad AVIF 52 / WebP 76).

## Medición

```bash
npx lighthouse https://sietevistas.com \
  --form-factor=mobile --screenEmulation.mobile=true \
  --only-categories=performance,accessibility,best-practices,seo \
  --output=html --output-path=./reporte.html
```

Una sola corrida no alcanza: medir 3 veces y mirar la mediana. Si el score cae de golpe, casi siempre es el tiempo de respuesta del hosting, no el código.

## Pendientes conocidos

- **CDN**: el TTFB del hosting oscila entre 360 y 940 ms. Poner Cloudflare adelante (gratis) lo baja a ~50 ms y estabiliza el score.
- **Video del hero**: `hero.mp4` pesa 2,3 MB y se carga después del `load`; en mobile, `hero-mobile.mp4` (754 KB) se carga recién en la primera interacción. Si querés bajarlo más, acortá el loop a 10-12 s.
- **Páginas por servicio** (`/diseno-web`, `/recorridos-360`, `/nfc`): hoy todo el posicionamiento depende de una sola URL.
- **`LocalBusiness`**: cuando haya dirección publicable, reemplazar `ProfessionalService` en el JSON-LD de `index.html` para aparecer en el mapa.

# SIGCCU

Aplicación web para la gestión de congresos académicos en el contexto de la Universidad Autónoma de Nayarit. Centraliza solicitudes de congresos, revisión administrativa, evaluación de propuestas, actividades, inscripciones y documentos de participación.

## Tecnologías

- PHP 8.2 o superior compatible con las dependencias instaladas.
- Laravel 12.
- Blade para las vistas.
- Tabler para los componentes de interfaz.
- Alpine.js para la interacción en el navegador.
- Tom Select para los selectores.
- Tailwind CSS 4 y Vite 7 para los recursos del frontend.
- PHPUnit 11 para las pruebas automatizadas.

## Funcionalidades

- Registro e inicio de sesión de usuarios.
- Perfiles de administrador, docente, alumno y externo.
- Edición de datos personales y académicos.
- Solicitud de congresos por docentes, con documentos PDF y programas participantes.
- Revisión administrativa y emisión de dictámenes.
- Asignación de evaluadores y aceptación de las asignaciones.
- Revisión de resúmenes y propuestas extensas, con comentarios y estados de evaluación.
- Creación de conferencias y talleres para congresos aceptados.
- Consulta e inscripción a congresos según la carrera del usuario.
- Validación del periodo de inscripción, cupo y mínimos de actividades.
- Postulación y aceptación de integrantes del staff organizador.
- Descarga de constancias PDF para usuarios inscritos con asistencia activa.
- Descarga de bitácoras en formato XML Spreadsheet compatible con Excel.

Los permisos dependen del rol. Actualmente, las rutas de inscripción a congresos están habilitadas para alumnos y docentes.

## Requisitos del entorno

- PHP con las extensiones requeridas por Laravel y Composer.
- Composer.
- Node.js compatible con Vite 7 y npm.
- MySQL para la configuración de instalación descrita abajo.
- Extensión PDO MySQL para conectar con MySQL.
- Extensiones PDO SQLite y SQLite3 para ejecutar las pruebas en memoria.
- Permisos de escritura en storage/ y bootstrap/cache/.

El proyecto puede ejecutarse en un entorno local como Laragon. Comprueba que la terminal utilice una versión compatible de PHP mediante php -v.

## Instalación local

Los siguientes pasos están pensados para una instalación nueva. Si ya existe una base de datos con información, respáldala y revisa las migraciones antes de ejecutarlas.

### 1. Obtener el proyecto

Clona el repositorio o copia sus archivos y abre una terminal en la carpeta raíz, donde se encuentra artisan.

### 2. Instalar dependencias

```bash
composer install
npm install
```

### 3. Crear la configuración local

Copia .env.example como .env.

En PowerShell:

```powershell
Copy-Item .env.example .env
```

En Linux o macOS:

```bash
cp .env.example .env
```

Edita .env y adapta estos valores a tu entorno:

```dotenv
APP_NAME=SIGCCU
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=es
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sigccu
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_contrasena
```

El archivo .env.example utiliza SQLite inicialmente; cambia DB_CONNECTION y configura los valores anteriores si usarás MySQL. Crea una base de datos vacía con el nombre indicado en DB_DATABASE.

El archivo .env contiene configuración privada y no debe publicarse en el repositorio.

### 4. Generar la clave y preparar las tablas

```bash
php artisan key:generate
php artisan migrate
```

Las migraciones incluyen las tablas del dominio y las tablas de infraestructura de Laravel. Para una instalación nueva, utiliza las migraciones como punto de partida; los archivos SQL del repositorio son recursos adicionales y no es necesario importarlos además de ejecutar estos pasos.

### 5. Cargar datos de demostración (opcional)

Solo para una base local destinada a pruebas:

```bash
php artisan db:seed
```

Los seeders cargan carreras, usuarios, congresos, sedes, actividades, inscripciones, asistencias y otros registros de ejemplo. Algunos actualizan registros existentes por su identificador; no deben ejecutarse indiscriminadamente sobre datos reales.

Ejemplos de cuentas creadas por UsuariosSeeder:

| Rol | Correo | Contraseña de demostración |
| --- | --- | --- |
| Administrador | admin@congresos.test | password |
| Docente | roberto.sanchez@docentes.test | password |
| Alumno | maria.lopez@alumnos.test | password |

Estas cuentas pertenecen a los datos de demostración y no deben utilizarse en producción.

### 6. Iniciar la aplicación

En una terminal:

```bash
php artisan serve
```

En otra terminal:

```bash
npm run dev
```

Abre http://localhost:8000. Si se utiliza un dominio local de Laragon, su raíz pública debe apuntar a public/ y APP_URL debe coincidir con la dirección configurada.

Para generar los recursos de producción:

```bash
npm run build
```

## Pruebas

```bash
php artisan test
```

phpunit.xml configura SQLite en memoria para las pruebas. El PHP de la terminal debe tener habilitado el driver correspondiente.

En la revisión del 9 de noviembre de 2026, la compilación del frontend terminó correctamente y la suite obtuvo 39 pruebas aprobadas de 40. La prueba restante detectó una diferencia en las comillas del nombre de archivo de la cabecera Content-Disposition de un PDF. Este resultado corresponde a esa revisión y debe verificarse nuevamente después de realizar cambios.

## Estructura del proyecto

```text
app/
  Http/Controllers/     Controladores de autenticación y del dominio
  Http/Middleware/      Restricciones de acceso por rol
  Models/               Modelos y relaciones de datos
  Services/             Generación de constancias y bitácoras
bootstrap/              Arranque y configuración de middleware
config/                 Configuración de Laravel
database/
  migrations/           Evolución del esquema de datos
  seeders/              Catálogos y datos de demostración
docs/                   Requisitos, diagramas y análisis técnico
public/                 Punto de entrada web y recursos públicos
resources/
  css/                  Estilos
  js/                   JavaScript y dependencias del frontend
  views/                Vistas Blade y componentes
routes/                 Rutas web y comandos
storage/                Archivos privados, caché y registros
tests/                  Pruebas automatizadas
```

## Flujo principal

1. El usuario se registra y selecciona su carrera.
2. Un docente solicita un congreso y adjunta la solicitud y el resumen académico.
3. Administración revisa los documentos, emite un dictamen y asigna un evaluador.
4. El evaluador acepta la asignación, revisa la propuesta y envía comentarios.
5. El autor presenta la propuesta extensa cuando el estado lo permite.
6. El solicitante habilita conferencias y talleres para el congreso aceptado.
7. Alumnos y docentes se inscriben a congresos compatibles con su carrera y seleccionan actividades.
8. Los participantes con inscripción y asistencia activa pueden descargar su constancia.

## Consideraciones de desarrollo

- La autenticación utiliza el modelo Usuario y la tabla usuarios, con las columnas correo_electronico y contrasena.
- El catálogo académico utiliza la tabla Carrera y la relación Carrera_id.
- Varias tablas emplean claves primarias compuestas; revisa sus modelos antes de modificar operaciones de persistencia.
- Los PDF de solicitudes y propuestas se almacenan en el disco local privado; su acceso se controla mediante rutas autenticadas.
- Crea nuevas migraciones para evolucionar bases de datos ya instaladas.
- Algunas tablas y columnas contienen mayúsculas; conserva los nombres al trasladar el proyecto entre entornos.

## Funciones pendientes y límites actuales

- La recuperación de contraseña tiene una pantalla, pero no un flujo backend completo.
- El método para cambiar la contraseña todavía no está conectado a una ruta.
- El panel general /dashboard contiene una vista provisional.
- La aceptación de una propuesta extensa también puede actualizar el dictamen del congreso; esta regla debe considerarse al modificar el proceso de revisión.
- El orden entre postulación al staff e inscripción a actividades requiere revisión.

El diagnóstico y el mapa de archivos para futuros cambios están en docs/analisis-tecnico.md.

## Solución de problemas locales

- Si php no se reconoce, agrega la versión de PHP utilizada al PATH o ejecuta el binario mediante su ruta completa.
- Si PowerShell bloquea npm.ps1, utiliza npm.cmd install, npm.cmd run dev o npm.cmd run build.
- Si las pruebas muestran "could not find driver" para SQLite, habilita PDO SQLite en el PHP que ejecuta la terminal.
- Si cambias .env y la aplicación conserva valores anteriores, ejecuta php artisan config:clear.
- Si faltan los recursos de Vite, inicia npm run dev o ejecuta npm run build.

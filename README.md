Find files matching `**`

Find files matching `*.md`

Find files matching `config/**/*.php`

Ran terminal command: Get-ChildItem -Recurse -File | Select-Object -ExpandProperty FullName | Where-Object { $_ -notmatch '\\vendor\\|\\node_modules\\|\\.git\\' } | Sort-Object

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\README.md"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\config\\config.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\config\\autoload.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\persistencia\\conexiondb.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\factory\\serviciofactory.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\factory\\usuariofactory.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\persistencia\\bd\\estructura.sql"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\logica\\modelos\\usuario.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\logica\\modelos\\rol.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\logica\\modelos\\permiso.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\logica\\modelos\\paciente.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\logica\\modelos\\profesional.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\logica\\modelos\\administrador.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\logica\\servicios\\autenticacionservicio.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\logica\\servicios\\usuarioservicio.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\persistencia\\usuariorepositorio.php"
}

Ran terminal command: Get-ChildItem -Path .\persistencia -Filter *.php -Recurse | ForEach-Object { $content = Get-Content $_.FullName -Raw; $matches = [regex]::Matches($content, '(?i)\b(FROM|INTO|UPDATE|JOIN|TABLE)\s+([a-z_]+)'); foreach($m in $matches){ $m.Groups[2].Value.ToLower() } } | Sort-Object -Unique

Ran terminal command: Get-ChildItem -Path .\logica\interfaces,.\persistencia\interfaces -Filter *.php | ForEach-Object { "---$($_.FullName)---"; Get-Content $_.FullName }

Ran terminal command: Get-ChildItem -Path .\logica\servicios -Filter *.php | ForEach-Object { "---$($_.Name)---"; Select-String -Path $_.FullName -Pattern '^\s*(public|private|protected|class|interface|function)\s' | ForEach-Object { $_.Line.TrimEnd() } }

Ran terminal command: Get-ChildItem -Path .\persistencia -Filter *.php -File | ForEach-Object { "---$($_.Name)---"; Select-String -Path $_.FullName -Pattern '^\s*(public|private|protected|class|function)\s' | ForEach-Object { $_.Line.TrimEnd() } }

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\public\\index.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\public\\login.php"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\public\\views\\private_views\\requiere_login.php"
}

Ran terminal command: Get-ChildItem -Path .\logica\modelos -Filter *.php | ForEach-Object { "---$($_.Name)---"; Select-String -Path $_.FullName -Pattern '^\s*(class|abstract class|const|private \$|public function __construct|public function get|public function set|public static)' | ForEach-Object { $_.Line.TrimEnd() } }

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\persistencia\\bd\\vistas.sql"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\persistencia\\bd\\datos.sql"
}

Read 
Completed with input: {
  "path": "c:\\xampp\\htdocs\\KineDatesApp\\public\\menu.php"
}

Ran terminal command: Select-String -Path .\persistencia\*.php -Pattern 'estado_turno|estado_tratamiento|tratamiento|sesion' -SimpleMatch | Select-Object -ExpandProperty Line | ForEach-Object { $_.Trim() } | Select-Object -Unique

## Descripción general del sistema

**KineDates** es una aplicación web en PHP para la gestión de una clínica/kinesiología, orientada a la administración de usuarios, profesionales, especialidades, disponibilidad horaria y turnos. El sistema contempla tres roles con permisos diferenciados:

- **Paciente**: consulta profesionales/especialidades, consulta disponibilidad, reserva, consulta, cancela y reprograma sus turnos, y consulta su historial.
- **Profesional**: gestiona su disponibilidad, consulta su agenda, cancela/reprograma turnos, actualiza estado de turnos y tiene permisos previstos para tratamientos/sesiones/historial.
- **Administrador**: gestiona usuarios, profesionales y especialidades, y consulta turnos/historial según permisos.

La aplicación usa PHP con PDO sobre MariaDB/MySQL, sesiones PHP para autenticación, HTML/CSS en la capa pública, y una organización por capas con namespaces, interfaces, autoload y patrones Factory/Singleton.

Fuentes principales: `README.md`, `config/config.php`, `config/autoload.php`, `public/menu.php`.

## Módulos implementados

### 1. Configuración y arranque
- **Configuración**: zona horaria `America/Montevideo` en `config/config.php`.
- **Autoload**: registra un autoloader PSR-4-like para el namespace `KineDates\`, mapeando namespaces a rutas en minúsculas dentro del proyecto (`config/autoload.php`).
- **Entrada web**: `public/index.php` redirige a `menu.php`; `menu.php` redirige a login si no hay sesión.

### 2. Módulo de usuarios y autenticación
- **Registro de paciente**: `public/registro.php`, `AutenticacionServicio::registrarPaciente`.
- **Inicio/cierre de sesión**: `public/login.php`, `public/logout.php`, `logica/servicios/autenticacionservicio.php`.
- **Control de acceso**: `public/views/private_views/requiere_login.php` obtiene el usuario actual, protege vistas, maneja mensajes flash de sesión y provee helpers `h()`, `redirigir()`, `redirigir_error()`, `campo_csrf()`, `verificar_csrf()`.
- **Gestión de perfil/usuarios**: `public/views/perfil.php`, `public/views/usuarios.php`, `logica/servicios/usuarioservicio.php`.
- **Reglas**: validación de datos en entidades, política de contraseña (`PoliticaContrasena`), hash con `password_hash`/`password_verify`, correo único, permisos por rol, cuenta activa.

### 3. Módulo de profesionales y especialidades
- **Especialidades**: ABM lógico/admin y consulta en `logica/servicios/especialidadservicio.php`, `persistencia/especialidadrepositorio.php`, vistas `public/views/especialidades.php` y `public/views/especialidades_admin.php`.
- **Profesionales**: registro/modificación/listado/búsqueda en `logica/servicios/profesionalservicio.php`, `persistencia/profesionalrepositorio.php`, vistas `public/views/profesionales.php` y `public/views/profesionales_admin.php`.
- **Reglas**: matrícula/correo únicos, especialidades existentes, asignación profesional-especialidad.

### 4. Módulo de agenda y disponibilidad
- **Disponibilidad**: registrar/modificar/eliminar/listar bloques de disponibilidad en `logica/servicios/disponibilidadservicio.php`, `persistencia/disponibilidadrepositorio.php`.
- **Vistas**: `public/views/disponibilidad.php`, `public/views/disponibilidad_ver.php`, `public/views/agenda.php`.
- **Reglas**: solo profesional activo gestiona su disponibilidad; control de superposición; no permite cambios/eliminaciones incompatibles con turnos activos futuros.

### 5. Módulo de turnos
- **Servicio/repositorio**: `logica/servicios/turnoservicio.php`, `persistencia/turnorepositorio.php`.
- **Vistas/acciones**: `public/views/reservar_turno.php`, `public/views/reprogramar_turno.php`, `public/views/turno_accion.php`, `public/views/turnos.php`, `public/views/historial.php`, `public/views/private_views/tabla_turnos.php`.
- **Funcionalidad**: reservar, calcular horarios libres, listar turnos por alcance (paciente/profesional/admin), cancelar, reprogramar, confirmar, marcar realizado/ausente, registrar historial de cambios.
- **Reglas**: validación de permisos y alcance, turno activo, horario disponible/futuro, transacción para turno+historial.

### 6. Modelo de dominio para tratamientos/sesiones (parcial en código)
- Existen modelos y tablas para tratamiento/sesión/estado de tratamiento: `logica/modelos/tratamiento.php`, `logica/modelos/sesion.php`, `logica/modelos/estado_tratamiento.php`, y definiciones SQL en `persistencia/bd/estructura.sql`.
- No se observan repositorios/servicios/vistas PHP dedicados a tratamientos y sesiones en la estructura actual; el módulo aparece definido a nivel de datos/modelo, no como flujo CRUD completo implementado en persistencia/presentación.

## Tablas utilizadas desde PHP

Detección basada en consultas SQL en la capa `persistencia` (repositorios PHP). 

| Tabla | Uso desde PHP | Archivos principales |
|---|---|---|
| `usuario` | Alta, búsqueda, listado, actualización, validación de correo; base de identidad de todos los roles. | `persistencia/usuariorepositorio.php` |
| `paciente` | Inserción del rol paciente; resolución de rol por JOIN. | `persistencia/usuariorepositorio.php` |
| `profesional` | Inserción/actualización de datos de profesional; resolución de rol; consultas de profesionales activos. | `persistencia/usuariorepositorio.php`, `persistencia/profesionalrepositorio.php` |
| `administrador` | Inserción del rol administrador; resolución de rol por JOIN. | `persistencia/usuariorepositorio.php` |
| `telefono` | Carga, inserción, sincronización y borrado de teléfonos de usuario. | `persistencia/usuariorepositorio.php` |
| `especialidad` | CRUD lógico/lectura de especialidades; carga de especialidades de profesional. | `persistencia/especialidadrepositorio.php`, `persistencia/usuariorepositorio.php` |
| `profesional_especialidad` | Asignación N:N entre profesional y especialidad; filtros/listados por especialidad. | `persistencia/usuariorepositorio.php`, `persistencia/profesionalrepositorio.php` |
| `disponibilidad` | Alta, consulta, listado por profesional, actualización y eliminación de disponibilidad. | `persistencia/disponibilidadrepositorio.php` |
| `turno` | Alta, consulta, actualización, control de solapamiento activo, horarios ocupados, listados detallados. | `persistencia/turnorepositorio.php` |
| `historial_turno` | Registro y consulta de auditoría/cambios de turnos. | `persistencia/turnorepositorio.php` |

**Tablas definidas en SQL pero sin uso directo observado en repositorios PHP actuales**: `estado_turno`, `estado_tratamiento`, `tratamiento`, `sesion`. También existe la vista `v_agenda_turnos` en `persistencia/bd/vistas.sql`; no se observó consumo directo desde PHP.

## Arquitectura seleccionada y justificación

### Arquitectura
El proyecto sigue una **arquitectura en capas** con separación de responsabilidades:

- **Presentación / UI web**: `public`. Páginas PHP, formularios, vistas, CSS y control de sesión/CSRF para interacción con el usuario.
- **Lógica de negocio**: `logica`. Servicios, validaciones de negocio, permisos, políticas, modelos de dominio e interfaces de servicio.
- **Persistencia / acceso a datos**: `persistencia`. Repositorios PDO, interfaces de repositorio, conexión DB y excepciones de persistencia.
- **Composición / creación de objetos**: `factory`. Factories para crear servicios y usuarios concretos.
- **Configuración**: `config`. Autoload y configuración general.

### Justificación
- **Separación de responsabilidades**: las vistas no construyen SQL ni conocen detalles PDO; los repositorios no contienen reglas de autorización de UI; los servicios concentran reglas de negocio.
- **Bajo acoplamiento por contratos**: servicios dependen de interfaces de repositorio (`IUsuarioRepositorio`, etc.) y las vistas consumen servicios por interfaces/factory, facilitando pruebas y cambios de implementación.
- **Centralización de reglas de negocio**: permisos, validaciones cruzadas, unicidad, estados de turno y transacciones se aplican en servicios/repositorios adecuados.
- **Reutilización y consistencia**: `ConexionDB` evita múltiples conexiones; `ServicioFactory` centraliza el armado de dependencias; `UsuarioFactory` centraliza la creación polimórfica de usuarios.
- **Seguridad básica**: contraseñas hasheadas, consultas preparadas PDO, manejo de errores con log interno y mensajes genéricos al usuario, protección CSRF en vistas privadas.

## Clases principales

### Configuración / infraestructura
- `config/autoload.php`: autoload del namespace `KineDates\`.
- `persistencia/conexiondb.php`: `ConexionDB`, Singleton PDO.
- `persistencia/excepciones/persistenciaexception.php`: excepción técnica de persistencia.
- `logica/excepciones/validacionexception.php`: excepción de validación/reglas de negocio.

### Factories
- `factory/serviciofactory.php`: `ServicioFactory`.
- `factory/usuariofactory.php`: `UsuarioFactory`.

### Modelos de dominio
- **Usuarios y roles**: `logica/modelos/usuario.php`, `paciente.php`, `profesional.php`, `administrador.php`, `rol.php`, `permiso.php`, `telefono.php`.
- **Especialidad/disponibilidad**: `especialidad.php`, `disponibilidad.php`.
- **Turnos**: `turno.php`, `estadoturno.php`, `accionhistorial.php`, `historialturno.php`.
- **Tratamientos/sesiones**: `tratamiento.php`, `sesion.php`, `estado_tratamiento.php`.

### Interfaces
- **Servicios**: `logica/interfaces` — `IAutenticacionServicio`, `IUsuarioServicio`, `IEspecialidadServicio`, `IProfesionalServicio`, `IDisponibilidadServicio`, `ITurnoServicio`.
- **Repositorios**: `persistencia/interfaces` — `IUsuarioRepositorio`, `IEspecialidadRepositorio`, `IProfesionalRepositorio`, `IDisponibilidadRepositorio`, `ITurnoRepositorio`.

### Servicios
- `AutenticacionServicio`: registro, login, usuario actual, logout.
- `UsuarioServicio`: gestión de usuarios/perfil/teléfonos/activación.
- `EspecialidadServicio`: gestión de especialidades.
- `ProfesionalServicio`: gestión de profesionales.
- `DisponibilidadServicio`: gestión de disponibilidad.
- `TurnoServicio`: reserva, agenda, historial, cambios de estado y reprogramación.
- `PoliticaContrasena`: validación de política de contraseña.

### Repositorios
- `UsuarioRepositorio`: persistencia de usuarios, roles, teléfonos y especialidades de profesional.
- `EspecialidadRepositorio`: persistencia de especialidades.
- `ProfesionalRepositorio`: consultas específicas de profesionales.
- `DisponibilidadRepositorio`: persistencia de disponibilidad.
- `TurnoRepositorio`: persistencia de turnos e historial, consultas de ocupación y transacciones.

## Explicación de dónde se implementaron Singleton y Factory

### Singleton
- **Dónde**: `persistencia/conexiondb.php`, clase `ConexionDB`.
- **Cómo se implementa**:
  - Propiedad estática privada `$instancia`.
  - Constructor `private function __construct()` que crea la conexión PDO.
  - Método estático `public static function getInstance(): ConexionDB` que crea la instancia solo la primera vez y la reutiliza.
  - `getConexion()` devuelve el objeto `PDO`.
- **Por qué**: garantiza una única conexión PDO compartida en toda la aplicación, evita crear conexiones redundantes y centraliza la configuración de PDO (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES=false`).
- **Uso**: `ServicioFactory` obtiene la conexión con `ConexionDB::getInstance()->getConexion()` y la inyecta en los repositorios.

### Factory
- **Factory de servicios**: `factory/serviciofactory.php`, clase `ServicioFactory`.
  - **Cómo se implementa**: método `crearServicio(string $tipo)` con `switch` para crear el servicio solicitado; métodos específicos como `crearAutenticacionServicio()`, `crearTurnoServicio()`, etc.; devuelve tipos por interfaz (`IAutenticacionServicio`, `ITurnoServicio`, ...).
  - **Qué encapsula**: armado de dependencias (conexión Singleton + repositorios concretos + servicio concreto). Las vistas/controladores llaman a la factory y no conocen PDO ni detalles de construcción.
  - **Uso típico**: `public/login.php` y `public/views/private_views/requiere_login.php` usan `ServicioFactory::crearAutenticacionServicio()`.

- **Factory de usuarios**: `factory/usuariofactory.php`, clase `UsuarioFactory`.
  - **Cómo se implementa**: método estático `crearUsuario(string $tipo, array $datos): Usuario` que, según `Rol`, instancia `Paciente`, `Profesional` o `Administrador`.
  - **Por qué**: centraliza la creación polimórfica de usuarios; el código cliente trabaja con la abstracción `Usuario` sin acoplarse a clases concretas.
  - **Uso**: `AutenticacionServicio` la usa al registrar pacientes; `UsuarioRepositorio::armarUsuario()` la usa al reconstruir usuarios desde la base de datos.

## Instrucciones básicas para ejecutar la aplicación

### 1. Requisitos
- **XAMPP** (Apache + MariaDB/MySQL) o entorno equivalente con PHP.
- **PHP** compatible con el código del proyecto (usa namespaces, typed properties, PDO; recomendado PHP 7.4+ / 8.x).
- **MariaDB/MySQL** con soporte `utf8mb4`.
- Extensión **PDO MySQL** habilitada en PHP.

### 2. Ubicación del proyecto
- Colocar el proyecto en el directorio web de XAMPP, por ejemplo: `C:\xampp\htdocs\KineDatesApp`.
- El punto de entrada público es `public/index.php`.

### 3. Crear base de datos y datos
Ejecutar los scripts SQL en MariaDB/MySQL, en este orden recomendado:

1. `persistencia/bd/estructura.sql`: crea base `kinedates` y tablas.
2. `persistencia/bd/usuarios.sql`: crea usuario de BD para la app (revisar/ajustar credenciales según entorno).
3. `persistencia/bd/datos.sql`: carga datos iniciales/prueba.
4. Opcional: `persistencia/bd/vistas.sql`, `consultas.sql`, `pruebaspermisos.sql` para soporte/pruebas.

> Importante: `persistencia/conexiondb.php` usa `host=localhost`, `dbname=kinedates`, usuario `app_user` y clave `CAMBIAR_app_123`. Deben coincidir con lo configurado en `usuarios.sql`/el servidor local.

### 4. Configurar la conexión
- Verificar/ajustar credenciales en `persistencia/conexiondb.php`.
- No usar `root` para la app; usar el usuario de aplicación previsto por el script SQL.

### 5. Iniciar servicios y abrir la app
1. Iniciar **Apache** y **MySQL/MariaDB** desde XAMPP.
2. Abrir en el navegador: `http://localhost/KineDatesApp/public/`.
3. La app redirige al menú/login. Desde allí se puede registrar un paciente o iniciar sesión con datos cargados por SQL.

### 6. Verificación rápida
- Probar registro e inicio de sesión.
- Verificar que el menú muestre opciones según el rol.
- Revisar `app.log` o el log de PHP/Apache ante errores; la app registra detalles técnicos con `error_log` y muestra mensajes genéricos al usuario.
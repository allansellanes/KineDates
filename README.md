# KineDates

Proyecto de fin de segundo semestre (PHP 1 y Base de Datos MySQL)



\## Objetivo



Desarrollar una aplicación web que permita gestionar usuarios, profesionales, especialidades, disponibilidad horaria, reservas de turnos, tratamientos y sesiones de atención.



El sistema contará con tres roles:

\- \*\*Paciente:\*\* consulta profesionales y especialidades, reserva y gestiona sus turnos, y consulta su historial.

\- \*\*Profesional:\*\* gestiona su disponibilidad y agenda, administra los turnos de su agenda y registra tratamientos y sesiones.

\- \*\*Administrador:\*\* gestiona usuarios, profesionales, especialidades y turnos según sus permisos.



\## Tecnologías



\- PHP

\- MariaDB

\- PDO

\- HTML y CSS

\- Git y GitHub



\## Arquitectura



El proyecto utilizará una arquitectura en capas para separar responsabilidades:



\- `presentacion/`: páginas, formularios y listados.

\- `logica/`: servicios, reglas de negocio e interfaces de servicios.

\- `persistencia/`: repositorios, interfaces de repositorios y conexión a la base de datos.

\- `config/`: configuración y autoload.

\- `public/`: recursos estáticos, como CSS, JavaScript e imágenes.



Se utilizarán namespaces, interfaces, una Factory y autoload para organizar y desacoplar los componentes.



\## Estado actual



\- \[x] Verificar el funcionamiento de PHP y MariaDB.

\- \[x] Crear la estructura inicial de carpetas.

\- \[x] Crear el script SQL con las 14 tablas.

\- \[x] Probar una conexión PDO y ejecutar una consulta de prueba.

\- \[x] Crear el repositorio privado en GitHub y configurar Git.

\- \[ ] Implementar `persistencia/Database.php` para centralizar la conexión PDO.



\## Próximos pasos



\### 1. Conexión y arquitectura

\- \[ ] Implementar la clase `Database` con PDO.

\- \[ ] Integrar la conexión con la configuración y el autoload.

\- \[ ] Probar la conexión a través de `Database.php`.



\### 2. Estudiar interfaces y Factory

\- \[ ] Repasar la teoría de interfaces.

\- \[ ] Estudiar el patrón Factory visto en clase.

\- \[ ] Comprender cómo se construyen y conectan las dependencias.



\### 3. Primer módulo completo: Usuarios

\- \[ ] Crear la clase abstracta `Usuario`.

\- \[ ] Crear las subclases `Paciente`, `Profesional` y `Administrador`.

\- \[ ] Implementar `IUsuarioRepository` y `UsuarioRepository`.

\- \[ ] Implementar `IUsuarioService` y `UsuarioService`.

\- \[ ] Implementar la Factory para construir el servicio de usuarios.

\- \[ ] Crear `registro.php` y `login.php` en la capa de presentación.

\- \[ ] Implementar las validaciones y excepciones personalizadas.

\- \[ ] Guardar contraseñas con `password\_hash()` y verificarlas con `password\_verify()`.

\- \[ ] Probar el registro, el inicio de sesión y los errores de autenticación.



\### 4. Desarrollo de los módulos restantes

\- \[ ] Gestión de profesionales y especialidades.

\- \[ ] Gestión de agenda y disponibilidad horaria.

\- \[ ] Reserva, consulta, cancelación y reprogramación de turnos.

\- \[ ] Gestión de tratamientos y sesiones.

\- \[ ] Consulta del historial del paciente.



\### 5. Pruebas y entrega

\- \[ ] Verificar las validaciones y permisos de los tres roles.

\- \[ ] Comprobar las relaciones entre las tablas.

\- \[ ] Completar la documentación del proyecto.

\- \[ ] Preparar las pruebas finales y la defensa.



\## Control de versiones



El proyecto utiliza Git para registrar los cambios y GitHub para mantener el repositorio remoto.



Los cambios se guardan mediante commits descriptivos y se publican con `git push`.


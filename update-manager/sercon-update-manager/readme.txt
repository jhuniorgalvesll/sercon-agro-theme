=== SERCON Update Manager ===
Contributors: lliuya
Requires at least: 6.6
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later

Actualizaciones verificadas de SERCON Agro Theme desde GitHub Releases.

== Description ==

* Detecta nuevas versiones publicadas en GitHub Releases (canal Stable por defecto).
* Muestra el aviso en Escritorio → Actualizaciones y Apariencia → Temas.
* Verifica la suma SHA-256 del paquete y la estructura sercon-agro/ antes de instalar.
* Funciona aunque el tema esté instalado pero no activo.
* Repositorios privados: define SERCON_UM_GITHUB_TOKEN (token de solo lectura) en wp-config.php.
* Restauración de versiones estables anteriores.
* Actualizaciones automáticas opcionales (solo canal Stable), activables en Ajustes → SERCON Updates.
* Al entrar al Escritorio, a Temas o a Actualizaciones consulta GitHub si la última consulta tiene más de una hora.
* No realiza peticiones a GitHub durante las visitas de los clientes.

Documentación: docs/update-system.md del repositorio del tema.

== Changelog ==

= 1.1.0 =
* Opción "Actualizaciones automáticas" para instalar solas las versiones estables.
* Comprobación al entrar al Escritorio, a Temas o a Actualizaciones (máximo una vez por hora).

= 1.0.0 =
* Versión inicial.

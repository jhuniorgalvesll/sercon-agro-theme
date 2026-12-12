# Política de seguridad

## Versiones con soporte

| Versión | Soporte |
|---|---|
| 1.0.x | ✅ |

## Reportar una vulnerabilidad

No abras un issue público. Usa **GitHub → Security → Report a vulnerability**
(avisos privados) en este repositorio. Incluye versión, pasos para
reproducir e impacto. Se responderá lo antes posible y se publicará un
`hotfix` con la sección `### Seguridad` en el CHANGELOG.

## Qué no debe contener nunca este repositorio

Contraseñas de WordPress, credenciales de hosting/cPanel/FTP/SSH, tokens de
GitHub, claves API, secretos de pasarelas de pago, bases de datos ni datos de
clientes. Si se publica uno por error: revócalo de inmediato, rótalo y
elimínalo del historial (no basta con un nuevo commit).

Detalles técnicos en [docs/security.md](docs/security.md).

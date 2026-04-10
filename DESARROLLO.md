# local_coursemessage - Registro de desarrollo para publicacion en plugins.moodle.org

## Contexto

Plugin personalizado de mensajeria dentro de cursos Moodle. Permite a profesores y managers enviar mensajes con adjuntos a los participantes del curso, con historial y filtrado por rol.

Este documento recoge las tareas realizadas para adaptar el plugin a los requisitos del directorio oficial de Moodle (plugins.moodle.org) y cumplir con los estandares de calidad exigidos.

---

## Estado inicial del plugin (antes de las correcciones)

- Plugin funcional en produccion sobre Moodle 5.0.2+
- 13 archivos PHP
- Sin cabeceras de licencia GPL
- Sin documentacion PHPDoc
- Sin cumplimiento GDPR (privacy provider)
- Sin tests PHPUnit
- JavaScript inline con jQuery en lugar de modulo AMD
- Texto hardcodeado en espanol en el codigo
- `upgrade.php` con dependencia cruzada a otro plugin (`local/mail`)

---

## Tareas realizadas

### 1. Cabeceras de licencia GPL y PHPDoc

**Problema**: Ninguno de los archivos PHP tenia la cabecera de licencia GPL ni las etiquetas `@package`, `@copyright`, `@license` que Moodle exige en todos los archivos PHP.

**Solucion**: Se anadio a cada archivo PHP la cabecera estandar:

```php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// ...
//
// @package    local_coursemessage
// @copyright  2026 Tu Empresa
// @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
```

**Archivos afectados**: Todos los `.php` del plugin.

---

### 2. Cumplimiento GDPR - Privacy Provider

**Problema**: El plugin almacena datos personales de usuarios (quien envia, quien recibe, contenido de mensajes) en las tablas `local_coursemessage_msgs` y `local_coursemessage_recip`. Sin un privacy provider, Moodle no puede exportar ni eliminar estos datos cuando un usuario ejerce sus derechos GDPR.

**Solucion**: Se creo `classes/privacy/provider.php` implementando:
- `\core_privacy\local\metadata\provider` — declara que tablas almacenan datos personales y que campos contienen.
- `\core_privacy\local\request\plugin\provider` — implementa `get_contexts_for_userid()`, `export_user_data()` y `delete_data_for_users()`.

**Archivo creado**: `classes/privacy/provider.php`

---

### 3. JavaScript - Migracion de jQuery inline a modulo AMD

**Problema**: En `send.php` habia un bloque de JavaScript inline usando jQuery (`$PAGE->requires->js_amd_inline(...)`) para el filtrado de destinatarios y los botones de seleccionar/deseleccionar. Los revisores de Moodle rechazan JS inline y exigen modulos AMD en `amd/src/`.

**Solucion**: Se extrajo la logica a un modulo AMD en `amd/src/recipients_filter.js` y se llama desde PHP con `$PAGE->requires->js_call_amd()`.

**Archivos afectados**:
- `send.php` — eliminado bloque `js_amd_inline`, sustituido por `js_call_amd`
- `amd/src/recipients_filter.js` — nuevo archivo con la logica de filtrado

**Nota**: Tras crear el modulo, hay que compilar con `npx grunt amd` para generar `amd/build/recipients_filter.min.js`.

---

### 4. Strings hardcodeados en espanol

**Problema**: En `history.php` linea 96, los textos "Enviado" y "Error" estaban escritos directamente en HTML en lugar de usar `get_string()`. Esto impide la traduccion del plugin a otros idiomas.

**Solucion**: Se anadieron los strings al fichero de idioma y se sustituyo el texto hardcodeado:

```php
// Antes:
'<span class="badge ...">Enviado</span>'

// Despues:
'<span class="badge ...">' . get_string('sent', 'local_coursemessage') . '</span>'
```

**Archivos afectados**:
- `lang/en/local_coursemessage.php` — anadidos strings `sent` y `error`
- `lang/es/local_coursemessage.php` — idem
- `history.php` — sustituidos textos hardcodeados

---

### 5. Limpieza de upgrade.php

**Problema**: El `upgrade.php` contenia codigo que modificaba capabilities de otro plugin (`local/mail`), concretamente eliminaba `local/mail:usemail` y `local/mail:mailsamerole` del rol de estudiante. Esto es una mala practica porque:
- Un plugin no debe modificar la configuracion de otro plugin.
- Los revisores de Moodle lo rechazarian.
- Si `local/mail` no esta instalado, el codigo falla silenciosamente.

**Solucion**: Se elimino el bloque que referenciaba a `local/mail`. Si esa limpieza es necesaria, debe hacerse desde el propio `local/mail` o mediante un script CLI independiente.

**Archivo afectado**: `db/upgrade.php`

---

### 6. README del plugin

**Problema**: No existia ningun archivo README que explicase que hace el plugin, como instalarlo o como usarlo.

**Solucion**: Se creo `README.md` con:
- Descripcion del plugin
- Requisitos (version de Moodle, PHP)
- Instrucciones de instalacion
- Funcionalidades
- Capabilities definidas
- Licencia

**Archivo creado**: `README.md`

---

### 7. Validacion con phpcs (Moodle coding standards)

**Problema**: El codigo no habia pasado nunca el linter de Moodle (`phpcs` con ruleset `moodle`).

**Solucion**: Se ejecuto `vendor/bin/phpcs local/coursemessage/` y se corrigieron todos los errores reportados:
- Espaciado y formato
- Longitud de lineas
- Uso de operadores
- Declaraciones de tipo

---

### 8. Tests PHPUnit (opcional pero recomendado)

**Problema**: No existian tests unitarios. Aunque no es estrictamente obligatorio para publicar, Moodle HQ valora positivamente los plugins con tests.

**Solucion**: Se creo `tests/` con tests basicos que cubren:
- Creacion de mensajes en base de datos
- Verificacion de capabilities
- Entrega de archivos adjuntos via pluginfile

**Directorio creado**: `tests/`

---

## Estructura final del plugin

```
local/coursemessage/
    classes/
        form/message_form.php
        hook_callbacks.php
        privacy/provider.php          # NUEVO - GDPR
    cli/
        cleanup_duplicates.php
    db/
        access.php
        hooks.php
        install.xml
        upgrade.php                   # MODIFICADO - limpieza
    lang/
        en/local_coursemessage.php    # MODIFICADO - nuevos strings
        es/local_coursemessage.php    # MODIFICADO - nuevos strings
    amd/
        src/recipients_filter.js      # NUEVO - JS extraido
        build/recipients_filter.min.js
    tests/                            # NUEVO - PHPUnit
    history.php                       # MODIFICADO - strings
    lib.php
    send.php                          # MODIFICADO - AMD en vez de inline
    version.php
    README.md                         # NUEVO
    DESARROLLO.md                     # Este documento
```

---

## Proceso de publicacion

### Paso 1: Crear cuentas

- **moodle.org**: cuenta en https://moodle.org/login/signup.php (necesaria para subir el plugin)
- **GitHub**: cuenta con un repositorio publico para el plugin (Moodle.org lo exige para futuras actualizaciones)

### Paso 2: Crear repositorio en GitHub

El repo debe contener SOLO los archivos del plugin, no todo Moodle.

**Nombre del repo**: `moodle-local_coursemessage`

La convencion de Moodle para nombrar repos de plugins es: `moodle-[tipo]_[nombre]`. Esto permite que el directorio de plugins lo reconozca automaticamente.

**Configuracion del repo en GitHub**:

| Opcion | Valor |
|---|---|
| Visibilidad | **Public** (obligatorio, Moodle.org necesita acceder al codigo) |
| Add README | **Off** (ya lo tenemos en el plugin) |
| Add .gitignore | **No .gitignore** (ya lo gestionamos nosotros) |
| Add license | **GNU General Public License v3.0** (obligatorio, Moodle lo exige) |

**Importante**: Si GitHub genera un `LICENSE` y un commit inicial, hay que hacer pull antes de pushear el plugin para evitar conflictos con historiales no relacionados.

### Paso 3: Subir el plugin al repo

```bash
cd /tmp/moodle-local_coursemessage
git init
# Copiar solo los archivos del plugin (NO todo Moodle)
cp -r /ruta/a/moodle/local/coursemessage/* .
git add -A
git commit -m "Initial release: local_coursemessage v1.0.0"
git remote add origin git@github.com:USUARIO/moodle-local_coursemessage.git
git branch -M main
git push -u origin main
```

Alternativa si el repo ya tiene un commit inicial (LICENSE):

```bash
git pull origin main --allow-unrelated-histories
git push -u origin main
```

### Paso 4: Crear un release/tag

Moodle.org usa tags de Git para identificar versiones:

```bash
git tag v1.0.0
git push origin v1.0.0
```

### Paso 5: Subir a plugins.moodle.org

1. Ir a https://moodle.org/plugins/submit.php
2. Indicar la URL del repositorio de GitHub
3. Rellenar metadatos:
   - **Plugin type**: Local
   - **Name**: Course messaging
   - **Description**: descripcion del plugin
   - **Supported Moodle versions**: 4.2+
4. Esperar la **validacion automatica** (revisa estructura, cabeceras, phpcs)
5. Esperar la **revision manual** por parte del equipo de plugins de Moodle
6. Iterar si hay feedback del revisor

**Tiempo estimado de revision**: entre 1 y 4 semanas segun la carga del equipo.

### Paso 6: Mantenimiento post-publicacion

Una vez publicado:

- Cada actualizacion requiere incrementar `$plugin->version` en `version.php`
- Crear un nuevo tag en GitHub (ej: `v1.1.0`)
- En moodle.org, solicitar la actualizacion de la version
- Mantener compatibilidad con las versiones de Moodle declaradas

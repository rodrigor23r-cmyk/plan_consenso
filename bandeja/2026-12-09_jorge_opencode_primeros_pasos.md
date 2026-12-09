# Jorge: primeros pasos con OpenCode (2026-12-09)

Esta carpeta trae dos ficheros de normas para el agente:

| Fichero de la bandeja | Para qué | Dónde se copia (con el nombre `AGENTS.md`) |
|---|---|---|
| `2026-12-09_jorge_AGENTS_global.md` | Quién eres y cómo quieres que te explique. Sirve para cualquier proyecto | `C:\Users\<tu usuario>\.config\opencode\AGENTS.md` |
| `2026-12-09_jorge_AGENTS_proyecto.md` | Normas del ERP: quién lleva cada parte, migraciones, dinero, IVA, tests y git | Raíz de tu clon del ERP: `...\ERP_consultoria\AGENTS.md` |

OpenCode carga los dos automáticamente al empezar cada sesión. Es como un `application.yml` de normas: no hace falta repetirlas en cada prompt.

**Revísalos antes de usarlos y cámbialos a tu gusto: son tuyos.** Sobre todo, la tabla «De quién es cada parte».

## 1. Instalar los ficheros (una sola vez)

En PowerShell:

```powershell
# Global
New-Item -ItemType Directory -Force "$env:USERPROFILE\.config\opencode" | Out-Null
Copy-Item "<ruta de la bandeja>\2026-12-09_jorge_AGENTS_global.md" "$env:USERPROFILE\.config\opencode\AGENTS.md"

# Del proyecto
cd <ruta de tu clon>\ERP_consultoria
Copy-Item "<ruta de la bandeja>\2026-12-09_jorge_AGENTS_proyecto.md" .\AGENTS.md
```

## 2. Que el AGENTS.md del proyecto NO se suba a GitHub

**No lo añadas a `.gitignore`.** Ese fichero es del equipo: el cambio saldría en tu PR y afectaría a todos. Usa `.git/info/exclude`, que funciona igual pero es local y no se sube nunca:

```powershell
Add-Content .git\info\exclude "/AGENTS.md"
```

Comprueba que funciona:

```powershell
git check-ignore -v AGENTS.md
# Tiene que responder algo como:  .git/info/exclude:7:/AGENTS.md   AGENTS.md
git status
# AGENTS.md NO debe aparecer en la lista
```

Si `git status` lo muestra, **no hagas commit**: repasa el paso anterior.

Dos avisos:
- **No ejecutes `/init` en OpenCode.** Genera un `AGENTS.md` propio a partir del código y sobrescribiría el tuyo.
- Antes de cada commit, mira `git status`. Si alguna vez aparece `AGENTS.md`, no lo añadas.

## 3. Cómo funciona OpenCode (lo mínimo)

- **Dos modos, que se cambian con `Tab`:**
  - **Plan**: solo lee y propone, no modifica nada. Úsalo para aprender, diseñar y revisar.
  - **Build**: escribe ficheros y ejecuta comandos. Úsalo solo cuando hayas aprobado un plan.
- **`/undo`** deshace el último cambio del agente.
- Empieza siempre con `main` actualizado y sin cambios pendientes (`git status` limpio).

## 4. Los primeros prompts

### Prompt 1 (modo Plan): comprobar que ha leído las normas

> Lee los AGENTS.md que tienes cargados y resume en 6 líneas:
> - qué reglas vas a seguir;
> - qué ficheros son míos;
> - qué no puedes hacer nunca.
>
> No modifiques nada.

Si en el resumen no salen las migraciones, los ficheros de otros o que los commits los haces tú, algo no se ha cargado: revisa el paso 1.

### Prompt 2 (modo Plan): entender tu catálogo de cursos

> Explícame cómo funciona el catálogo de cursos que ya está en `main` (PR #206). Sigue una petición a `/formacion/cursos` desde la ruta hasta la vista:
>
> `routes/formacion.php` → middleware → `CursoCatalogoPolicy` → `FiltroCursosRequest` → `CursoCatalogoController` → `ConsultaCursos` → `formacion/cursos/index.blade.php`
>
> Después haz lo mismo con «Guardar» en la edición (`ActualizarCursoRequest` → `ActualizarCurso`). Para cada pieza, dime su equivalente en Spring. No modifiques nada.

Pregunta todo lo que no entiendas, línea a línea, antes de seguir. Este código es la plantilla de todo lo que harás después.

### Prompt 3 (modo Plan): diseñar la ampliación del catálogo

Antes de este prompt, crea tú la issue en GitHub y la rama:

```powershell
git switch main
git pull
git switch -c feature/issue-NNN-formacion-alta-baja-cursos
```

> Quiero ampliar el catálogo de cursos (issue #NNN):
> 1. **Alta de cursos.**
> 2. **Borrar un curso**, solo si no se ha usado: no tiene ediciones ni está en ningún itinerario. Si se ha usado, no se borra y se explica por qué.
> 3. **Columna `codigo`** en `curso_catalogo`, obligatoria y única.
> 4. **Columna `activo`** (por defecto, verdadero). Un curso inactivo no admite ediciones nuevas y se distingue en el listado.
>
> Reglas:
> - migraciones nuevas, sin tocar ninguna de las que ya están en `main`;
> - los cursos que ya existen necesitan un código: propón cómo rellenarlo;
> - un test por cada regla;
> - sigue las capas del catálogo actual.
>
> **No escribas código.** Dame:
> - el plan, fichero por fichero (cuáles nuevos y cuáles cambian);
> - qué harías con la plantilla de servicios (`curso_servicio`) de un curso que se borra;
> - dónde pondrías la regla «un curso inactivo no admite ediciones nuevas», si todavía no hay pantalla para crear ediciones;
> - quién debería poder dar de alta, borrar y desactivar (hoy solo el administrador edita);
> - la lista de decisiones que necesitas de mí (por ejemplo, el formato del código).

Responde a sus preguntas y pídele que corrija el plan hasta que estés de acuerdo.

### Prompt 4 (modo Build): implementar por pasos

> Implementa el plan aprobado en este orden:
> 1. migración y modelo;
> 2. alta;
> 3. borrado;
> 4. `codigo` y `activo` en el listado y en la edición.
>
> En cada paso:
> - escribe primero el test, comprueba que falla y después el código;
> - ejecuta `php artisan test` y `vendor\bin\pint --test` solo sobre los ficheros que hayas tocado;
> - para y explícame lo que has hecho antes de seguir.
>
> No hagas commit.

Después de cada paso, prueba tú la pantalla en el navegador. Si algo no te convence, dilo antes de pasar al siguiente.

### Prompt 5 (modo Plan): revisar y preparar el PR

> Revisa `git diff main` como si fueras el revisor del PR:
> - errores;
> - ficheros de otros tocados;
> - migraciones antiguas modificadas;
> - dinero en `float`;
> - reglas sin test;
> - textos en inglés.
>
> Después propón:
> - los commits (qué ficheros van en cada uno y su mensaje);
> - el texto del PR: «Qué cambia» en un párrafo, aviso a Javier si se toca algo suyo o compartido, «Migraciones: sí/no» y `Closes #NNN`.
>
> No ejecutes ningún comando de git que modifique nada.

Los commits los haces tú, con `git add` fichero a fichero. Comprueba con `git status` que `AGENTS.md` no está en la lista.

## 5. Si algo sale mal

- El agente ha cambiado algo que no querías: `/undo`. Si ya no basta, `git restore <fichero>` (descarta tus cambios en ese fichero).
- Ha tocado un fichero de otro: no lo subas. Deshazlo y pregunta a su responsable.
- Un test que no es de formación falla en `main`: no es tuyo. Avisa en el grupo.

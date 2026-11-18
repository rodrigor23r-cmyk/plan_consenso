<?php

declare(strict_types=1);

/*
 * Parte contrato_servicio_general.php (un fichero con todas las clases, cómodo para leer y
 * discutir) en un fichero por clase, que es lo que necesita el autoload PSR-4 de Laravel.
 *
 * La fuente es siempre el fichero único: si cambia el contrato, se edita allí y se vuelve
 * a ejecutar esto. Los ficheros generados no se editan a mano.
 *
 * Uso (desde la raíz de plan_consenso):
 *     php herramientas/partir_contrato.php
 *     php herramientas/partir_contrato.php <contrato.php> <carpeta destino>
 */

$raiz = dirname(__DIR__);
$origen = $argv[1] ?? "{$raiz}/contrato_servicio_general.php";
$destino = $argv[2] ?? "{$raiz}/entrega_erp/app/Contratos/ServicioGeneral";

$tokens = PhpToken::tokenize(file_get_contents($origen));
$cabecera = null;
$namespace = null;
$piezas = [];

for ($i = 0, $n = count($tokens), $nivel = 0; $i < $n; $i++) {
    $t = $tokens[$i];

    if ($cabecera === null && $t->is(T_COMMENT) && str_starts_with($t->text, '/*')) {
        $cabecera = $t->text;                       // el bloque de reglas del principio
    }
    if ($t->is(T_NAMESPACE)) {
        $namespace = '';
        for ($i++; $tokens[$i]->text !== ';'; $i++) {
            $namespace .= trim($tokens[$i]->text);
        }
        continue;
    }
    if ($t->text === '{' || $t->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
        $nivel++;
    } elseif ($t->text === '}') {
        $nivel--;
    }
    if ($nivel !== 0 || !$t->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
        continue;
    }

    // Inicio: modificadores (final, abstract, readonly) y el docblock que va pegado.
    $inicio = $i;
    for ($j = $i - 1; $j >= 0; $j--) {
        if ($tokens[$j]->is([T_FINAL, T_ABSTRACT, T_READONLY, T_WHITESPACE])) {
            $inicio = $tokens[$j]->is(T_WHITESPACE) ? $inicio : $j;
            continue;
        }
        if ($tokens[$j]->is(T_DOC_COMMENT)) {
            $inicio = $j;
        }
        break;
    }

    // Nombre y fin: la llave que cierra el cuerpo.
    $nombre = null;
    for ($j = $i + 1; $nombre === null; $j++) {
        $nombre = $tokens[$j]->is(T_STRING) ? $tokens[$j]->text : null;
    }
    for ($j = $i, $profundidad = 0, $fin = null; $fin === null; $j++) {
        if ($tokens[$j]->text === '{' || $tokens[$j]->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
            $profundidad++;
        } elseif ($tokens[$j]->text === '}' && --$profundidad === 0) {
            $fin = $j;
        }
    }

    $piezas[$nombre] = implode('', array_map(fn (PhpToken $t) => $t->text, array_slice($tokens, $inicio, $fin - $inicio + 1)));
    $i = $fin;
}

if ($namespace === null || $piezas === []) {
    fwrite(STDERR, "No he encontrado namespace o clases en {$origen}\n");
    exit(1);
}

if (!is_dir($destino) && !mkdir($destino, 0777, true)) {
    fwrite(STDERR, "No puedo crear {$destino}\n");
    exit(1);
}
foreach (glob("{$destino}/*.php") as $viejo) {
    unlink($viejo);                                  // por si se ha quitado alguna clase
}

$aviso = '// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.';
foreach ($piezas as $nombre => $codigo) {
    // Las reglas del contrato van en la interfaz, que es la puerta de entrada.
    $reglas = $nombre === 'ServicioGeneral' && $cabecera !== null ? "\n{$cabecera}\n" : '';
    file_put_contents(
        "{$destino}/{$nombre}.php",
        "<?php\n\ndeclare(strict_types=1);\n{$reglas}\n{$aviso}\n\nnamespace {$namespace};\n\n{$codigo}\n"
    );
    echo "  {$nombre}.php\n";
}
echo count($piezas), " ficheros en {$destino}\n";

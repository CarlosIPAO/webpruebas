<?php
// index.php

/**
 * Conversor de Texto Plano a XML para Moodle con validaciones avanzadas y contador
 */

function showError($questionNum, $questionText, $msg) {
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Error</title>';
    echo '<style>body{font-family:Arial,sans-serif;margin:20px;} .error-box{border:1px solid #f00;padding:20px;border-radius:4px;background:#fee;} .error-box h2{color:#a00;} .error-box p{margin:10px 0;} button{padding:10px;background:#28a745;color:#fff;border:none;border-radius:4px;cursor:pointer;} button:hover{background:#218838;}</style>';
    echo '</head><body>';
    echo '<div class="error-box">';
    echo '<h2>Error en pregunta ' . $questionNum . '</h2>';
    echo '<p><strong>Texto:</strong> ' . htmlspecialchars($questionText, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p style="color:red;">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<button onclick="history.back()">Atrás</button>';
    echo '</div></body></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category     = isset($_POST['category'])   ? trim($_POST['category'])   : 'Default';
    $tagValue     = isset($_POST['tag'])        ? trim($_POST['tag'])        : '';
    $filenameBase = isset($_POST['filename'])   ? trim($_POST['filename'])   : 'moodle_questions';
    $filename     = preg_replace('/[^a-zA-Z0-9_\-]/','_', $filenameBase) . '.xml';
    $questionType = isset($_POST['question_type']) ? $_POST['question_type'] : 'multichoice';

    $penaltyRaw   = isset($_POST['penalty']) ? trim($_POST['penalty']) : '-33.33333';
    if (!is_numeric($penaltyRaw)) {
        $penalty = -33.33333;
    } else {
        $penalty = (float)$penaltyRaw;
    }

    $shuffle      = isset($_POST['shuffle']) && $_POST['shuffle']==='true' ? 'true' : 'false';

    $raw = isset($_POST['plain']) ? trim($_POST['plain']) : '';
    $blocks = preg_split("/\r?\n\s*\r?\n/", $raw);

    if ($raw === '') showError('', '', 'No se ha proporcionado texto de preguntas.');

    foreach ($blocks as $i => $block) {
        $questionNum = $i + 1;
        $lines = array_filter(array_map('trim', explode("\n", trim($block))));
        if (count($lines) < 2) {
            showError($questionNum, '', 'Debe incluir enunciado y al menos una opción.');
        }
        $prompt = $lines[0];
        $correctCount = 0;
        foreach ($lines as $ln) {
            if (strpos($ln, '*') === 0) {
                $correctCount++;
            }
        }
        if ($correctCount === 0) {
            showError($questionNum, $prompt, 'No hay ninguna respuesta marcada con *.');
        }
        if ($questionType === 'single' && $correctCount !== 1) {
            showError($questionNum, $prompt, "Tipo 'Respuesta única' requiere exactamente una opción marcada con *, se han marcado {$correctCount}.");
        }
    }

    $quiz = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><quiz></quiz>');
    $catQ = $quiz->addChild('question');
    $catQ->addAttribute('type','category');
    $catQ->addChild('category')->addChild('text', htmlspecialchars($category, ENT_XML1, 'UTF-8'));

    // Contador local de preguntas (formato 001, 002, 003...)
    $localCounter = 1;

    foreach ($blocks as $block) {
        $lines = array_filter(array_map('trim', explode("\n", trim($block))));
        $prompt = array_shift($lines);
        $q = $quiz->addChild('question');
        $q->addAttribute('type', 'multichoice');

        // Número de 3 dígitos
        $numFormatted = sprintf("%03d", $localCounter);
        $name = $category . ' - ' . $numFormatted . ' - ' . $prompt;
        $localCounter++;

        $q->addChild('name')->addChild('text', htmlspecialchars($name, ENT_XML1,'UTF-8'));
        $qt = $q->addChild('questiontext');
        $qt->addAttribute('format','html');
        $qt->addChild('text', htmlspecialchars($prompt, ENT_XML1,'UTF-8'));
        $q->addChild('defaultgrade', 1);

        $q->addChild('single', ($questionType === 'single' ? 'true' : 'false'));
        $q->addChild('shuffleanswers', $shuffle);

        if ($tagValue !== '') {
            $tags = $q->addChild('tags');
            $tag = $tags->addChild('tag');
            $tag->addChild('text', htmlspecialchars($tagValue, ENT_XML1,'UTF-8'));
        }

        foreach ($lines as $opt) {
            $correct = (strpos($opt,'*')===0);
            $text = ltrim($opt,'* ');
            $ans = $q->addChild('answer');
            $fractionValue = $correct ? 100.00000 : round($penalty, 5);
            $ans->addAttribute('fraction', number_format($fractionValue, 5, '.', ''));
            $ans->addAttribute('format', 'moodle_auto_format');
            $ans->addChild('text', htmlspecialchars($text, ENT_XML1,'UTF-8'));
        }
    }

    $counterFile = __DIR__ . '/counter.txt';
    $convertedCount = count($blocks);
    $currentTotal = 0;
    if (file_exists($counterFile)) {
        $content = file_get_contents($counterFile);
        $currentTotal = is_numeric(trim($content)) ? (int)trim($content) : 0;
    }
    $newTotal = $currentTotal + $convertedCount;
    file_put_contents($counterFile, $newTotal);

    $dom = new DOMDocument('1.0','UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->loadXML($quiz->asXML());
    $xmlOutput = $dom->saveXML();

    header('Content-Type: application/xml; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $xmlOutput;
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Conversor Moodle</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        form { display: flex; flex-direction: column; max-width: 600px; }
        form > div { margin-bottom: 15px; }
        label { display: flex; flex-direction: column; font-weight: bold; }
        input[type="text"], select, textarea { padding: 8px; margin-top: 5px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        textarea { height: 8em; resize: vertical; }
        .counter { font-size: 12px; color: #555; margin-top: 5px; }
        button { padding: 10px; background-color: #28a745; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        button:hover { background-color: #218838; }
        hr { margin: 20px 0; }
    </style>
    <script>
        function updateCounter() {
            var textarea = document.getElementById('plain');
            var count = textarea.value.length;
            var max = textarea.getAttribute('maxlength') || 100000;
            document.getElementById('used').textContent = count;
            document.getElementById('remaining').textContent = max - count;
            var blocks = textarea.value.trim().split(/\r?\n\s*\r?\n/).filter(function(b){ return b.trim().length > 0; });
            document.getElementById('questionCount').textContent = blocks.length;
        }
        document.addEventListener('DOMContentLoaded', function() {
            var ta = document.getElementById('plain');
            ta.setAttribute('maxlength', '100000');
            ta.addEventListener('input', updateCounter);
            updateCounter();
        });
    </script>
</head>
<body>
<h1>Conversor a XML para Moodle</h1>
<form method="post" action="">
    <div>
        <label for="filename">Nombre de archivo:
            <input type="text" id="filename" name="filename" required>
        </label>
    </div>
    <div>
        <label for="category">Categoría:
            <input type="text" id="category" name="category" required>
        </label>
    </div>
    <div>
        <label for="tag">Etiqueta:
            <input type="text" id="tag" name="tag">
        </label>
    </div>
    <div>
        <label for="question_type">Tipo de pregunta:
            <select id="question_type" name="question_type">
                <option value="single" selected>Respuesta única</option>
                <option value="multichoice">Opción múltiple</option>
                <option value="truefalse">Verdadero/Falso</option>
                <option value="shortanswer">Respuesta corta</option>
            </select>
        </label>
    </div>
    <div>
        <label for="shuffle">Barajar respuestas:
            <select id="shuffle" name="shuffle">
                <option value="false">No</option>
                <option value="true">Sí</option>
            </select>
        </label>
    </div>
    <div>
        <label for="penalty">Penalización:
            <select id="penalty" name="penalty">
                <?php
                $penalties = [
                    100.00000, 75.00000, 50.00000, 33.33333, 25.00000,
                    0.00000,
                    -25.00000, -33.33333, -50.00000, -75.00000, -100.00000
                ];
                foreach ($penalties as $v) {
                    $percentage = $v;
                    $disp = ($percentage > 0 ? '+' : '') . number_format($percentage, 5) . '%';
                    $selected = abs($v + 33.33333) < 0.00001 ? ' selected' : '';
                    echo "<option value=\"{$v}\"{$selected}>{$disp}</option>\n";
                }
                ?>
            </select>
        </label>
    </div>
    <hr>
    <div>
        <label for="plain">Preguntas (separar con línea vacía):
            <textarea id="plain" name="plain" rows="8" placeholder="Enunciado\n*Opción correcta\nOpción incorrecta" required></textarea>
            <div class="counter">
                Usados: <span id="used">0</span> | Restantes: <span id="remaining">100000</span> | Preguntas: <span id="questionCount">0</span>
            </div>
        </label>
    </div>
    <button type="submit">Convertir y Descargar</button>
</form>
<?php
$counterValue = 0;
if (file_exists('counter.txt')) {
    $counterValue = (int)trim(file_get_contents('counter.txt'));
}
?>
<p><strong>Total acumulado de preguntas convertidas:</strong> <?php echo $counterValue; ?></p>
</body>
</html>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulado Interativo</title>

    <!-- Configuração do MathJax para renderizar equações LaTeX -->
    <script>
        window.MathJax = {
            tex: { inlineMath: [['$', '$'], ['\\(', '\\)']] },
            svg: { fontCache: 'global' }
        };
    </script>
    <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-svg.js"></script>

    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --danger: #dc2626;
            --danger-hover: #b91c1c;
            --success: #16a34a;
            --bg: #f3f4f6;
            --card-bg: #ffffff;
            --text: #1f2937;
            --border: #e5e7eb;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        body {
            background-color: var(--bg);
            color: var(--text);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 16px;
        }

        .container {
            background-color: var(--card-bg);
            width: 100%;
            max-width: 750px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            padding: 24px;
            margin-top: 10px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            border-bottom: 2px solid var(--border);
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .badge-tema {
            background-color: #dbeafe;
            color: var(--primary);
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .score-live {
            color: var(--success);
            font-weight: 700;
            font-size: 0.95rem;
        }

        .question-counter {
            font-size: 0.9rem;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .question-text {
            font-size: 1.15rem;
            line-height: 1.6;
            margin-bottom: 24px;
            white-space: pre-wrap; /* Preserva quebras de linha do JSON */
        }

        .options-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .option-btn {
            display: flex;
            align-items: flex-start;
            text-align: left;
            background: #fff;
            border: 2px solid var(--border);
            border-radius: 8px;
            padding: 14px;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 1rem;
            line-height: 1.4;
            color: var(--text);
            width: 100%;
        }

        .option-btn:hover {
            border-color: var(--primary);
            background-color: #f8fafc;
        }

        .option-btn:active {
            transform: scale(0.99);
        }

        .option-letter {
            background-color: var(--primary);
            color: white;
            font-weight: bold;
            min-width: 30px;
            height: 30px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            flex-shrink: 0;
        }

        .footer-actions {
            margin-top: 28px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
        }

        .btn-danger {
            background-color: var(--danger);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            max-width: 260px;
        }

        .btn-danger:hover {
            background-color: var(--danger-hover);
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            width: 100%;
        }

        /* Tela de Resultados */
        .result-summary {
            text-align: center;
            padding: 20px 0;
        }

        .result-score {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary);
            margin: 10px 0;
        }

        .tema-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            text-align: left;
        }

        .tema-table th, .tema-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
        }

        .tema-table th {
            background-color: #f9fafb;
            font-weight: 600;
        }

        /* Ajustes específicos para telas pequenas (Celular) */
        @media (max-width: 600px) {
            body { padding: 8px; }
            .container { padding: 16px; }
            .question-text { font-size: 1.05rem; }
            .btn-danger { max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="container" id="app">
    <p style="text-align: center; padding: 40px;">Carregando questões...</p>
</div>

<script>
    // Nome do arquivo JSON que você vai subir no GitHub
    const JSON_FILE = 'questoes.json';

    let questions = [];
    let currentQuestionIndex = 0;
    let userAnswers = [];

    // Embaralha o array (equivalente ao df.sample(frac=1))
    function shuffleArray(array) {
        for (let i = array.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [array[i], array[j]] = [array[j], array[i]];
        }
        return array;
    }

    // Carrega e sanitiza o JSON
    async function loadQuestions() {
        const app = document.getElementById('app');
        try {
            const response = await fetch(JSON_FILE);
            if (!response.ok) throw new Error(`Erro HTTP: ${response.status}`);

            let rawText = await response.text();

            // Equivalente ao seu regex em Python para escapar barras do LaTeX
            let sanitizedText = rawText.replace(/\\(?!["\\/bfnrtu])/g, '\\\\');

            const data = JSON.parse(sanitizedText);
            questions = shuffleArray(data);
            startQuiz();
        } catch (error) {
            app.innerHTML = `
                <div style="color: var(--danger); text-align: center;">
                    <h3>Erro ao carregar as questões</h3>
                    <p>${error.message}</p>
                    <p style="font-size: 0.9rem; margin-top: 10px; color: #555;">
                        Certifique-se de que o arquivo <strong>${JSON_FILE}</strong> está na mesma pasta que o index.html.
                    </p>
                </div>`;
        }
    }

    function startQuiz() {
        currentQuestionIndex = 0;
        userAnswers = [];
        questions = shuffleArray(questions);
        displayQuestion();
    }

    function displayQuestion() {
        const app = document.getElementById('app');
        const q = questions[currentQuestionIndex];

        const totalAnswered = userAnswers.length;
        const correctSoFar = userAnswers.filter(a => a.acertou).length;
        const scoreText = `Nota atual: ${correctSoFar}/${totalAnswered}`;

        let optionsHTML = '';
        ['A', 'B', 'C', 'D', 'E'].forEach(opt => {
            const answerText = q[`Resposta ${opt}`];
            if (answerText !== undefined && answerText !== null) {
                optionsHTML += `
                    <button class="option-btn" onclick="checkAnswer('${opt}')">
                        <span class="option-letter">${opt}</span>
                        <span>${answerText}</span>
                    </button>
                `;
            }
        });

        app.innerHTML = `
            <div class="header">
                <span class="badge-tema">${q.Tema || 'Geral'}</span>
                <span class="score-live">${scoreText}</span>
            </div>
            <div class="question-counter">
                Questão ${currentQuestionIndex + 1} de ${questions.length}
            </div>
            <div class="question-text">${q.Pergunta}</div>
            <div class="options-list">
                ${optionsHTML}
            </div>
            <div class="footer-actions">
                <button class="btn-danger" onclick="showFinalScore()">Parar e Finalizar Simulado</button>
            </div>
        `;

        // Pede ao MathJax para formatar equações matemáticas, se houver
        if (window.MathJax && window.MathJax.typesetPromise) {
            MathJax.typesetPromise();
        }
    }

    function checkAnswer(selectedOption) {
        const q = questions[currentQuestionIndex];
        const isCorrect = selectedOption === q.Correta;

        userAnswers.push({
            pergunta: q.Pergunta,
            resposta_escolhida: selectedOption,
            resposta_correta: q.Correta,
            acertou: isCorrect,
            Tema: q.Tema || 'Geral'
        });

        currentQuestionIndex++;

        if (currentQuestionIndex < questions.length) {
            displayQuestion();
        } else {
            showFinalScore();
        }
    }

    function showFinalScore() {
        const app = document.getElementById('app');

        if (userAnswers.length === 0) {
            app.innerHTML = `
                <div class="result-summary">
                    <h2>Simulado Encerrado</h2>
                    <p style="margin: 16px 0;">Nenhuma pergunta foi respondida.</p>
                    <button class="btn-primary" onclick="startQuiz()">Recomeçar Simulado</button>
                </div>`;
            return;
        }

        const totalAnswered = userAnswers.length;
        const correctAnswers = userAnswers.filter(a => a.acertou).length;
        const percent = ((correctAnswers / totalAnswered) * 100).toFixed(1);

        // Agrupa resultados por Tema
        const summaryByTema = {};
        userAnswers.forEach(ans => {
            if (!summaryByTema[ans.Tema]) {
                summaryByTema[ans.Tema] = { total: 0, acertos: 0 };
            }
            summaryByTema[ans.Tema].total += 1;
            if (ans.acertou) summaryByTema[ans.Tema].acertos += 1;
        });

        let tableRows = '';
        for (const [tema, stats] of Object.entries(summaryByTema)) {
            const temaPercent = ((stats.acertos / stats.total) * 100).toFixed(0);
            tableRows += `
                <tr>
                    <td>${tema}</td>
                    <td>${stats.acertos} / ${stats.total}</td>
                    <td>${temaPercent}%</td>
                </tr>
            `;
        }

        app.innerHTML = `
            <div class="result-summary">
                <h2>Relatório Final</h2>
                <div class="result-score">${correctAnswers}/${totalAnswered}</div>
                <p><strong>${percent}%</strong> de aproveitamento</p>

                <table class="tema-table">
                    <thead>
                        <tr>
                            <th>Tema</th>
                            <th>Acertos</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${tableRows}
                    </tbody>
                </table>

                <button class="btn-primary" onclick="startQuiz()">Refazer Simulado</button>
            </div>
        `;
    }

    // Inicia o carregamento ao abrir a página
    loadQuestions();
</script>

</body>
</html>
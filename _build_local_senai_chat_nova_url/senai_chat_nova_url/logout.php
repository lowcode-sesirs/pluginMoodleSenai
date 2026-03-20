<?php
/**
 * Página de despedida do chat - exibida quando o usuário sai do chat
 * NÃO faz logout do Moodle, apenas mostra mensagem de despedida
 */

require_once(__DIR__ . '/../../config.php');

// Verifica se está logado (mas NÃO faz logout)
require_login();

global $USER, $CFG, $PAGE, $OUTPUT;

// Configura a página
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/senai_chat_nova_url/logout.php'));
$PAGE->set_pagelayout('embedded');
$PAGE->set_title('Até logo - SEN.Ai');

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sessão Encerrada - SEN.Ai</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .logout-container {
            background: white;
            border-radius: 20px;
            padding: 48px 40px;
            max-width: 480px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .icon {
            font-size: 64px;
            margin-bottom: 24px;
            animation: wave 2s ease-in-out infinite;
        }
        
        @keyframes wave {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-10deg); }
            75% { transform: rotate(10deg); }
        }
        
        h1 {
            color: #1a202c;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        
        p {
            color: #4a5568;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 32px;
        }
        
        .btn-moodle {
            display: inline-block;
            background: linear-gradient(135deg, #f15a24 0%, #e04a18 100%);
            color: white;
            text-decoration: none;
            padding: 14px 32px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(241, 90, 36, 0.3);
        }
        
        .btn-moodle:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(241, 90, 36, 0.4);
        }
        
        .footer-text {
            margin-top: 24px;
            font-size: 14px;
            color: #718096;
        }
        
        @media (max-width: 500px) {
            .logout-container {
                padding: 32px 24px;
            }
            
            h1 {
                font-size: 24px;
            }
            
            p {
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <script>
        // Limpa apenas os dados relacionados ao Moodle do sessionStorage
        (function() {
            console.log('🧹 Limpando dados do chat...');
            
            // Limpa apenas o dado específico do Moodle
            sessionStorage.removeItem('moodle_user');
            
            console.log('✅ Dados limpos com sucesso');
        })();
    </script>
    <div class="logout-container">
        <div class="icon">👋</div>
        <h1>Até logo!</h1>
        <p>
            Você saiu do chat com sucesso. Para acessar novamente, 
            retorne à plataforma Moodle e clique no botão do chat.
        </p>
        <a href="<?php echo $CFG->wwwroot; ?>" class="btn-moodle">
            Voltar para o Moodle
        </a>
        <p class="footer-text">
            Obrigado por usar o SEN.Ai! 🤖
        </p>
    </div>
</body>
</html>

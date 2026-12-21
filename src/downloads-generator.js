'use strict';

function triggerDownload(content, filename, mimeType) {
      const blob = new Blob([content], { type: mimeType });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    }

    // 1. Download Modelo Currículo ATS (Word .doc compatível)
    document.getElementById('btn-download-curriculo')?.addEventListener('click', () => {
      const docHtml = `
        <html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
        <head><meta charset='utf-8'><title>Modelo de Currículo ATS — Você Pode Tudo</title>
        <style>
          body { font-family: Arial, sans-serif; font-size: 11pt; line-height: 1.4; color: #111; margin: 2cm; }
          h1 { font-size: 18pt; margin-bottom: 2pt; color: #005e24; text-transform: uppercase; }
          h2 { font-size: 12pt; border-bottom: 1.5pt solid #005e24; padding-bottom: 2pt; margin-top: 14pt; margin-bottom: 6pt; color: #005e24; text-transform: uppercase; }
          p { margin-bottom: 4pt; }
          ul { margin-top: 2pt; margin-bottom: 6pt; padding-left: 20pt; }
          li { margin-bottom: 3pt; }
          .contato { font-size: 10pt; color: #555; margin-bottom: 12pt; }
          .cargo { font-weight: bold; }
          .empresa-data { font-style: italic; color: #555; }
        </style>  <!-- Fonte Oficial Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>
</head>
        <body>
          <div style="font-size:16pt;font-weight:bold;color:#002776;margin-bottom:4pt;">[SEU NOME COMPLETO]</div>
          <div class='contato'>Cidade, Estado | (XX) 9XXXX-XXXX | seuemail@email.com | linkedin.com/in/seuperfil</div>
          
          <h2>Objetivo Profissional</h2>
          <p>Profissional focado em [Sua Área de Atuação, ex: Assistente Administrativo / Desenvolvedor Júnior / Atendimento], com sólida capacitação prática e certificações em [Cursos Relevantes]. Busco contribuir para o crescimento dos processos e alcance de metas da empresa.</p>

          <h2>Resumo de Qualificações</h2>
          <ul>
            <li>Capacitação profissional concluída com certificação oficial em [Curso Principal].</li>
            <li>Domínio prático de ferramentas como Excel, Pacote Office, Google Workspace e [Outra Ferramenta].</li>
            <li>Habilidade comprovada em comunicação interpessoal, organização e solução de problemas com agilidade.</li>
          </ul>

          <h2>Histórico Profissional</h2>
          <p><span class='cargo'>[Nome do Cargo ou Função]</span> — <span class='empresa-data'>[Nome da Empresa] (Mês/Ano – Mês/Ano ou Atual)</span></p>
          <ul>
            <li>Responsável por [Descreva a principal atividade realizada com foco em resultado].</li>
            <li>Implementou melhorias em [Processo/Atendimento/Rotina], reduzindo erros e otimizando o fluxo de trabalho.</li>
          </ul>

          <h2>Formação Acadêmica</h2>
          <p><strong>[Seu Grau de Ensino, ex: Ensino Médio Completo / Graduação em Curso]</strong><br>[Nome da Instituição de Ensino] — Conclusão em [Ano]</p>

          <h2>Cursos e Certificações</h2>
          <ul>
            <li><strong>[Nome do Curso Gratuito com Certificado]</strong> — [Instituição, ex: Fundação Bradesco / EV.G] (Carga horária: XX horas)</li>
            <li><strong>Informática & Produtividade</strong> — Portal Você Pode Tudo</li>
          </ul></body></html>
      `;
      triggerDownload(docHtml, 'modelo_curriculo_ats_vocepodetudo.doc', 'application/msword;charset=utf-8');
    });

    // 2. Download Planilha de Finanças (CSV formatado com BOM UTF-8)
    document.getElementById('btn-download-planilha')?.addEventListener('click', () => {
      const csv = '\uFEFF' + 
        'Data;Tipo;Categoria;Descrição;Valor (R$);Forma de Pagamento;Status\n' +
        '01/11/2026;Entrada;Vendas;Venda de produto/servico;150,00;Pix;Recebido\n' +
        '02/11/2026;Saida;Custo Fixo;Conta de Luz / Internet;120,00;Boleto;Pago\n' +
        '03/11/2026;Saida;Materia-prima;Compra de materiais;85,50;Cartao;Pago\n' +
        '05/11/2026;Entrada;Servicos;Consultoria / Atendimento;300,00;Dinheiro;Recebido\n' +
        '10/11/2026;Saida;DAS MEI;Guia mensal do MEI;75,00;Pix;Agendado\n';
      triggerDownload(csv, 'planilha_financas_mei_vocepodetudo.csv', 'text/csv;charset=utf-8');
    });

    // 3. Download Checklist Entrevista (TXT)
    document.getElementById('btn-download-checklist')?.addEventListener('click', () => {
      const checklist = `CHECKLIST OFICIAL: 20 PONTOS ESSENCIAIS PARA SUA ENTREVISTA DE EMPREGO
Portal Você Pode Tudo — vocepodetudo.com

[24 HORAS ANTES DA ENTREVISTA]
[ ] 1. Pesquisar sobre a empresa: missão, principais produtos/serviços e últimas notícias.
[ ] 2. Revisar o seu próprio currículo e ter em mente exemplos práticos de experiências passadas.
[ ] 3. Preparar a resposta para "Conte-me sobre você" (foco em trajetória profissional e pontos fortes).
[ ] 4. Separar e passar a roupa adequada para a cultura da empresa.
[ ] 5. Se a entrevista for online: testar a câmera, o microfone e a conexão de internet com antecedência.
[ ] 6. Se for presencial: conferir o endereço exato no mapa e planejar chegar com 15 minutos de antecedência.
[ ] 7. Imprimir 2 cópias limpas do seu currículo em folha branca.

[NO DIA DA ENTREVISTA]
[ ] 8. Ter uma garrafa de água por perto.
[ ] 9. Silenciar notificações do celular.
[ ] 10. Manter uma postura ereta e contato visual com o entrevistador.
[ ] 11. Escutar a pergunta com atenção antes de começar a responder (não interromper).
[ ] 12. Utilizar a técnica STAR (Situação, Tarefa, Ação, Resultado) para relatar desafios superados.
[ ] 13. Destacar suas certificações e cursos extracurriculares concluídos.
[ ] 14. Ser sincero sobre o que ainda não sabe, demonstrando disposição imediata para aprender.

[NO ENCERRAMENTO DA CONVERSA]
[ ] 15. Fazer ao menos 2 perguntas estratégicas ao recrutador, por exemplo:
       - "Como é o dia a dia da equipe nessa posição?"
       - "Quais são os principais desafios dessa vaga nos primeiros 3 meses?"
[ ] 16. Agradecer cordialmente pelo tempo e pela oportunidade da conversa.
[ ] 17. Perguntar quais são as próximas etapas do processo seletivo.

[APÓS A ENTREVISTA]
[ ] 18. Enviar uma mensagem curta de agradecimento por e-mail ou LinkedIn.
[ ] 19. Anotar em um caderno o que você fez bem e o que pode aprimorar na próxima.
[ ] 20. Continuar se capacitando no Você Pode Tudo!`;
      triggerDownload(checklist, 'checklist_entrevista_vocepodetudo.txt', 'text/plain;charset=utf-8');
    });

    // 4. Download Contrato MEI (Word .doc)
    
    // Download Material 5: Carta de Apresentação
    document.getElementById('btn-download-carta')?.addEventListener('click', () => {
      const docContent = `<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
<head><meta charset='utf-8'><title>Modelos de Carta de Apresentação — Você Pode Tudo</title>
<style>
body { font-family: Calibri, Arial, sans-serif; line-height: 1.6; color: #333; margin: 40px; }
h1 { color: #002776; border-bottom: 2px solid #009639; padding-bottom: 8px; font-size: 20pt; }
h2 { color: #009639; margin-top: 24pt; font-size: 14pt; }
.box { background: #f8fafc; border-left: 4px solid #002776; padding: 12px; margin: 15px 0; }
.destaque { font-weight: bold; color: #002776; }
</style>
  <!-- Fonte Oficial Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>
</head>
<body>
<div style="font-size:15pt;font-weight:bold;color:#002776;border-bottom:2px solid #009639;padding-bottom:6px;margin-bottom:10px;">MODELOS DE CARTA DE APRESENTAÇÃO PROFISSIONAL</div>
<p><em>Curadoria Oficial Você Pode Tudo (vocepodetudo.com)</em></p>

<h2>MODELO 1: PROFISSIONAL EM BUSCA DE RECOLOCAÇÃO / EXPERIENTE</h2>
<div class='box'>
<p>Prezada equipe de recrutamento da [Nome da Empresa],</p>
<p>Escrevo com grande entusiasmo para manifestar meu interesse na oportunidade de [Nome do Cargo], divulgada recentemente. Acompanho a trajetória da [Nome da Empresa] e me identifico plenamente com seus valores de inovação e excelência.</p>
<p>Com sólida vivência na área de [Sua Área], desenvolvi competências estratégicas em [Citar 2 ou 3 habilidades ou ferramentas principais]. Em minha última experiência na [Empresa Anterior], fui responsável por [Citar uma conquista real ou resultado mensurável, ex: otimizar processos em 20%].</p>
<p>Acredito que meu perfil proativo e foco em resultados agregará valor imediato à equipe. Meu currículo segue em anexo para apreciação e estou à disposição para uma entrevista.</p>
<p>Atenciosamente,<br><strong>[Seu Nome Completo]</strong><br>[Telefone com DDD] | [Seu E-mail] | [Link do LinkedIn]</p>
</div>

<h2>MODELO 2: PRIMEIRO EMPREGO / JOVEM APRENDIZ / ESTÁGIO</h2>
<div class='box'>
<p>Prezado(a) Gestor(a) de Recursos Humanos,</p>
<p>Meu nome é [Seu Nome], tenho [Sua Idade] anos e busco uma oportunidade para iniciar minha trajetória profissional na [Nome da Empresa] como [Jovem Aprendiz / Estagiário / Assistente].</p>
<p>Atualmente estou cursando [Seu Curso ou Ensino Médio] na instituição [Nome da Instituição]. Recentemente concluí os cursos de qualificação em [Nome dos Cursos Feitos, ex: Pacote Office, Informática, Atendimento ao Cliente], o que me proporcionou uma sólida base técnica e organização.</p>
<p>Destaco minha facilidade de aprendizado, pontualidade e vontade de crescer junto à empresa. Agradeço desde já pela atenção e oportunidade de participar do processo seletivo.</p>
<p>Cordialmente,<br><strong>[Seu Nome Completo]</strong><br>[Telefone com DDD] | [Seu E-mail]</p>
</div></body></html>`;
      const blob = new Blob(['\ufeff' + docContent], { type: 'application/msword;charset=utf-8' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'modelos-carta-de-apresentação-vocepodetudo.doc';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    });

    // Download Material 6: Cronograma de Estudos para Concursos
    document.getElementById('btn-download-cronograma')?.addEventListener('click', () => {
      const csvContent = `DIA DA SEMANA;DISCIPLINA;TÓPICO / EDITAL;TEMPO PLANEJADO (MIN);TEMPO REAL (MIN);QUESTÕES RESOLVIDAS;ACERTOS (%);STATUS REVISÃO (24h/7d)
Segunda-feira;Língua Portuguesa;Interpretação de Texto & Sintaxe;90;90;25;88%;OK (24h)
Segunda-feira;Direito Constitucional;Direitos e Garantias Fundamentais;60;60;20;85%;Pendente
Terça-feira;Raciocínio Lógico-Matemático;Porcentagem & Proporcionalidade;90;80;30;80%;OK (24h)
Terça-feira;Informática;Segurança da Informação & Nuvem;60;60;15;93%;OK (24h)
Quarta-feira;Direito Administrativo;Atos Administrativos & Poderes;90;90;20;85%;Pendente
Quarta-feira;Conhecimentos Específicos;Legislação do Órgão / Atendimento;60;60;25;92%;OK (24h)
Quinta-feira;Língua Portuguesa;Crase, Concordância e Regência;90;90;30;86%;Pendente
Quinta-feira;Atualidades / Redação;Prática de Redação Dissertativa;60;60;1 Tema;100%;OK
Sexta-feira;Revisão Geral da Semana;Flashcards & Questões dos Erros;120;110;40;90%;OK (7d)
Sábado;Simulado Oficial;Prova Anterior Completa Cronometrada;240;230;70;84%;Revisar Erros
Domingo;Descanso Ativo;Revisão Leve ou Planejamento Semanal;60;60;0;-;Planejamento Pronto
`;
      const blob = new Blob(['\ufeff' + csvContent], { type: 'text/csv;charset=utf-8' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'planilha-ciclo-estudos-concursos-vocepodetudo.csv';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    });

    document.getElementById('btn-download-contrato')?.addEventListener('click', () => {
      const contratoHtml = `
        <html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
        <head><meta charset='utf-8'><title>Contrato de Prestação de Serviços — Você Pode Tudo</title>
        <style>
          body { font-family: 'Times New Roman', serif; font-size: 12pt; line-height: 1.5; color: #000; margin: 2.5cm; }
          h1 { font-size: 14pt; text-align: center; margin-bottom: 18pt; text-transform: uppercase; }
          p { margin-bottom: 8pt; text-align: justify; }
          .clausula { font-weight: bold; }
          .assinaturas { margin-top: 40pt; display: flex; justify-content: space-between; }
        </style>  <!-- Fonte Oficial Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>
</head>
        <body>
          <div style="font-size:14pt;font-weight:bold;text-align:center;text-transform:uppercase;margin-bottom:16pt;">CONTRATO DE PRESTAÇÃO DE SERVIÇOS</div>
          
          <p><span class='clausula'>CONTRATADA:</span> [NOME DO SEU NEGÓCIO OU SEU NOME COMPLETO], inscrito no CNPJ/CPF nº [00.000.000/0001-00], com sede/endereço em [Cidade/Estado].</p>
          <p><span class='clausula'>CONTRATANTE:</span> [NOME DO CLIENTE OU EMPRESA], inscrito no CPF/CNPJ nº [000.000.000-00], com endereço em [Cidade/Estado].</p>

          <p><span class='clausula'>CLÁUSULA 1ª — DO OBJETO:</span> O presente contrato tem por objeto a prestação dos serviços de [Descrever detalhadamente o serviço a ser feito, ex: criação de identidade visual / manutenção / reforma / consultoria].</p>

          <p><span class='clausula'>CLÁUSULA 2ª — DO VALOR E FORMA DE PAGAMENTO:</span> Pela realização dos serviços contratados, a CONTRATANTE pagará à CONTRATADA o valor total de R$ [Valor, ex: 1.000,00], a ser quitado da seguinte forma:</p>
          <p>a) Entrada de 50% (R$ [Valor]) no ato da assinatura deste contrato;<br>
             b) Restante de 50% (R$ [Valor]) na entrega final e aprovação dos serviços.</p>

          <p><span class='clausula'>CLÁUSULA 3ª — DO PRAZO DE ENTREGA:</span> A CONTRATADA se compromete a entregar os serviços concluídos no prazo de [XX] dias úteis a contar da data de confirmação do pagamento da entrada.</p>

          <p><span class='clausula'>CLÁUSULA 4ª — DAS REVISÕES:</span> O valor acordado inclui até [2 ou 3] rodadas de alterações ou ajustes solicitados pela CONTRATANTE. Alterações que fujam ao escopo inicial serão orçadas à parte.</p>

          <p><span class='clausula'>CLÁUSULA 5ª — DA RESCISÃO:</span> Em caso de desistência imotivada pela CONTRATANTE após o início dos trabalhos, a entrada paga não será devolvida, visando cobrir os custos e horas já despendidas.</p>

          <p>E, por estarem justos e acordados, assinam o presente contrato em 2 (duas) vias de igual teor.</p>

          <p style='margin-top: 30pt;'>[Cidade - UF], [Dia] de [Mês] de [Ano].</p>

          <p style='margin-top: 40pt;'>____________________________________________<br>CONTRATADA: [Seu Nome / MEI]</p>
          <p style='margin-top: 30pt;'>____________________________________________<br>CONTRATANTE: [Nome do Cliente]</p></body></html>
      `;
      triggerDownload(contratoHtml, 'modelo_contrato_prestacao_servicos_mei.doc', 'application/msword;charset=utf-8');
    });

    // Inscrição Newsletter Materiais
    document.getElementById('materials-newsletter-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const email = document.getElementById('materials-email')?.value.trim();
      const feedback = document.getElementById('materials-newsletter-feedback');
      if (!email) return;

      try {
        const res = await fetch('api/newsletter.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email, source: 'materiais_gratuitos' })
        });
        const data = await res.json();
        if (feedback) {
          feedback.classList.remove('hidden');
          feedback.className = res.ok && data.success ? 'text-xs font-bold text-amber-300 mt-2' : 'text-xs font-bold text-rose-300 mt-2';
          feedback.textContent = data.message || 'Cadastro realizado com sucesso!';
        }
      } catch (err) {
        if (feedback) {
          feedback.classList.remove('hidden');
          feedback.className = 'text-xs font-bold text-rose-300 mt-2';
          feedback.textContent = 'Erro ao processar inscrição.';
        }
      }
    });

    
    // Controle Drawer Mobile
    const mobileToggle = document.getElementById('btn-mobile-nav-toggle');
    const mobileDrawer = document.getElementById('mobile-nav-drawer');
    const mobileClose = document.getElementById('btn-close-mobile-drawer');

    if (mobileToggle && mobileDrawer) {
      mobileToggle.addEventListener('click', () => {
        mobileDrawer.classList.remove('hidden');
      });
    }
    if (mobileClose && mobileDrawer) {
      mobileClose.addEventListener('click', () => {
        mobileDrawer.classList.add('hidden');
      });
    }
    if (mobileDrawer) {
      mobileDrawer.addEventListener('click', (e) => {
        if (e.target === mobileDrawer) mobileDrawer.classList.add('hidden');
      });
    }

    // Filtro por Categoria de Recursos e Softwares
    const filterButtons = document.querySelectorAll('.filter-tab-btn');
    const downloadCards = document.querySelectorAll('.download-card');

    filterButtons.forEach(btn => {
      btn.addEventListener('click', () => {
        const filter = btn.getAttribute('data-filter');

        // Atualizar estilos dos botões de filtro
        filterButtons.forEach(b => {
          b.classList.remove('bg-emerald-600', 'text-white', 'shadow-xs', 'font-black');
          b.classList.add('bg-white', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-200', 'font-bold');
        });
        btn.classList.add('bg-emerald-600', 'text-white', 'shadow-xs', 'font-black');
        btn.classList.remove('bg-white', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-200', 'font-bold');

        // Filtrar cards
        downloadCards.forEach(card => {
          const category = card.getAttribute('data-category');
          if (filter === 'all' || category === filter) {
            card.classList.remove('hidden');
          } else {
            card.classList.add('hidden');
          }
        });

        if (window.lucide) window.lucide.createIcons();
      });
    });

    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) window.lucide.createIcons();
    });

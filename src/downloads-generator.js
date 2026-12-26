'use strict';

(() => {
  const MATERIALS = {
    curriculo: {
      title: 'Modelo de Currículo ATS Estruturado',
      filename: 'modelo_curriculo_ats_vocepodetudo.doc',
      mimeType: 'application/msword;charset=utf-8',
      kind: 'doc',
      tip: 'Abra no Word, LibreOffice Writer ou Google Docs para editar.',
      content: `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head><meta charset="utf-8"><title>Modelo de Currículo ATS — Você Pode Tudo</title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.45; color: #111; margin: 2cm; }
  h1 { font-size: 16pt; margin-bottom: 4pt; color: #002776; text-transform: uppercase; }
  h2 { font-size: 11.5pt; border-bottom: 1.5pt solid #005e24; padding-bottom: 2pt; margin-top: 14pt; margin-bottom: 6pt; color: #005e24; text-transform: uppercase; }
  p { margin: 0 0 5pt 0; }
  ul { margin: 3pt 0 6pt 0; padding-left: 18pt; }
  li { margin-bottom: 3pt; }
  .contato { font-size: 10pt; color: #444; margin-bottom: 12pt; }
  .cargo { font-weight: bold; }
  .empresa-data { font-style: italic; color: #555; }
</style>
</head>
<body>
  <h1>[SEU NOME COMPLETO]</h1>
  <div class="contato">Cidade, Estado | (XX) 9XXXX-XXXX | seuemail@email.com | linkedin.com/in/seuperfil</div>

  <h2>Objetivo Profissional</h2>
  <p>Profissional focado em [Sua Área de Atuação, ex: Assistente Administrativo / Desenvolvedor Júnior / Atendimento], com sólida capacitação prática e certificações em [Cursos Relevantes]. Busco contribuir para o crescimento dos processos e alcance de metas da empresa.</p>

  <h2>Resumo de Qualificações</h2>
  <ul>
    <li>Capacitação profissional concluída com certificação oficial em [Curso Principal].</li>
    <li>Domínio prático de ferramentas como Excel, Pacote Office, Google Workspace e [Outra Ferramenta].</li>
    <li>Habilidade comprovada em comunicação interpessoal, organização e solução de problemas com agilidade.</li>
  </ul>

  <h2>Histórico Profissional</h2>
  <p><span class="cargo">[Nome do Cargo ou Função]</span> — <span class="empresa-data">[Nome da Empresa] (Mês/Ano – Mês/Ano ou Atual)</span></p>
  <ul>
    <li>Responsável por [Descreva a principal atividade realizada com foco em resultado].</li>
    <li>Implementou melhorias em [Processo/Atendimento/Rotina], reduzindo erros e otimizando o fluxo de trabalho.</li>
  </ul>

  <h2>Formação Acadêmica</h2>
  <p><strong>[Seu Grau de Ensino, ex: Ensino Médio Completo / Graduação em Curso]</strong><br>[Nome da Instituição de Ensino] — Conclusão em [Ano]</p>

  <h2>Cursos e Certificações</h2>
  <ul>
    <li><strong>[Nome do Curso Gratuito com Certificado]</strong> — [Instituição, ex: Fundação Bradesco / EV.G] (Carga horária: XX horas)</li>
    <li><strong>Informática &amp; Produtividade</strong> — Portal Você Pode Tudo</li>
  </ul>
</body></html>`
    },

    planilha: {
      title: 'Planilha de Fluxo de Caixa Pessoal & MEI',
      filename: 'planilha_financas_mei_vocepodetudo.csv',
      mimeType: 'text/csv;charset=utf-8',
      kind: 'csv',
      tip: 'Abra no Excel, Google Planilhas ou LibreOffice Calc.',
      content:
        'Data;Tipo;Categoria;Descrição;Valor (R$);Forma de Pagamento;Status\n' +
        '01/11/2026;Entrada;Vendas;Venda de produto/serviço;150,00;Pix;Recebido\n' +
        '02/11/2026;Saída;Custo Fixo;Conta de Luz / Internet;120,00;Boleto;Pago\n' +
        '03/11/2026;Saída;Matéria-prima;Compra de materiais;85,50;Cartão;Pago\n' +
        '05/11/2026;Entrada;Serviços;Consultoria / Atendimento;300,00;Dinheiro;Recebido\n' +
        '10/11/2026;Saída;DAS MEI;Guia mensal do MEI;75,00;Pix;Agendado\n'
    },

    checklist: {
      title: 'Checklist Oficial de Preparação para Entrevista',
      filename: 'checklist_entrevista_vocepodetudo.txt',
      mimeType: 'text/plain;charset=utf-8',
      kind: 'txt',
      tip: 'Use "Ver / PDF" para imprimir ou salvar como PDF.',
      content: `CHECKLIST OFICIAL: 20 PONTOS ESSENCIAIS PARA SUA ENTREVISTA DE EMPREGO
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
[ ] 20. Continuar se capacitando no Você Pode Tudo!`
    },

    contrato: {
      title: 'Modelo de Contrato de Prestação de Serviços (MEI)',
      filename: 'modelo_contrato_prestacao_servicos_mei.doc',
      mimeType: 'application/msword;charset=utf-8',
      kind: 'doc',
      tip: 'Preencha os campos entre colchetes e salve em PDF para assinatura.',
      content: `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head><meta charset="utf-8"><title>Contrato de Prestação de Serviços — Você Pode Tudo</title>
<style>
  body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.5; color: #000; margin: 2.5cm; }
  h1 { font-size: 14pt; text-align: center; margin-bottom: 18pt; text-transform: uppercase; }
  p { margin-bottom: 8pt; text-align: justify; }
  .clausula { font-weight: bold; }
</style>
</head>
<body>
  <h1>CONTRATO DE PRESTAÇÃO DE SERVIÇOS</h1>

  <p><span class="clausula">CONTRATADA:</span> [NOME DO SEU NEGÓCIO OU SEU NOME COMPLETO], inscrito no CNPJ/CPF nº [00.000.000/0001-00], com sede/endereço em [Cidade/Estado].</p>
  <p><span class="clausula">CONTRATANTE:</span> [NOME DO CLIENTE OU EMPRESA], inscrito no CPF/CNPJ nº [000.000.000-00], com endereço em [Cidade/Estado].</p>

  <p><span class="clausula">CLÁUSULA 1ª — DO OBJETO:</span> O presente contrato tem por objeto a prestação dos serviços de [Descrever detalhadamente o serviço a ser feito, ex: criação de identidade visual / manutenção / reforma / consultoria].</p>

  <p><span class="clausula">CLÁUSULA 2ª — DO VALOR E FORMA DE PAGAMENTO:</span> Pela realização dos serviços contratados, a CONTRATANTE pagará à CONTRATADA o valor total de R$ [Valor, ex: 1.000,00], a ser quitado da seguinte forma:</p>
  <p>a) Entrada de 50% (R$ [Valor]) no ato da assinatura deste contrato;<br>
     b) Restante de 50% (R$ [Valor]) na entrega final e aprovação dos serviços.</p>

  <p><span class="clausula">CLÁUSULA 3ª — DO PRAZO DE ENTREGA:</span> A CONTRATADA se compromete a entregar os serviços concluídos no prazo de [XX] dias úteis a contar da data de confirmação do pagamento da entrada.</p>

  <p><span class="clausula">CLÁUSULA 4ª — DAS REVISÕES:</span> O valor acordado inclui até [2 ou 3] rodadas de alterações ou ajustes solicitados pela CONTRATANTE. Alterações que fujam ao escopo inicial serão orçadas à parte.</p>

  <p><span class="clausula">CLÁUSULA 5ª — DA RESCISÃO:</span> Em caso de desistência imotivada pela CONTRATANTE após o início dos trabalhos, a entrada paga não será devolvida, visando cobrir os custos e horas já despendidas.</p>

  <p>E, por estarem justos e acordados, assinam o presente contrato em 2 (duas) vias de igual teor.</p>

  <p style="margin-top: 28pt;">[Cidade - UF], [Dia] de [Mês] de [Ano].</p>

  <p style="margin-top: 36pt;">____________________________________________<br>CONTRATADA: [Seu Nome / MEI]</p>
  <p style="margin-top: 28pt;">____________________________________________<br>CONTRATANTE: [Nome do Cliente]</p>
</body></html>`
    },

    carta: {
      title: '3 Modelos de Carta de Apresentação Profissional',
      filename: 'modelos-carta-de-apresentacao-vocepodetudo.doc',
      mimeType: 'application/msword;charset=utf-8',
      kind: 'doc',
      tip: 'Contém 3 modelos prontos: Experiente, Primeiro Emprego e Transição de Carreira.',
      content: `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head><meta charset="utf-8"><title>Modelos de Carta de Apresentação — Você Pode Tudo</title>
<style>
  body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; line-height: 1.55; color: #222; margin: 2cm; }
  h1 { color: #002776; border-bottom: 2px solid #009639; padding-bottom: 6px; font-size: 15pt; margin-bottom: 8px; }
  h2 { color: #005e24; margin-top: 20pt; font-size: 12pt; }
  .box { background: #f8fafc; border-left: 4px solid #009639; padding: 12px 14px; margin: 10px 0; }
</style>
</head>
<body>
  <h1>MODELOS DE CARTA DE APRESENTAÇÃO PROFISSIONAL</h1>
  <p><em>Curadoria Oficial Você Pode Tudo (vocepodetudo.com)</em></p>

  <h2>MODELO 1: PROFISSIONAL EM BUSCA DE RECOLOCAÇÃO / EXPERIENTE</h2>
  <div class="box">
    <p>Prezada equipe de recrutamento da [Nome da Empresa],</p>
    <p>Escrevo com grande entusiasmo para manifestar meu interesse na oportunidade de [Nome do Cargo], divulgada recentemente. Acompanho a trajetória da [Nome da Empresa] e me identifico plenamente com seus valores de inovação e excelência.</p>
    <p>Com sólida vivência na área de [Sua Área], desenvolvi competências estratégicas em [Citar 2 ou 3 habilidades ou ferramentas principais]. Em minha última experiência na [Empresa Anterior], fui responsável por [Citar uma conquista real ou resultado mensurável, ex: otimizar processos em 20%].</p>
    <p>Acredito que meu perfil proativo e foco em resultados agregará valor imediato à equipe. Meu currículo segue em anexo para apreciação e estou à disposição para uma entrevista.</p>
    <p>Atenciosamente,<br><strong>[Seu Nome Completo]</strong><br>[Telefone com DDD] | [Seu E-mail] | [Link do LinkedIn]</p>
  </div>

  <h2>MODELO 2: PRIMEIRO EMPREGO / JOVEM APRENDIZ / ESTÁGIO</h2>
  <div class="box">
    <p>Prezado(a) Gestor(a) de Recursos Humanos,</p>
    <p>Meu nome é [Seu Nome], tenho [Sua Idade] anos e busco uma oportunidade para iniciar minha trajetória profissional na [Nome da Empresa] como [Jovem Aprendiz / Estagiário / Assistente].</p>
    <p>Atualmente estou cursando [Seu Curso ou Ensino Médio] na instituição [Nome da Instituição]. Recentemente concluí os cursos de qualificação em [Nome dos Cursos Feitos, ex: Pacote Office, Informática, Atendimento ao Cliente], o que me proporcionou uma sólida base técnica e organização.</p>
    <p>Destaco minha facilidade de aprendizado, pontualidade e vontade de crescer junto à empresa. Agradeço desde já pela atenção e oportunidade de participar do processo seletivo.</p>
    <p>Cordialmente,<br><strong>[Seu Nome Completo]</strong><br>[Telefone com DDD] | [Seu E-mail]</p>
  </div>

  <h2>MODELO 3: TRANSIÇÃO DE CARREIRA</h2>
  <div class="box">
    <p>Prezado(a) Recrutador(a) da [Nome da Empresa],</p>
    <p>Estou em transição planejada para a área de [Nova Área de Atuação] e venho me candidatar à vaga de [Nome da Vaga]. Ao longo dos últimos [X] anos atuando com [Área Anterior], desenvolvi habilidades transferíveis essenciais como [ex: organização, negociação, análise de dados e atendimento ao cliente].</p>
    <p>Para consolidar essa mudança, concluí capacitações práticas e certificadas em [Citar 2 cursos ou projetos recentes], aplicando os conhecimentos em [Projeto Prático / Portfólio / Voluntariado].</p>
    <p>Será uma satisfação conversar sobre como minha maturidade profissional somada à minha formação atual pode contribuir com os resultados da [Nome da Empresa].</p>
    <p>Atenciosamente,<br><strong>[Seu Nome Completo]</strong><br>[Telefone com DDD] | [Seu E-mail] | [Link do LinkedIn]</p>
  </div>
</body></html>`
    },

    cronograma: {
      title: 'Planilha de Ciclo de Estudos para Concursos',
      filename: 'planilha-ciclo-estudos-concursos-vocepodetudo.csv',
      mimeType: 'text/csv;charset=utf-8',
      kind: 'csv',
      tip: 'Importe no Excel ou Google Planilhas para acompanhar suas horas líquidas.',
      content: `DIA DA SEMANA;DISCIPLINA;TÓPICO / EDITAL;TEMPO PLANEJADO (MIN);TEMPO REAL (MIN);QUESTÕES RESOLVIDAS;ACERTOS (%);STATUS REVISÃO (24h/7d)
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
`
    },

    abnt: {
      title: 'Modelo de Trabalho Acadêmico & TCC (Normas ABNT)',
      filename: 'modelo_trabalho_tcc_abnt_vocepodetudo.doc',
      mimeType: 'application/msword;charset=utf-8',
      kind: 'doc',
      tip: 'Estruturado na NBR 14724 (margens 3cm/2cm, fonte 12pt, espaçamento 1,5).',
      content: `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head><meta charset="utf-8"><title>Modelo Trabalho Acadêmico ABNT — Você Pode Tudo</title>
<style>
  @page { size: A4; margin: 3cm 2cm 2cm 3cm; }
  body { font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.5; color: #000; margin: 3cm 2cm 2cm 3cm; }
  .center { text-align: center; }
  .upper { text-transform: uppercase; font-weight: bold; }
  .page-break { page-break-after: always; }
  h2 { font-size: 12pt; text-transform: uppercase; font-weight: bold; margin-top: 18pt; margin-bottom: 10pt; }
  p { text-align: justify; text-indent: 1.25cm; margin: 0 0 8pt 0; }
  p.no-indent { text-indent: 0; }
  .citacao { margin-left: 4cm; font-size: 10pt; line-height: 1.15; text-indent: 0; }
  .ref { text-align: left; text-indent: 0; line-height: 1.15; margin-bottom: 10pt; }
</style>
</head>
<body>
  <div class="center page-break">
    <p class="center no-indent upper">[NOME DA INSTITUIÇÃO DE ENSINO]</p>
    <p class="center no-indent upper">[NOME DO CURSO]</p>
    <p class="center no-indent upper" style="margin-top: 60pt;">[SEU NOME COMPLETO]</p>
    <p class="center no-indent upper" style="margin-top: 110pt; font-size: 14pt;">[TÍTULO DO TRABALHO OU TCC]</p>
    <p class="center no-indent" style="margin-top: 6pt;">[Subtítulo, se houver]</p>
    <p class="center no-indent" style="margin-top: 160pt;">[Cidade - UF]<br>[Ano]</p>
  </div>

  <h2>RESUMO</h2>
  <p class="no-indent">Este trabalho apresenta [objetivo principal da pesquisa], desenvolvido por meio de [metodologia utilizada]. Os resultados demonstram [principais conclusões]. Conclui-se que [síntese final].</p>
  <p class="no-indent"><strong>Palavras-chave:</strong> Palavra 1. Palavra 2. Palavra 3.</p>

  <h2>1 INTRODUÇÃO</h2>
  <p>Contextualize o tema do trabalho, apresente o problema de pesquisa, a justificativa e os objetivos gerais e específicos de forma clara e objetiva.</p>

  <h2>2 DESENVOLVIMENTO</h2>
  <p>Apresente a fundamentação teórica, a metodologia e a análise dos dados. Para citações diretas com mais de 3 linhas, utilize recuo de 4 cm, fonte 10pt e espaçamento simples:</p>
  <p class="citacao">Exemplo de citação direta longa conforme a ABNT NBR 10520, sem aspas, com recuo de 4 cm da margem esquerda e fonte menor que a do texto principal (SOBRENOME, 2026, p. 45).</p>

  <h2>3 CONCLUSÃO</h2>
  <p>Retome os objetivos apresentados na introdução, sintetize os principais achados e indique sugestões para pesquisas futuras.</p>

  <h2>REFERÊNCIAS</h2>
  <p class="ref">SOBRENOME, Nome. <strong>Título da obra</strong>: subtítulo. Edição. Cidade: Editora, 2026.</p>
  <p class="ref">ASSOCIAÇÃO BRASILEIRA DE NORMAS TÉCNICAS. <strong>NBR 14724</strong>: Informação e documentação — Trabalhos acadêmicos — Apresentação. Rio de Janeiro, 2011.</p>
</body></html>`
    },

    vagas: {
      title: 'Planilha de Controle de Candidaturas & Vagas',
      filename: 'planilha_controle_candidaturas_vagas_vocepodetudo.csv',
      mimeType: 'text/csv;charset=utf-8',
      kind: 'csv',
      tip: 'Acompanhe todas as suas candidaturas no Excel ou Google Planilhas.',
      content: `Data Envio;Empresa;Cargo / Vaga;Plataforma;Modalidade;Salário Estimado;Status Atual;Próxima Etapa / Follow-up;Observações
01/11/2026;Empresa Exemplo A;Assistente Administrativo;Gupy;Híbrido;R$ 2.200,00;Entrevista RH;Enviar agradecimento;Pediram Excel intermediário
03/11/2026;Empresa Exemplo B;Atendimento ao Cliente;LinkedIn;Remoto;R$ 1.950,00;Currículo Enviado;Cobrar retorno em 7 dias;Vaga 100% home office
05/11/2026;Empresa Exemplo C;Jovem Aprendiz;InfoJobs;Presencial;R$ 1.100,00;Teste Online;Concluir teste até sexta;Foco em comunicação
`
    },

    demissao: {
      title: 'Carta de Pedido de Demissão (Com e Sem Aviso Prévio)',
      filename: 'modelo_carta_pedido_demissao_clt_vocepodetudo.doc',
      mimeType: 'application/msword;charset=utf-8',
      kind: 'doc',
      tip: 'Contém 2 modelos: cumprindo aviso prévio de 30 dias ou pedindo dispensa imediata.',
      content: `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head><meta charset="utf-8"><title>Carta de Pedido de Demissão — Você Pode Tudo</title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; font-size: 11.5pt; line-height: 1.55; color: #111; margin: 2.5cm; }
  h1 { font-size: 14pt; color: #002776; border-bottom: 2px solid #009639; padding-bottom: 6pt; }
  h2 { font-size: 12pt; color: #005e24; margin-top: 22pt; }
  .box { border: 1px solid #cbd5e1; padding: 14pt; margin-top: 8pt; }
</style>
</head>
<body>
  <h1>MODELOS DE CARTA DE PEDIDO DE DEMISSÃO (CLT)</h1>

  <h2>MODELO 1: CUMPRINDO AVISO PRÉVIO DE 30 DIAS</h2>
  <div class="box">
    <p>À [Nome da Empresa],</p>
    <p>Por razões de ordem pessoal/profissional, venho comunicar formalmente meu pedido de demissão do cargo de [Seu Cargo], que ocupo desde [Data de Admissão].</p>
    <p>Informo que cumprirei o aviso prévio legal de 30 (trinta) dias, encerrando minhas atividades em [Data do Último Dia de Trabalho]. Agradeço pela oportunidade e pelo aprendizado durante o período em que fiz parte da equipe.</p>
    <p style="margin-top: 24pt;">[Cidade - UF], [Dia] de [Mês] de [Ano].</p>
    <p style="margin-top: 30pt;">____________________________________________<br>[Seu Nome Completo] — CPF: [000.000.000-00]</p>
  </div>

  <h2>MODELO 2: SOLICITANDO DISPENSA DO AVISO PRÉVIO (DESLIGAMENTO IMEDIATO)</h2>
  <div class="box">
    <p>À [Nome da Empresa],</p>
    <p>Venho por meio desta formalizar meu pedido de demissão do cargo de [Seu Cargo], por motivos pessoais/profissionais, com desligamento imediato a partir de [Data de Hoje].</p>
    <p>Solicito, respeitosamente, a dispensa do cumprimento do aviso prévio, declarando ciência das regras previstas na CLT quanto ao desligamento a pedido. Agradeço pela confiança e parceria ao longo do meu período na empresa.</p>
    <p style="margin-top: 24pt;">[Cidade - UF], [Dia] de [Mês] de [Ano].</p>
    <p style="margin-top: 30pt;">____________________________________________<br>[Seu Nome Completo] — CPF: [000.000.000-00]</p>
  </div>
</body></html>`
    }
  };

  let toastTimer = null;
  let activePreviewKey = null;

  function normalizeText(str) {
    return (str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '');
  }

  function showToast(message) {
    const toast = document.getElementById('download-toast');
    const toastText = document.getElementById('download-toast-text');
    if (!toast || !toastText) return;
    toastText.textContent = message;
    toast.classList.remove('hidden');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.classList.add('hidden');
    }, 3800);
  }

  function triggerDownload(material, btnEl) {
    const needsBom = material.kind === 'csv' || material.kind === 'doc';
    const payload = needsBom ? '\uFEFF' + material.content : material.content;
    const blob = new Blob([payload], { type: material.mimeType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = material.filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);

    if (btnEl) {
      const labelSpan = btnEl.querySelector('span:last-child');
      if (labelSpan) {
        const originalText = labelSpan.dataset.originalText || labelSpan.textContent;
        labelSpan.dataset.originalText = originalText;
        labelSpan.textContent = 'Baixado ✓';
        setTimeout(() => {
          labelSpan.textContent = originalText;
        }, 2000);
      }
    }

    showToast(`${material.title} baixado! ${material.tip}`);
  }

  // Bind botões de download
  const downloadBindings = [
    ['btn-download-curriculo', 'curriculo'],
    ['btn-download-planilha', 'planilha'],
    ['btn-download-checklist', 'checklist'],
    ['btn-download-contrato', 'contrato'],
    ['btn-download-carta', 'carta'],
    ['btn-download-cronograma', 'cronograma'],
    ['btn-download-abnt', 'abnt'],
    ['btn-download-vagas', 'vagas'],
    ['btn-download-demissao', 'demissao']
  ];

  downloadBindings.forEach(([id, key]) => {
    const btn = document.getElementById(id);
    if (btn && MATERIALS[key]) {
      btn.addEventListener('click', () => triggerDownload(MATERIALS[key], btn));
    }
  });

  // Modal de Pré-visualização
  const modal = document.getElementById('download-preview-modal');
  const modalTitle = document.getElementById('preview-modal-title');
  const modalSubtitle = document.getElementById('preview-modal-subtitle');
  const modalBody = document.getElementById('preview-modal-body');
  const btnCloseModal = document.getElementById('btn-close-preview-modal');
  const btnPreviewCopy = document.getElementById('btn-preview-copy');
  const btnPreviewPrint = document.getElementById('btn-preview-print');
  const btnPreviewDownload = document.getElementById('btn-preview-download');

  function extractPlainText(material) {
    if (material.kind !== 'doc') return material.content;
    const parser = new DOMParser();
    const doc = parser.parseFromString(material.content, 'text/html');
    return (doc.body && doc.body.innerText ? doc.body.innerText : doc.body?.textContent || '').trim();
  }

  function renderCsvPreview(csvText) {
    const rows = csvText.trim().split(/\r?\n/).map(line => line.split(';'));
    const wrapper = document.createElement('div');
    wrapper.className = 'overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900';
    const table = document.createElement('table');
    table.className = 'w-full text-left border-collapse text-xs';

    rows.forEach((cols, rowIndex) => {
      const tr = document.createElement('tr');
      tr.className = rowIndex === 0
        ? 'bg-emerald-600 text-white font-bold'
        : 'border-t border-slate-200 dark:border-slate-800 odd:bg-slate-50/70 dark:odd:bg-slate-800/40';
      cols.forEach(cell => {
        const el = document.createElement(rowIndex === 0 ? 'th' : 'td');
        el.className = 'px-3 py-2 whitespace-nowrap';
        el.textContent = cell;
        tr.appendChild(el);
      });
      table.appendChild(tr);
    });

    wrapper.appendChild(table);
    return wrapper;
  }

  function openPreview(key) {
    const material = MATERIALS[key];
    if (!material || !modal || !modalBody) return;
    activePreviewKey = key;

    if (modalTitle) modalTitle.textContent = material.title;
    if (modalSubtitle) modalSubtitle.textContent = `${material.filename} — ${material.tip}`;
    modalBody.textContent = '';

    if (material.kind === 'csv') {
      modalBody.appendChild(renderCsvPreview(material.content));
    } else if (material.kind === 'txt') {
      const pre = document.createElement('pre');
      pre.className = 'whitespace-pre-wrap font-mono text-xs leading-relaxed bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800';
      pre.textContent = material.content;
      modalBody.appendChild(pre);
    } else {
      const iframe = document.createElement('iframe');
      iframe.title = material.title;
      iframe.setAttribute('sandbox', '');
      iframe.className = 'w-full h-[55vh] rounded-xl border border-slate-200 dark:border-slate-700 bg-white';
      iframe.srcdoc = material.content;
      modalBody.appendChild(iframe);
    }

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
  }

  function closePreview() {
    if (!modal) return;
    modal.classList.add('hidden');
    document.body.style.overflow = '';
    activePreviewKey = null;
  }

  document.querySelectorAll('.btn-preview-material').forEach(btn => {
    btn.addEventListener('click', () => {
      openPreview(btn.getAttribute('data-preview'));
    });
  });

  btnCloseModal?.addEventListener('click', closePreview);
  modal?.addEventListener('click', (e) => {
    if (e.target === modal) closePreview();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
      closePreview();
    }
  });

  btnPreviewDownload?.addEventListener('click', () => {
    if (activePreviewKey && MATERIALS[activePreviewKey]) {
      triggerDownload(MATERIALS[activePreviewKey], btnPreviewDownload);
    }
  });

  btnPreviewCopy?.addEventListener('click', async () => {
    if (!activePreviewKey || !MATERIALS[activePreviewKey]) return;
    try {
      const text = extractPlainText(MATERIALS[activePreviewKey]);
      await navigator.clipboard.writeText(text);
      showToast('Conteúdo copiado para a área de transferência!');
    } catch {
      showToast('Não foi possível copiar automaticamente. Use o botão Baixar.');
    }
  });

  btnPreviewPrint?.addEventListener('click', () => {
    if (!activePreviewKey || !MATERIALS[activePreviewKey]) return;
    const material = MATERIALS[activePreviewKey];
    const printWin = window.open('', '_blank', 'width=860,height=720');
    if (!printWin) {
      showToast('Permita pop-ups para imprimir ou salvar em PDF.');
      return;
    }
    if (material.kind === 'doc') {
      printWin.document.write(material.content);
    } else {
      const escaped = material.content
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
      printWin.document.write(`<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>${material.title}</title><style>body{font-family:Arial,sans-serif;padding:24px;color:#111;}pre{white-space:pre-wrap;font-family:monospace;font-size:12px;line-height:1.5;}</style></head><body><h2>${material.title}</h2><pre>${escaped}</pre></body></html>`);
    }
    printWin.document.close();
    printWin.focus();
    setTimeout(() => printWin.print(), 250);
  });

  // Busca + Filtro por Categoria + Contadores Dinâmicos
  const filterButtons = Array.from(document.querySelectorAll('.filter-tab-btn'));
  const downloadCards = Array.from(document.querySelectorAll('.download-card'));
  const searchInput = document.getElementById('downloads-search');
  const searchClearBtn = document.getElementById('downloads-search-clear');
  const countLabel = document.getElementById('downloads-count-label');
  const emptyState = document.getElementById('downloads-empty-state');
  const resetBtn = document.getElementById('btn-reset-downloads-filter');

  let activeFilter = 'all';

  const cardIndex = downloadCards.map(card => ({
    el: card,
    category: card.getAttribute('data-category') || 'all',
    searchText: normalizeText(card.textContent)
  }));

  function applyFilters() {
    const query = normalizeText(searchInput?.value.trim() || '');
    if (searchClearBtn) {
      searchClearBtn.classList.toggle('hidden', query.length === 0);
    }

    const counts = { all: 0, apps: 0, docs: 0, sheets: 0 };
    let visibleCount = 0;

    cardIndex.forEach(item => {
      const matchesSearch = !query || item.searchText.includes(query);
      if (matchesSearch) {
        counts.all += 1;
        if (counts[item.category] !== undefined) counts[item.category] += 1;
      }

      const matchesCategory = activeFilter === 'all' || item.category === activeFilter;
      const shouldShow = matchesSearch && matchesCategory;
      item.el.classList.toggle('hidden', !shouldShow);
      if (shouldShow) visibleCount += 1;
    });

    document.querySelectorAll('.filter-count').forEach(badge => {
      const key = badge.getAttribute('data-count-for');
      if (key && counts[key] !== undefined) {
        badge.textContent = String(counts[key]);
      }
    });

    if (countLabel) {
      if (visibleCount === 0) {
        countLabel.textContent = 'Nenhum recurso corresponde aos filtros atuais.';
      } else if (query) {
        countLabel.textContent = `Mostrando ${visibleCount} ${visibleCount === 1 ? 'recurso encontrado' : 'recursos encontrados'} para "${searchInput.value.trim()}".`;
      } else {
        countLabel.textContent = `Exibindo ${visibleCount} de ${cardIndex.length} recursos gratuitos disponíveis.`;
      }
    }

    if (emptyState) {
      emptyState.classList.toggle('hidden', visibleCount > 0);
    }
  }

  filterButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      activeFilter = btn.getAttribute('data-filter') || 'all';

      filterButtons.forEach(b => {
        const isActive = b === btn;
        b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        b.classList.toggle('bg-emerald-600', isActive);
        b.classList.toggle('text-white', isActive);
        b.classList.toggle('shadow-xs', isActive);
        b.classList.toggle('font-black', isActive);

        b.classList.toggle('bg-white', !isActive);
        b.classList.toggle('dark:bg-slate-800', !isActive);
        b.classList.toggle('text-slate-700', !isActive);
        b.classList.toggle('dark:text-slate-200', !isActive);
        b.classList.toggle('font-bold', !isActive);

        const badge = b.querySelector('.filter-count');
        if (badge) {
          badge.classList.toggle('bg-white/20', isActive);
          badge.classList.toggle('text-white', isActive);
          badge.classList.toggle('bg-slate-100', !isActive);
          badge.classList.toggle('dark:bg-slate-700', !isActive);
          badge.classList.toggle('text-slate-600', !isActive);
          badge.classList.toggle('dark:text-slate-300', !isActive);
        }
      });

      applyFilters();
    });
  });

  searchInput?.addEventListener('input', applyFilters);

  searchClearBtn?.addEventListener('click', () => {
    if (searchInput) {
      searchInput.value = '';
      searchInput.focus();
    }
    applyFilters();
  });

  document.querySelectorAll('.quick-tag-btn').forEach(tagBtn => {
    tagBtn.addEventListener('click', () => {
      const q = tagBtn.getAttribute('data-query') || '';
      if (searchInput) {
        searchInput.value = q;
      }
      if (activeFilter !== 'all') {
        filterButtons[0]?.click();
      } else {
        applyFilters();
      }
    });
  });

  resetBtn?.addEventListener('click', () => {
    if (searchInput) searchInput.value = '';
    filterButtons[0]?.click();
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
    } catch {
      if (feedback) {
        feedback.classList.remove('hidden');
        feedback.className = 'text-xs font-bold text-rose-300 mt-2';
        feedback.textContent = 'Erro ao processar inscrição.';
      }
    }
  });

  document.addEventListener('DOMContentLoaded', () => {
    applyFilters();
    if (window.lucide) window.lucide.createIcons();
  });
})();

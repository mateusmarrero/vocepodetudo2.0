<?php
/**
 * includes/footer-publico.php
 * Rodapé público padronizado do Portal Você Pode Tudo (espelhado de index.html).
 */
?>
  <footer class="bg-white dark:bg-slate-900 border-t-2 border-slate-200 dark:border-slate-800 pt-12 pb-24 sm:pb-12 mt-12 transition-colors">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 pb-10 border-b border-slate-200 dark:border-slate-800">

        <!-- Coluna 1: Sobre o Projeto -->
        <div class="lg:col-span-2 space-y-3">
          <div class="flex items-center gap-3">
            <img src="/assets/logo-icon.png" alt="Você Pode Tudo" width="40" height="40" loading="lazy" decoding="async" class="w-10 h-auto object-contain drop-shadow-sm">
            <div>
              <span class="text-lg font-black text-[#002776] dark:text-white leading-tight block">Você Pode Tudo</span>
              <span class="text-[10px] uppercase font-bold text-slate-500 dark:text-slate-400 tracking-wider">Conhecimento ao seu alcance</span>
            </div>
          </div>
          <p class="text-xs text-slate-600 dark:text-slate-300 max-w-sm font-medium leading-relaxed">
            Iniciativa aberta de utilidade pública que reúne <span data-stat="total-courses">538</span> cursos com aulas gratuitas (<span data-stat="free-certs">527</span> com certificado gratuito, <span data-stat="paid-certs">6</span> com certificado pago e <span data-stat="audit-courses">5</span> sem certificado) de <span data-stat="total-institutions">55</span> instituições, além de mural de vagas e ferramentas de carreira.
          </p>
          <div class="flex items-center gap-2 pt-1 flex-wrap">
            <a href="https://chat.whatsapp.com/FN9jb73jdKs1UYq0BbIC3j" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#15803d] hover:bg-[#166534] text-white font-black text-xs shadow-xs transition-all" title="Entrar no Grupo do WhatsApp">
              <svg class="w-3.5 h-3.5 fill-current text-white flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
              <span>Grupo VIP WhatsApp</span>
            </a>
          </div>
        </div>

        <!-- Coluna 2: Institucional & Produto -->
        <div>
          <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white mb-3.5">Institucional</h3>
          <ul class="space-y-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
            <li><a href="/sobre" class="hover:text-[#002776] dark:hover:text-white transition-colors">Quem Somos</a></li>
            <li><a href="/politica-editorial" class="hover:text-[#002776] dark:hover:text-white transition-colors">Política Editorial &amp; Equipe</a></li>
            <li><a href="/contato" class="hover:text-[#002776] dark:hover:text-white transition-colors">Fale Conosco</a></li>
            <li><a href="/parcerias" class="hover:text-[#002776] dark:hover:text-white transition-colors">Parcerias</a></li>
            <li><a href="/midia-kit" class="hover:text-[#002776] dark:hover:text-white transition-colors">Mídia Kit</a></li>
            <li><a href="/ja-te-contaram-pcd" class="hover:text-sky-700 font-bold text-sky-800 dark:text-sky-400 transition-colors flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>Já Te Contaram PcD?</a></li>
          </ul>
        </div>

        <!-- Coluna 3: Ferramentas & Conteúdo -->
        <div>
          <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white mb-3.5">Ferramentas &amp; Conteúdo</h3>
          <ul class="space-y-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
            <li><a href="/curriculo" class="hover:text-[#002776] dark:hover:text-white transition-colors">Criador de Currículo ATS</a></li>
            <li><a href="/concursos" class="hover:text-[#002776] dark:hover:text-white transition-colors">Concursos Públicos</a></li>
            <li><a href="/como-estudar-para-concursos" class="hover:text-[#002776] dark:hover:text-white transition-colors">Como Estudar para Concursos</a></li>
            <li><a href="/simulador-entrevista" class="hover:text-[#002776] dark:hover:text-white transition-colors">Simulador de Entrevista STAR</a></li>
            <li><a href="/calculadora-trabalhista" class="hover:text-[#002776] dark:hover:text-white transition-colors">Calculadora Trabalhista CLT</a></li>
            <li><a href="/central-academica" class="hover:text-[#002776] font-bold text-[#002776] dark:text-blue-400 transition-colors">Central Acadêmica (ABNT &amp; Lattes)</a></li>
            <li><a href="/blog" class="hover:text-[#002776] dark:hover:text-white transition-colors">Blog de Carreira</a></li>
            <li><a href="/downloads" class="hover:text-[#002776] dark:hover:text-white transition-colors">Downloads Gratuitos</a></li>
          </ul>
        </div>

        <!-- Coluna 4: Legal & Privacidade -->
        <div>
          <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white mb-3.5">Legal &amp; Privacidade</h3>
          <ul class="space-y-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
            <li><a href="/politica-privacidade" class="hover:text-[#002776] dark:hover:text-white transition-colors">Política de Privacidade</a></li>
            <li><a href="/politica-de-cookies" class="hover:text-[#002776] dark:hover:text-white transition-colors">Política de Cookies</a></li>
            <li><a href="/termos-de-uso" class="hover:text-[#002776] dark:hover:text-white transition-colors">Termos de Uso</a></li>
            <li><a href="/lgpd" class="hover:text-[#002776] dark:hover:text-white transition-colors">Conformidade LGPD</a></li>
            <li><a href="/exclusao-de-dados" class="hover:text-[#002776] dark:hover:text-white transition-colors">Exclusão de Dados</a></li>
          </ul>
        </div>

      </div>

      <!-- Declaração de Independência Institucional e Curadoria -->
      <div class="my-6 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed">
        <p class="font-bold text-slate-800 dark:text-slate-100 mb-1 flex items-center gap-1.5">
          <i data-lucide="shield-alert" class="w-4 h-4 text-[#009639]"></i>
          <span>Aviso de Independência Institucional &amp; Isenção de Vínculos</span>
        </p>
        <p>
          O <strong>Você Pode Tudo (vocepodetudo.com)</strong> é um portal brasileiro de utilidade pública e curadoria independente de oportunidades educacionais e profissionais. <strong>Não somos uma instituição de ensino, não comercializamos vagas e não emitimos certificados em nosso nome.</strong> Todas as marcas, logotipos e nomes de instituições mencionadas (como Fundação Bradesco, Sebrae, MEC / Aprenda Mais, Escola Virtual Gov, Microsoft, Cisco, SENAI, FGV, etc.) pertencem exclusivamente aos seus respectivos titulares de direitos. A menção a tais entidades tem caráter estritamente informativo e de utilidade pública, não implicando parceria comercial, patrocínio societário ou endosso recíproco. O acesso à página da instituição, matrícula e eventual emissão de certificado ocorrem unicamente dentro das plataformas externas de cada instituição responsável.
        </p>
      </div>

      <!-- Barra Inferior -->
      <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500 dark:text-slate-400 font-medium text-center sm:text-left">
        <div>
          © 2026 Você Pode Tudo (vocepodetudo.com) — Em conformidade com a LGPD (Lei nº 13.709/2018).
        </div>
        <div class="flex items-center gap-3 text-xs font-bold text-slate-600 dark:text-slate-300 flex-wrap justify-center sm:justify-end">
          <a href="/como-funciona" class="hover:underline hover:text-[#002776] dark:hover:text-white">Como Funciona</a>
          <span>•</span>
          <a href="/central-de-ajuda" class="hover:underline hover:text-[#002776] dark:hover:text-white">Central de Ajuda</a>
          <span>•</span>
          <a href="/contato" class="hover:underline hover:text-[#002776] dark:hover:text-white">Fale Conosco</a>
          <span>•</span>
          <a href="/politica-editorial" class="hover:underline flex items-center gap-1 hover:text-[#002776] dark:hover:text-white">
            <i data-lucide="book-open-check" class="w-3.5 h-3.5 text-slate-400"></i>
            <span>Diretrizes Editoriais</span>
          </a>
        </div>
      </div>
    </div>
  </footer>

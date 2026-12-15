# 📌 Diretrizes e Regras Permanentes — Portal Você Pode Tudo (VCPDTD)

Este arquivo define os requisitos fundamentais do projeto que devem ser mantidos e preservados em qualquer desenvolvimento futuro.

---

### 1. 🔒 Credenciais Administrativas Oficiais
* **Política de Credenciais:** Credenciais administrativas gerenciadas exclusivamente no painel `/admin` e banco MySQL; nunca versionar senhas aqui.
* **Proibição:** Nunca versionar senhas em texto plano, hashes BCRYPT ou fallbacks hardcoded no repositório, e nunca utilizar senhas padrão fracas (como `admin123`).

---

### 2. 📚 Integridade do Catálogo de Cursos
* A base oficial completa do portal é composta por **155 cursos gratuitos com certificado** das maiores instituições do Brasil e do mundo (Fundação Bradesco, EV.G/Gov.br, Hackers do Bem, Microsoft, Oracle, Cisco, PoCA UFSCar, FGV e USP).
* Toda e qualquer sincronização com banco ou API deve sempre preservar a integridade dos 155 cursos oficiais, nunca permitindo que o catálogo seja truncado por arquivos de teste ou respostas parciais.

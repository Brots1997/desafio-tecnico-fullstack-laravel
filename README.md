# Desafio Técnico — Desenvolvedor Full Stack PHP / Laravel 12

## 1. Objetivo

Este desafio tem como objetivo avaliar sua capacidade de desenvolver uma aplicação web completa, contemplando interface com o usuário, modelagem de banco de dados, regras de negócio, processamento assíncrono por meio de filas, segurança e testes automatizados.

A implementação deverá ser individual. Você terá liberdade para tomar decisões de arquitetura e utilizar as ferramentas que considerar adequadas, respeitando os requisitos deste documento.

## 2. Contexto do desafio

Desenvolva um **Sistema de Solicitação e Processamento de Reembolsos**.

O sistema deverá permitir que um usuário autenticado cadastre solicitações de reembolso de despesas utilizando um formulário de múltiplas etapas (*wizard*). Após a confirmação, cada solicitação deverá ser encaminhada para processamento assíncrono, permitindo que o usuário continue utilizando a aplicação enquanto a análise é executada em segundo plano.

O resultado deverá permanecer disponível para consulta.

## 3. Tecnologias

| Tecnologia | Requisito |
| --- | --- |
| PHP | 8.3 ou superior |
| Framework | Laravel 12 |
| Banco de dados | PostgreSQL ou MySQL |
| Frontend | Blade, Livewire, Vue.js ou React |
| Filas | Laravel Queues com Database ou Redis |
| Testes | PHPUnit ou Pest |
| Versionamento | Git / GitHub |

A escolha das bibliotecas, da arquitetura da aplicação e da estratégia de implementação do frontend é de sua responsabilidade.

O uso de um starter kit de autenticação é permitido.

## 4. Requisitos funcionais

### RF01 — Autenticação e autorização

- Permitir cadastro, login e logout de usuários.
- Restringir as funcionalidades do sistema a usuários autenticados.
- Garantir que cada usuário visualize, altere e processe apenas suas próprias solicitações.

### RF02 — Cadastro de solicitação (Wizard)

O cadastro deverá ser dividido em três etapas.

#### Etapa 1 — Identificação

| Campo | Obrigatório |
| --- | --- |
| Nome do solicitante | Sim |
| CPF | Sim |
| E-mail | Sim |
| Departamento | Sim |
| Justificativa | Sim |

#### Etapa 2 — Despesas

O usuário deverá poder adicionar, editar e remover dinamicamente uma ou mais despesas.

| Campo | Obrigatório |
| --- | --- |
| Categoria | Sim |
| Descrição | Sim |
| Data da despesa | Sim |
| Valor | Sim |
| Número do comprovante | Sim |
| Observações | Não |

- Cada despesa deverá possuir valor positivo, com até duas casas decimais.
- O valor total das despesas deverá ser atualizado automaticamente na interface.
- A solicitação deverá conter pelo menos uma despesa para ser enviada.

Não é necessário implementar upload de arquivos ou integração com serviços externos.

#### Etapa 3 — Revisão e confirmação

- Exibir os dados informados nas etapas anteriores.
- Exibir a relação de despesas e o valor total solicitado.
- Permitir o retorno às etapas anteriores para correções.
- Permitir a confirmação e o envio da solicitação para processamento.

#### Comportamento esperado do Wizard

- Validar os dados de cada etapa antes de avançar, inclusive no servidor.
- Preservar os dados ao navegar entre etapas.
- Salvar solicitações incompletas como rascunhos no banco de dados.
- Permitir que o usuário retome um rascunho após sair da aplicação.
- Impedir o envio de uma solicitação incompleta ou inválida.
- Impedir envios duplicados.
- Impedir a alteração dos dados da solicitação após seu envio para processamento.

### RF03 — Processamento assíncrono

Ao confirmar uma solicitação, a aplicação deverá:

1. Persistir os dados da solicitação e de suas despesas.
2. Registrar a situação de aguardando processamento.
3. Encaminhar o processamento para uma fila do Laravel.
4. Retornar ao usuário sem aguardar a execução do processamento.
5. Executar as regras de negócio em um worker independente da requisição HTTP.
6. Persistir os resultados e atualizar a situação da solicitação.

O uso de uma fila real é obrigatório. O driver de fila `sync` não será aceito como solução para o fluxo de processamento.

A aplicação deverá continuar disponível quando o worker estiver parado. As solicitações deverão permanecer aguardando e ser processadas após a inicialização do worker.

### RF04 — Regras de negócio

Cada despesa deverá ser analisada individualmente durante a execução do processamento assíncrono.

Uma despesa será reprovada caso:

- Seu valor seja superior a R$ 500,00.
- Sua data seja posterior à data do processamento.
- O número do comprovante esteja repetido na mesma solicitação (todas as ocorrências duplicadas deverão ser reprovadas).

Uma despesa será aprovada quando nenhuma das condições de reprovação se aplicar.

As condições de reprovação descritas acima são regras da análise assíncrona, não devendo impedir a submissão do formulário quando os dados forem estruturalmente válidos.

Para cada despesa reprovada, o sistema deverá registrar os motivos de reprovação.

Ao concluir a análise, o sistema deverá calcular e armazenar:

- Valor total solicitado.
- Valor total aprovado.
- Valor total reprovado.
- Quantidade de despesas aprovadas.
- Quantidade de despesas reprovadas.

#### Exemplo

Considerando datas válidas e números de comprovante distintos:

| Despesa | Valor | Resultado |
| --- | ---: | --- |
| Alimentação | R$ 150,00 | Aprovada |
| Transporte | R$ 250,00 | Aprovada |
| Hospedagem | R$ 700,00 | Reprovada |
| Material de escritório | R$ 250,00 | Aprovada |

**Resultado esperado:**

- Total solicitado: R$ 1.350,00.
- Total aprovado: R$ 650,00.
- Total reprovado: R$ 700,00.
- Despesas aprovadas: 3.
- Despesas reprovadas: 1.

### RF05 — Situações da solicitação

| Situação | Descrição |
| --- | --- |
| Rascunho | Solicitação ainda não enviada |
| Aguardando processamento | Solicitação encaminhada para a fila |
| Processando | Análise em execução |
| Processada | Análise concluída com resultado disponível |
| Falha | Não foi possível concluir a análise após as tentativas previstas |

Uma solicitação processada poderá conter despesas aprovadas e/ou reprovadas. A situação de falha deverá ser utilizada exclusivamente para erros técnicos.

### RF06 — Consulta de solicitações

Disponibilizar uma interface para listar as solicitações do usuário autenticado, contendo:

- Número ou protocolo da solicitação.
- Data de criação.
- Valor total.
- Situação atual.
- Data de conclusão do processamento, quando disponível.
- Ação para visualizar os detalhes.

A listagem deverá possuir filtros por período e situação, além de paginação.

Nos detalhes de uma solicitação processada, deverão ser exibidos o resultado da análise, os valores consolidados e os motivos das reprovações.

O usuário deverá conseguir acompanhar a situação do processamento sem precisar recarregar manualmente a página.

### RF07 — Tratamento de falhas e reprocessamento

- Registrar erros técnicos em logs e manter um histórico de tentativas de processamento.
- Configurar uma quantidade limitada de tentativas automáticas em caso de falha.
- Disponibilizar uma ação de reprocessamento manual para solicitações com falha definitiva.
- Garantir a consistência dos dados em caso de interrupção da execução.
- Garantir que a repetição de um Job ou a execução concorrente não produza resultados duplicados.

## 5. Requisitos técnicos

### Backend

- Separação adequada entre controllers, regras de negócio e persistência.
- Utilização do Eloquent ORM.
- Validação dos dados no servidor.
- Controle de autorização.
- Uso adequado de transações.
- Implementação de Jobs e Queues.
- Tratamento de exceções e registro de logs.
- Proteção contra submissões duplicadas e inconsistências no processamento.

### Banco de dados

A modelagem é de sua responsabilidade. A estrutura deverá ser criada por meio de migrations e contemplar:

- Relacionamentos e integridade referencial.
- Tipos de dados e restrições adequados.
- Índices coerentes com as consultas realizadas.
- Persistência das solicitações, despesas, resultados e histórico de tentativas.
- Armazenamento e cálculo precisos de valores monetários.

### Frontend

- Interface responsiva e funcional.
- Wizard com navegação entre etapas.
- Adição e remoção dinâmica de registros.
- Mensagens de validação, confirmação e erro.
- Indicação de carregamento e acompanhamento do processamento.

Não será exigido um layout específico.

## 6. Testes automatizados

Implemente testes cobrindo, no mínimo, os seguintes cenários:

- Validação dos dados da solicitação.
- Cadastro de solicitação com múltiplas despesas.
- Persistência e retomada de rascunho.
- Envio da solicitação para a fila.
- Execução das regras de negócio e cálculo dos totais.
- Reprovação de despesas por valor, data futura e comprovante duplicado.
- Prevenção de processamento duplicado.
- Restrições de acesso entre usuários.
- Falha técnica e possibilidade de reprocessamento.

Documente como executar os testes e reproduzir um cenário de falha técnica em ambiente local.

## 7. Documentação e entregáveis

O repositório deverá conter:

- Código-fonte completo.
- Migrations e seeders com dados fictícios.
- Testes automatizados.
- Arquivo `.env.example` com as variáveis necessárias.
- Arquivo `INSTALL.md` com as instruções de instalação e execução.

A documentação deverá informar:

- Pré-requisitos e versões das ferramentas.
- Procedimento de instalação das dependências.
- Configuração e inicialização do banco de dados.
- Procedimento para execução do frontend e do backend.
- Configuração da fila e comando para iniciar o worker.
- Procedimento para execução dos testes.
- Credenciais de demonstração, se aplicável (somente fictícias).
- Principais decisões de arquitetura e suas justificativas.
- Limitações conhecidas e funcionalidades eventualmente não concluídas.

A equipe avaliadora deverá conseguir executar a aplicação a partir de um clone do repositório seguindo exclusivamente a documentação fornecida.

Não inclua credenciais reais, arquivos `.env`, dados pessoais reais, chaves privadas ou outras informações sensíveis no Git.

## 8. Diferenciais

Os seguintes itens são opcionais:

- Ambiente de desenvolvimento com Docker Compose.
- Integração contínua com GitHub Actions.
- Observabilidade e monitoramento das filas.
- Diagrama da arquitetura ou do modelo de dados.
- Testes adicionais de concorrência e recuperação de falhas.

A implementação desses itens não substitui os requisitos obrigatórios.

## 9. Como entregar o desafio

A entrega deverá ser realizada exclusivamente por meio de um **Pull Request (PR)** neste repositório.

### Passo 1 — Faça um fork

Utilize o botão **Fork**, no GitHub, para criar uma cópia deste repositório em sua conta.

### Passo 2 — Clone seu fork

```bash
git clone https://github.com/domingossantos/desafio-tecnico-fullstack-laravel
cd NOME-DO-REPOSITORIO
```

Substitua os valores pelos dados do seu fork.

### Passo 3 — Crie uma branch

```bash
git checkout -b feature/solucao-desafio
```

### Passo 4 — Implemente a solução

Desenvolva a aplicação na branch criada, preservando este README.

Realize commits ao longo do desenvolvimento, utilizando mensagens claras e representativas das alterações.

### Passo 5 — Envie a branch para seu fork

```bash
git push -u origin feature/solucao-desafio
```

### Passo 6 — Abra um Pull Request

No GitHub, crie um Pull Request da branch `feature/solucao-desafio` do seu fork para a branch padrão **do repositório original do desafio**, e não para a branch principal do seu próprio fork.

Utilize o seguinte título:

```text
Desafio Full Stack Laravel — SEU NOME
```

Na descrição do PR, informe:

- Resumo da solução implementada.
- Tecnologias utilizadas.
- Principais decisões técnicas.
- Resultado da execução dos testes.
- Funcionalidades não concluídas, se houver.
- Tempo aproximado dedicado ao desafio.
- Ferramentas de IA utilizadas, se houver, e como os resultados foram validados.

O Pull Request deverá permanecer aberto para análise da equipe avaliadora. Não é necessário solicitar ou realizar o merge.

Após abrir o PR, encaminhe seu link pelo canal de comunicação informado no convite.

## 10. Critérios de avaliação

A avaliação considerará:

- Atendimento aos requisitos funcionais.
- Qualidade da arquitetura e organização do código.
- Modelagem e integridade do banco de dados.
- Implementação efetiva do processamento assíncrono.
- Tratamento de falhas, concorrência e duplicidade.
- Qualidade da interface e experiência de uso do Wizard.
- Segurança e autorização.
- Qualidade e cobertura dos testes.
- Clareza da documentação e facilidade de instalação.
- Histórico de commits e capacidade de justificar as decisões técnicas.

## 11. Prazo e orientações gerais

O tempo estimado de dedicação é de 6 a 8 horas. O prazo final será o informado no convite do processo seletivo.

É permitida a consulta a documentação, bibliotecas e ferramentas de inteligência artificial. O candidato é responsável por compreender, revisar e validar todo o código entregue.

A equipe avaliadora poderá solicitar uma apresentação da solução, esclarecer decisões de arquitetura e propor pequenas alterações durante a entrevista técnica.

Priorize a entrega dos requisitos obrigatórios. Caso algum requisito não seja concluído, documente a limitação na entrega.

**Bom desafio!**

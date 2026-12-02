<?php
// Copie este arquivo para config.php NO SERVIDOR e preencha.
// Nunca envie o config.php para o GitHub (ele já está no .gitignore).
return [
  // Chave da API da Anthropic: console.anthropic.com > API Keys
  'ANTHROPIC_API_KEY' => 'COLE_SUA_CHAVE_AQUI',

  // Senha que a equipe digita para entrar no sistema
  'APP_PASSWORD' => 'troque-esta-senha',

  // Modelo usado. Confira o nome atual em docs.claude.com/en/docs/about-claude/models
  'MODEL' => 'claude-sonnet-5-5',

  // Quantas gerações por minuto cada pessoa pode fazer
  'MAX_REQUESTS_PER_MINUTE' => 6,
];

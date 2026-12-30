<?php

// Mensagens de validação em português (só as regras usadas no GoWorld).
return [
    'after_or_equal' => 'O campo :attribute deve ser uma data igual ou posterior a :date.',
    'array' => 'O campo :attribute deve ser uma lista.',
    'boolean' => 'O campo :attribute deve ser verdadeiro ou falso.',
    'confirmed' => 'A confirmação de :attribute não confere.',
    'date' => 'O campo :attribute não é uma data válida.',
    'gt' => ['numeric' => 'O campo :attribute deve ser maior que :value.'],
    'in' => 'O valor de :attribute não é válido.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'max' => ['numeric' => 'O campo :attribute não pode passar de :max.', 'string' => 'O campo :attribute pode ter no máximo :max caracteres.'],
    'min' => ['numeric' => 'O campo :attribute deve ser no mínimo :min.', 'string' => 'O campo :attribute deve ter pelo menos :min caracteres.'],
    'numeric' => 'O campo :attribute deve ser um número.',
    'regex' => 'O formato de :attribute não é válido.',
    'required' => 'Preencha o campo :attribute.',
    'string' => 'O campo :attribute deve ser um texto.',
    'unique' => 'Esse :attribute já está em uso.',
    'url' => 'O campo :attribute deve ser um link válido.',
    'password' => [
        'letters' => 'A senha precisa ter pelo menos uma letra.',
        'mixed' => 'A senha precisa ter letras maiúsculas e minúsculas.',
        'numbers' => 'A senha precisa ter pelo menos um número.',
        'symbols' => 'A senha precisa ter pelo menos um símbolo.',
        'uncompromised' => 'Essa senha apareceu em um vazamento de dados. Escolha outra.',
    ],
    'attributes' => [
        'name' => 'nome', 'username' => 'usuário', 'password' => 'senha',
    ],
];

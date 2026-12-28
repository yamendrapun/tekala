<?php

/*
 * Only the rules that the API uses. Add a rule here when a form request uses a
 * new one. Rules without a translation are shown in English.
 */
return [
    'email' => '正しい:attributeを入力してください。',
    'max' => [
        'string' => ':attributeは:max文字以内で入力してください。',
    ],
    'min' => [
        'string' => ':attributeは:min文字以上で入力してください。',
    ],
    'required' => ':attributeを入力してください。',
    'string' => ':attributeは文字で入力してください。',
    'unique' => 'この:attributeはすでに使われています。',

    'attributes' => [
        'email' => 'メールアドレス',
        'name' => 'お名前',
        'password' => 'パスワード',
    ],
];

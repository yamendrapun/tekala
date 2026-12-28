<?php

/*
 * Only the rules that the API uses. Add a rule here when a form request uses a
 * new one. Rules without a translation are shown in English.
 */
return [
    'boolean' => ':attributeは0か1で指定してください。',
    'email' => '正しい:attributeを入力してください。',
    'enum' => '選択した:attributeは正しくありません。',
    'exists' => '選択した:attributeは存在しません。',
    'gte' => [
        'numeric' => ':attributeは:value以上にしてください。',
    ],
    'in' => '選択した:attributeは正しくありません。',
    'integer' => ':attributeは整数で入力してください。',
    'max' => [
        'numeric' => ':attributeは:max以下にしてください。',
        'string' => ':attributeは:max文字以内で入力してください。',
    ],
    'min' => [
        'numeric' => ':attributeは:min以上にしてください。',
        'string' => ':attributeは:min文字以上で入力してください。',
    ],
    'required' => ':attributeを入力してください。',
    'string' => ':attributeは文字で入力してください。',
    'unique' => 'この:attributeはすでに使われています。',

    'attributes' => [
        'category' => 'カテゴリー',
        'email' => 'メールアドレス',
        'in_stock' => '在庫の条件',
        'max_price' => '最高価格',
        'min_price' => '最低価格',
        'name' => 'お名前',
        'origin' => '産地',
        'page' => 'ページ',
        'password' => 'パスワード',
        'per_page' => '1ページの件数',
        'search' => '検索キーワード',
        'sort' => '並び順',
    ],
];

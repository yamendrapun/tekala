<?php

/*
 * Only the rules that the API uses. Add a rule here when a form request uses a
 * new one. Rules without a translation are shown in English.
 */
return [
    'array' => ':attributeの形式が正しくありません。',
    'boolean' => ':attributeは0か1で指定してください。',
    'distinct' => '同じ:attributeが2回入っています。',
    'email' => '正しい:attributeを入力してください。',
    'enum' => '選択した:attributeは正しくありません。',
    'exists' => '選択した:attributeは存在しません。',
    'gte' => [
        'numeric' => ':attributeは:value以上にしてください。',
    ],
    'in' => '選択した:attributeは正しくありません。',
    'integer' => ':attributeは整数で入力してください。',
    'max' => [
        'array' => ':attributeは:max件以内にしてください。',
        'numeric' => ':attributeは:max以下にしてください。',
        'string' => ':attributeは:max文字以内で入力してください。',
    ],
    'min' => [
        'numeric' => ':attributeは:min以上にしてください。',
        'string' => ':attributeは:min文字以上で入力してください。',
    ],
    'regex' => '正しい:attributeを入力してください。',
    'required' => ':attributeを入力してください。',
    'string' => ':attributeは文字で入力してください。',
    'unique' => 'この:attributeはすでに使われています。',

    'attributes' => [
        'address_id' => '住所',
        'category' => 'カテゴリー',
        'city' => '市区町村',
        'email' => 'メールアドレス',
        'in_stock' => '在庫の条件',
        'items' => 'カート',
        'items.*.product_id' => '商品',
        'items.*.quantity' => '数量',
        'line1' => '番地',
        'line2' => '建物名・部屋番号',
        'max_price' => '最高価格',
        'min_price' => '最低価格',
        'name' => 'お名前',
        'origin' => '産地',
        'page' => 'ページ',
        'password' => 'パスワード',
        'per_page' => '1ページの件数',
        'phone' => '電話番号',
        'postal_code' => '郵便番号',
        'prefecture' => '都道府県',
        'search' => '検索キーワード',
        'sort' => '並び順',
        'total' => '合計金額',
    ],
];

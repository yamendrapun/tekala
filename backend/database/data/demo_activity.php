<?php

/*
 * Made-up customers, and what they did in the demo shop. The oldest orders come first.
 * A customer can only review what they have bought, so each review belongs to an order.
 */
return [
    'customers' => [
        'mika' => ['name' => '田中 美香', 'locale' => 'ja', 'postal_code' => '604-8571', 'prefecture' => '京都府', 'city' => '京都市中京区', 'line1' => '見本町1-2'],
        'daniel' => ['name' => 'Daniel Weber', 'locale' => 'en', 'postal_code' => '150-0001', 'prefecture' => '東京都', 'city' => '渋谷区', 'line1' => '見本町3-4'],
        'sunita' => ['name' => 'Sunita Gurung', 'locale' => 'en', 'postal_code' => '231-0017', 'prefecture' => '神奈川県', 'city' => '横浜市中区', 'line1' => '見本町5-6'],
        'kenji' => ['name' => '小林 健二', 'locale' => 'ja', 'postal_code' => '060-0001', 'prefecture' => '北海道', 'city' => '札幌市中央区', 'line1' => '見本町7-8'],
        'emma' => ['name' => 'Emma Clark', 'locale' => 'en', 'postal_code' => '530-0001', 'prefecture' => '大阪府', 'city' => '大阪市北区', 'line1' => '見本町9-10'],
        'yui' => ['name' => '中村 結衣', 'locale' => 'ja', 'postal_code' => '810-0001', 'prefecture' => '福岡県', 'city' => '福岡市中央区', 'line1' => '見本町11-12'],
    ],

    'orders' => [
        [
            'customer' => 'mika', 'days_ago' => 27, 'crafts' => ['wooden-soup-bowl' => 2, 'chopsticks-for-two' => 1],
            'reviews' => [
                'wooden-soup-bowl' => [5, '軽くて手になじみます。熱い汁物を入れても持ちやすく、毎朝使っています。'],
                'chopsticks-for-two' => [5, '両親への贈り物にしました。長さが違うので使いやすいそうです。'],
            ],
        ],
        [
            'customer' => 'daniel', 'days_ago' => 23, 'crafts' => ['lokta-notebook' => 3, 'prayer-flags' => 1],
            'reviews' => [
                'lokta-notebook' => [5, 'The paper is thick and a little rough, and my fountain pen works well on it. I will order more.'],
                'prayer-flags' => [4, 'Bright colours, and they look great on the balcony. The string could be a bit longer.'],
            ],
        ],
        [
            'customer' => 'sunita', 'days_ago' => 20, 'crafts' => ['dhaka-scarf' => 1, 'felt-slippers' => 1],
            'reviews' => [
                'dhaka-scarf' => [5, 'It reminds me of the scarves my grandmother wears. Soft, warm and beautifully woven.'],
                'felt-slippers' => [4, 'Very warm. They were tight at first, but fit well after a week.'],
            ],
        ],
        [
            'customer' => 'kenji', 'days_ago' => 16, 'crafts' => ['tenugui-cloth' => 2, 'indigo-furoshiki' => 1],
            'reviews' => [
                'tenugui-cloth' => [4, '柄がきれいで、台所でも活躍しています。洗うたびにやわらかくなります。'],
                'indigo-furoshiki' => [5, '藍の色が深くて美しいです。お弁当を包むのにちょうどよい大きさでした。'],
            ],
        ],
        [
            'customer' => 'emma', 'days_ago' => 13, 'crafts' => ['tea-bowl' => 1, 'sashiko-coasters' => 1],
            'reviews' => [
                'tea-bowl' => [5, 'The glaze is even nicer than in the photo. It feels good in both hands.'],
                'sashiko-coasters' => [3, 'Lovely stitching, but smaller than I expected. Please check the size first.'],
            ],
        ],
        [
            'customer' => 'yui', 'days_ago' => 10, 'crafts' => ['temari-charm' => 1, 'washi-letter-set' => 2, 'lokta-notebook' => 1],
            'reviews' => [
                'temari-charm' => [5, '小さいのに模様がとても細かくて、見るたびにうれしくなります。'],
                'washi-letter-set' => [5, '紙の手ざわりがよく、手紙を書くのが楽しみになりました。'],
                'lokta-notebook' => [4, '素朴な風合いが気に入っています。罫線入りもあるとうれしいです。'],
            ],
        ],
        [
            'customer' => 'daniel', 'days_ago' => 7, 'crafts' => ['felt-ball-garland' => 1],
            'reviews' => [
                'felt-ball-garland' => [5, 'Cheerful and well made. Our daughter loves it above her bed.'],
            ],
        ],
        [
            'customer' => 'mika', 'days_ago' => 6, 'crafts' => ['tea-bowl' => 1],
            'reviews' => [
                'tea-bowl' => [4, '口が広くて点てやすいです。思っていたより少し重めでした。'],
            ],
        ],
        ['customer' => 'sunita', 'days_ago' => 3, 'crafts' => ['lokta-gift-wrap' => 4], 'reviews' => []],
        // Not shipped yet, so that the admin has something to do
        ['customer' => 'emma', 'days_ago' => 1, 'crafts' => ['glass-bead-necklace' => 1, 'lokta-gift-wrap' => 1], 'reviews' => []],
        ['customer' => 'kenji', 'days_ago' => 0, 'crafts' => ['wooden-soup-bowl' => 2], 'reviews' => []],
    ],

    // By the English name of the idea
    'votes' => [
        'Singing bowl' => ['mika', 'daniel', 'emma', 'yui', 'kenji'],
        'Wind chime' => ['mika', 'sunita', 'emma', 'daniel'],
        'Copper water jug' => ['sunita', 'daniel', 'kenji'],
        'Wooden bento box' => ['yui', 'mika'],
        'Uchiwa fan' => ['yui', 'emma'],
        'Woven bamboo stool' => ['kenji'],
    ],
];

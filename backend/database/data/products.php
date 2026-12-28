<?php

/*
 * The made-up crafts of the demo shop. The first ones are the newest.
 */
return [
    'categories' => [
        ['slug' => 'textiles', 'name_en' => 'Textiles', 'name_ja' => '布・織物'],
        ['slug' => 'tableware', 'name_en' => 'Tableware', 'name_ja' => '器・食卓'],
        ['slug' => 'paper', 'name_en' => 'Paper', 'name_ja' => '紙製品'],
        ['slug' => 'home', 'name_en' => 'Home', 'name_ja' => '暮らしの道具'],
        ['slug' => 'accessories', 'name_en' => 'Accessories', 'name_ja' => 'アクセサリー・小物'],
    ],

    'products' => [
        [
            'slug' => 'tea-bowl', 'category' => 'tableware', 'origin' => 'japan', 'price' => 3200, 'stock' => 5,
            'name_en' => 'Tea bowl', 'name_ja' => '抹茶碗',
            'description_en' => 'A stoneware bowl for matcha (抹茶碗). Its wide shape leaves room for the whisk, and the glaze is a little different on each one.',
            'description_ja' => '茶せんを動かしやすい、口の広い陶器の抹茶碗です。釉薬の表情は一つひとつ少しずつ異なります。',
        ],
        [
            'slug' => 'brass-oil-lamp', 'category' => 'home', 'origin' => 'nepal', 'price' => 5200, 'stock' => 4,
            'name_en' => 'Brass oil lamp', 'name_ja' => '真ちゅうのオイルランプ',
            'description_en' => 'A small brass lamp, called diyo (दियो) in Nepali. Lamps like this are lit at home during Tihar, the festival of lights.',
            'description_ja' => 'ネパール語で「ディヨ（दियो）」と呼ばれる、真ちゅうの小さなランプです。光の祭り「ティハール」では、家々に灯りがともされます。',
        ],
        [
            'slug' => 'indigo-furoshiki', 'category' => 'textiles', 'origin' => 'japan', 'price' => 3600, 'stock' => 9,
            'name_en' => 'Indigo furoshiki', 'name_ja' => '藍染めの風呂敷',
            'description_en' => 'A square wrapping cloth (風呂敷) dyed with indigo. Use it for a gift, a lunch box or as a small bag.',
            'description_ja' => '藍で染めた風呂敷です。贈りものやお弁当を包んだり、結んで小さなバッグにしたりできます。',
        ],
        [
            'slug' => 'glass-bead-necklace', 'category' => 'accessories', 'origin' => 'nepal', 'price' => 2900, 'stock' => 12,
            'name_en' => 'Glass bead necklace', 'name_ja' => 'ガラスビーズのネックレス',
            'description_en' => 'Many thin strings of small glass beads, in the style of the Nepali pote (पोते). Threaded by hand.',
            'description_ja' => '小さなガラスビーズを何本もの糸に通した、ネパールの「ポテ（पोते）」風のネックレスです。一粒ずつ手で通しています。',
        ],
        [
            'slug' => 'washi-letter-set', 'category' => 'paper', 'origin' => 'japan', 'price' => 1100, 'stock' => 18,
            'name_en' => 'Washi letter set', 'name_ja' => '和紙のレターセット',
            'description_en' => 'Ten sheets and five envelopes of Japanese washi paper (和紙), with a soft surface that is pleasant to write on.',
            'description_ja' => '便せん10枚と封筒5枚の和紙のレターセットです。やわらかな手ざわりで、書き心地のよい紙です。',
        ],
        [
            'slug' => 'wooden-soup-bowl', 'category' => 'tableware', 'origin' => 'japan', 'price' => 2800, 'stock' => 14,
            'name_en' => 'Wooden soup bowl', 'name_ja' => '木の汁椀',
            'description_en' => 'A turned wooden bowl for miso soup (汁椀). It is light, and stays comfortable to hold when the soup is hot.',
            'description_ja' => '木をろくろで挽いた汁椀です。軽く、熱い味噌汁を入れても持ちやすいのが特長です。',
        ],
        [
            'slug' => 'wool-shawl', 'category' => 'textiles', 'origin' => 'nepal', 'price' => 9800, 'stock' => 3,
            'name_en' => 'Wool shawl', 'name_ja' => 'ウールのショール',
            'description_en' => 'A large, soft wool shawl, woven on a hand loom. Warm enough for a winter evening and light enough to carry with you.',
            'description_ja' => '手織り機で織った、大判のやわらかなウールショールです。冬の夜にも十分あたたかく、軽くて持ち運びやすい一枚です。',
        ],
        [
            'slug' => 'bamboo-basket', 'category' => 'home', 'origin' => 'japan', 'price' => 4200, 'stock' => 6,
            'name_en' => 'Bamboo basket', 'name_ja' => '竹かご',
            'description_en' => 'A basket woven from thin strips of bamboo (竹かご), for fruit, bread or small things around the house.',
            'description_ja' => '細く割った竹を編んだかごです。果物やパン、身の回りの小物入れにお使いください。',
        ],
        [
            'slug' => 'copper-water-jug', 'category' => 'tableware', 'origin' => 'nepal', 'price' => 7600, 'stock' => 0,
            'name_en' => 'Copper water jug', 'name_ja' => '銅の水差し',
            'description_en' => 'A round copper jug, hammered into shape by hand. The marks of the hammer stay visible.',
            'description_ja' => '銅を手で打ち出して形にした、丸い水差しです。表面には槌の跡が残っています。',
        ],
        [
            'slug' => 'kokeshi-doll', 'category' => 'home', 'origin' => 'japan', 'price' => 3400, 'stock' => 7,
            'name_en' => 'Kokeshi doll', 'name_ja' => 'こけし',
            'description_en' => 'A simple wooden doll (こけし) from the tradition of northern Japan, turned on a lathe and painted by hand.',
            'description_ja' => '東北地方に伝わる木の人形です。ろくろで挽いた木地に、手描きで絵付けをしています。',
        ],
        [
            'slug' => 'chopsticks-for-two', 'category' => 'tableware', 'origin' => 'japan', 'price' => 1800, 'stock' => 22,
            'name_en' => 'Chopsticks for two', 'name_ja' => '夫婦箸',
            'description_en' => 'Two pairs of wooden chopsticks (夫婦箸) in slightly different lengths. A traditional gift for couples.',
            'description_ja' => '長さの少し違う木のお箸、二膳のセットです。ご夫婦への贈りものとして親しまれています。',
        ],
        [
            'slug' => 'prayer-flags', 'category' => 'textiles', 'origin' => 'nepal', 'price' => 1600, 'stock' => 30,
            'name_en' => 'Prayer flags', 'name_ja' => '祈りの旗（タルチョ）',
            'description_en' => 'A string of ten printed cotton flags in blue, white, red, green and yellow, as seen on mountain passes in the Himalayas.',
            'description_ja' => 'ヒマラヤの峠で見られる、青・白・赤・緑・黄の祈りの旗です。綿にプリントした10枚が、ひもでつながっています。',
        ],
        [
            'slug' => 'kintsugi-style-plate', 'category' => 'tableware', 'origin' => 'japan', 'price' => 5800, 'stock' => 4,
            'name_en' => 'Kintsugi-style plate', 'name_ja' => '金継ぎ風の平皿',
            'description_en' => 'A small plate with golden lines, inspired by kintsugi (金継ぎ), the art of repairing broken pottery beautifully.',
            'description_ja' => '割れた器を美しく直す「金継ぎ」から着想を得た、金色の線が入った小さな平皿です。',
        ],
        [
            'slug' => 'sashiko-coasters', 'category' => 'textiles', 'origin' => 'japan', 'price' => 2400, 'stock' => 11,
            'name_en' => 'Sashiko coasters', 'name_ja' => '刺し子のコースター',
            'description_en' => 'Four cotton coasters with white sashiko (刺し子) stitching. This way of sewing was first used to make clothes stronger.',
            'description_ja' => '白い糸で刺し子をほどこした、綿のコースター4枚セットです。刺し子はもともと、布を丈夫にするための針仕事でした。',
        ],
        [
            'slug' => 'silver-ring', 'category' => 'accessories', 'origin' => 'nepal', 'price' => 6400, 'stock' => 5,
            'name_en' => 'Silver ring', 'name_ja' => 'シルバーリング',
            'description_en' => 'A simple silver ring with a small hand-engraved pattern. The size can be changed a little.',
            'description_ja' => '手彫りの小さな模様が入った、シンプルなシルバーリングです。サイズは少し調整できます。',
        ],
        [
            'slug' => 'uchiwa-fan', 'category' => 'accessories', 'origin' => 'japan', 'price' => 1500, 'stock' => 0,
            'name_en' => 'Uchiwa fan', 'name_ja' => 'うちわ',
            'description_en' => 'A round summer fan (うちわ) of bamboo and washi paper, light enough to use all day.',
            'description_ja' => '竹の骨に和紙を貼った、夏のうちわです。軽いので、長く使っても疲れません。',
        ],
        [
            'slug' => 'carved-wooden-frame', 'category' => 'home', 'origin' => 'nepal', 'price' => 12800, 'stock' => 2,
            'name_en' => 'Carved wooden frame', 'name_ja' => '木彫りのフレーム',
            'description_en' => 'A small picture frame, carved like the old wooden windows of the Kathmandu Valley.',
            'description_ja' => 'カトマンズ盆地の古い木彫りの窓をかたどった、小さなフォトフレームです。',
        ],
        [
            'slug' => 'temari-charm', 'category' => 'accessories', 'origin' => 'japan', 'price' => 2600, 'stock' => 9,
            'name_en' => 'Temari charm', 'name_ja' => '手まりのチャーム',
            'description_en' => 'A small temari (手まり), a ball covered with patterns of coloured thread, on a cord for a bag or a key.',
            'description_ja' => '色糸で模様をかがった小さな手まりのチャームです。バッグや鍵につけてお楽しみください。',
        ],
        [
            'slug' => 'felt-slippers', 'category' => 'home', 'origin' => 'nepal', 'price' => 3800, 'stock' => 10,
            'name_en' => 'Felt slippers', 'name_ja' => 'フェルトのルームシューズ',
            'description_en' => 'Warm slippers for the house, shaped by hand from wool felt. They become softer the more you wear them.',
            'description_ja' => '羊毛フェルトを手作業で形にした、あたたかいルームシューズです。履くほどに足になじみます。',
        ],
        [
            'slug' => 'tenugui-cloth', 'category' => 'textiles', 'origin' => 'japan', 'price' => 1200, 'stock' => 25,
            'name_en' => 'Tenugui cloth', 'name_ja' => '手ぬぐい',
            'description_en' => 'A thin cotton cloth (手ぬぐい) for the kitchen, for drying hands or as a wrap. The cut ends are left open, so that it dries quickly.',
            'description_ja' => '台所でも、手ふきや包みものにも使える薄手の綿の手ぬぐいです。端は切りっぱなしなので、早く乾きます。',
        ],
        [
            'slug' => 'dhaka-scarf', 'category' => 'textiles', 'origin' => 'nepal', 'price' => 4800, 'stock' => 8,
            'name_en' => 'Dhaka scarf', 'name_ja' => 'ダカ織りのスカーフ',
            'description_en' => 'A light cotton scarf in Dhaka (ढाका), the colourful patterned cloth that is also used for the traditional Nepali hat. Woven by hand.',
            'description_ja' => 'ネパールの伝統的な帽子にも使われる、色鮮やかな模様織り「ダカ（ढाका）」のスカーフです。軽い綿を手織りしました。',
        ],
        [
            'slug' => 'lokta-notebook', 'category' => 'paper', 'origin' => 'nepal', 'price' => 1400, 'stock' => 20,
            'name_en' => 'Lokta notebook', 'name_ja' => 'ロクタ紙のノート',
            'description_en' => 'A notebook of lokta (लोक्ता) paper, made by hand from the bark of a Himalayan shrub. The paper is strong and has visible fibres.',
            'description_ja' => 'ヒマラヤの低木の樹皮から手すきで作られる「ロクタ（लोक्ता）紙」のノートです。丈夫で、繊維の風合いが楽しめます。',
        ],
        [
            'slug' => 'felt-ball-garland', 'category' => 'home', 'origin' => 'nepal', 'price' => 2200, 'stock' => 16,
            'name_en' => 'Felt ball garland', 'name_ja' => 'フェルトボールのガーランド',
            'description_en' => 'Thirty colourful wool balls on a two-metre string. Each ball is rolled by hand.',
            'description_ja' => '色とりどりの羊毛ボール30個をつないだ、長さ2メートルのガーランドです。一つずつ手で丸めています。',
        ],
        [
            'slug' => 'lokta-gift-wrap', 'category' => 'paper', 'origin' => 'nepal', 'price' => 900, 'stock' => 40,
            'name_en' => 'Lokta gift wrap', 'name_ja' => 'ロクタ紙の包装紙',
            'description_en' => 'Three large sheets of handmade lokta (लोक्ता) paper with block-printed leaves. Strong enough to use again.',
            'description_ja' => '木版で葉の模様を刷った、手すきのロクタ（लोक्ता）紙3枚セットです。丈夫なので、繰り返し使えます。',
        ],
    ],
];

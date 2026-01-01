<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use Faker\Factory as Faker;

class ProductSeeder extends Seeder
{
    public function run()
    {
        $faker = Faker::create();

        // --- CATEGORY CONFIG ---
        $categories = [
            1 => [ // Electronics
                101 => [
                    'name' => 'Mobile Phones',
                    'brands' => ['Apple', 'Samsung', 'OnePlus', 'Xiaomi', 'Oppo'],
                    'images' => [
                        "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ1lLkKmZ0psixjSN_XyVJhV8scYk34lVoksQ&s",
                        "https://media-ik.croma.com/prod/https://media.tatacroma.com/Croma%20Assets/Communication/Mobiles/Images/307900_0_gtdiuq.png?tr=w-1000",
                        "https://tiimg.tistatic.com/fp/1/007/574/vivo-mobile-phone-7-38mm-ultra-smooth-body-170g-light-2-5d-adjusted-outline-for-a-great-hold-703.jpg"
                    ],
                    'price' => [30000, 100000],
                    'descriptions' => ['Good phone', 'Best mobile with high performance', 'Affordable smartphone'],
                    'specifications' => ['Brand', 'RAM', 'Storage', 'Camera', 'Processor', 'Battery', 'Display Size']
                ],
                102 => [
                    'name' => 'Computers',
                    'brands' => ['Dell', 'HP', 'Lenovo', 'Asus', 'Apple'],
                    'images' => [
                        "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRvqtRXih_vljBwfUq3cJrLLyLR03cKVQlCeg&s",
                        "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTu2tE0QQke6e3nkxS_4jP1fDCAzCKafrT-WQ&s",
                        "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTZqQJRLgY5_ld2Uzk6zH7yQ-9wJiQpMTSQbA&s"
                    ],
                    'price' => [25000, 150000],
                    'descriptions' => ['Powerful computer', 'Best for gaming', 'Lightweight laptop'],
                    'specifications' => ['Brand', 'RAM', 'Storage', 'Processor', 'Graphics Card', 'Screen Size', 'Operating System']
                ],
                104 => [
                    'name' => 'Televisions',
                    'brands' => ['Sony', 'Samsung', 'LG', 'Panasonic'],
                    'images' => [
                        "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRnndwXZsPsF7455fYOf_vAHpEvZ4JGTUsKrQ&s",
                        "https://images.jdmagicbox.com/quickquotes/images_main/intex-televisions-27-03-2023-55-272379208-z86fw1tg.jpg",
                        "https://images.jdmagicbox.com/quickquotes/images_main/cellecor-televisions-30-09-2022-001-272310100-u5xtnjq3.png"
                    ],
                    'price' => [10000, 80000],
                    'descriptions' => ['Smart TV', 'Crystal clear display', 'Affordable television'],
                    'specifications' => ['Brand', 'Screen Size', 'Resolution', 'Smart TV', 'HDMI Ports']
                ]
            ],
            2 => [ // Fashion
                201 => [
                    'name' => 'Clothes',
                    'brands' => ['Zara', 'H&M', 'Nike', 'Adidas'],
                    'images' => [
                        "https://i.pinimg.com/236x/25/c7/af/25c7afd2baf0beb75c1f036e9dce60ec.jpg",
                        "https://www.thearvindstore.com/wp-content/uploads/2019/08/slim_fit_blazer.jpg",
                        "https://images.pexels.com/photos/2584269/pexels-photo-2584269.jpeg?auto=compress&cs=tinysrgb&dpr=1&w=500"
                    ],
                    'price' => [500, 1000],
                    'descriptions' => ['Comfortable cotton shirt', 'Trendy wear', 'Best summer outfit'],
                    'specifications' => ['Gender', 'Size', 'Color', 'Material', 'Fit', 'Brand']
                ],
                202 => [
                    'name' => 'Shoes',
                    'brands' => ['Nike', 'Adidas', 'Puma', 'Reebok'],
                    'images' => [
                        "https://assets.myntassets.com/w_412,q_30,dpr_3,fl_progressive,f_webp/assets/images/25921930/2023/12/26/370d28b2-9c41-4835-8c39-698e46ac1b541703577789788-Skechers-Men-Sports-Shoes-3621703577789563-1.jpg",
                        "https://www.asics.co.in/media/catalog/product/1/0/1071a116_400_sr_rt_glb.jpg?optimize=high&bg-color=255%2C255%2C255&fit=cover&height=375&width=500&auto=webp&format=pjpg",
                        "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQUBOOGw4Tq-m_bCy0C8CBzIsg1irHNUgrhEA&s"
                    ],
                    'price' => [1000, 10000],
                    'descriptions' => ['Running shoes', 'Stylish sneakers', 'Durable sports shoes'],
                    'specifications' => ['Brand', 'Size', 'Color', 'Material', 'Type']
                ],
                204 => [
                    'name' => 'Watches',
                    'brands' => ['Fossil', 'Casio', 'Rolex', 'Apple'],
                    'images' => [
                        "https://assets.myntassets.com/w_400,q_30,dpr_3,fl_progressive,f_webp/assets/images/13036796/2021/1/6/bb6d18c9-39c1-4632-bc4a-f452606965ef1609906124788-WROGN-Men-Silver-Toned-Analogue-Watch-WRG00048A-802160990612-1.jpg",
                        "https://www.theluxuryhut.com/admin/upload/1724418702secrets-of-rolex-watches.jpg",
                        "https://www.titan.co.in/dw/image/v2/BKDD_PRD/on/demandware.static/-/Sites-titan-master-catalog/default/dw64efcb3a/images/Titan/Catalog/1696QC06_1.jpg?sw=600&sh=600"
                    ],
                    'price' => [2000, 50000],
                    'descriptions' => ['Stylish watch', 'Best premium watch', 'Durable wristwatch'],
                    'specifications' => ['Brand', 'Display Type', 'Strap Material', 'Water Resistance']
                ]
            ],
            3 => [ // Books
                301 => [
                    'name' => 'Fiction',
                    'brands' => ['Penguin', 'HarperCollins', 'Random House'],
                    'images' => [
                        "https://images.unsplash.com/photo-1512820790803-83ca734da794"
                    ],
                    'price' => [200, 1000],
                    'descriptions' => ['Bestselling novel', 'Interesting story', 'Good book for leisure'],
                    'specifications' => ['Author', 'Publisher', 'Language', 'Pages', 'Genre']
                ],
                302 => [
                    'name' => 'Non-Fiction',
                    'brands' => ['Penguin', 'Oxford Press', 'Bloomsbury'],
                    'images' => [
                        "https://images.unsplash.com/photo-1519681393784-d120267933ba"
                    ],
                    'price' => [300, 1500],
                    'descriptions' => ['Educational', 'Motivational book', 'Business guide'],
                    'specifications' => ['Author', 'Publisher', 'Language', 'Pages', 'Genre']
                ]
            ],
            4 => [ // Home Appliances
                401 => [
                    'name' => 'Refrigerators',
                    'brands' => ['LG', 'Samsung', 'Whirlpool', 'Haier'],
                    'images' => [
                        "https://whirlpoolindia.vtexassets.com/arquivos/ids/165797-800-auto?v=638705348977430000&width=800&height=auto&aspect=true",
                        "https://electronicparadise.in/cdn/shop/files/2_8327059b-7383-43a1-a524-59929044f05e.jpg?v=1701777795&width=1406",
                        "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSOf8UjWlGmVZfipTuOZKFZaEzN3jh9ELYKqg&s"
                    ],
                    'price' => [15000, 60000],
                    'descriptions' => ['Double door fridge', 'Energy efficient', 'Compact fridge'],
                    'specifications' => ['Brand', 'Capacity', 'Type', 'Energy Rating', 'Color']
                ],
                402 => [
                    'name' => 'Washing Machines',
                    'brands' => ['LG', 'Bosch', 'Whirlpool', 'IFB'],
                    'images' => [
                        "https://whirlpoolindia.vtexassets.com/arquivos/ids/164386/Xpert-care-Silver-lid-open-O3-6.5kg_1500x1500.jpg?v=638731267672600000",
                        "https://media.tatacroma.com/Croma%20Assets/Large%20Appliances/Washers%20and%20Dryers/Images/308169_nhjiel.png",
                        "https://kaydeeelectronics.in/cdn/shop/files/untitled-design-2024-07-14t122230294-669375f304367.webp?v=1720940050&width=1946"
                    ],
                    'price' => [12000, 40000],
                    'descriptions' => ['Fully automatic', 'Semi-automatic', 'Top load washing machine'],
                    'specifications' => ['Brand', 'Capacity', 'Type', 'Energy Rating', 'Color']
                ]
            ],
            5 => [ // Sports
                501 => [
                    'name' => 'Cricket',
                    'brands' => ['SS', 'SG', 'MRF', 'Kookaburra'],
                    'images' => [
                        "https://m.media-amazon.com/images/I/51JuCHH61UL.jpg",
                        "https://rukminim2.flixcart.com/image/704/844/xif0q/kit/3/b/t/mrf-grand-edition-vk-18-junior-cricket-set-of-5-vk18-5no-10-hf-original-imah96x8agpfjv6n.jpeg?q=90&crop=false"
                    ],
                    'price' => [500, 20000],
                    'descriptions' => ['Professional cricket bat', 'Leather ball', 'Cricket kit'],
                    'specifications' => ['Brand', 'Material', 'Size', 'Weight']
                ],
                502 => [
                    'name' => 'Football',
                    'brands' => ['Nike', 'Adidas', 'Puma'],
                    'images' => [
                        "https://m.media-amazon.com/images/I/71lOENwNJPL.jpg",
                        "https://www.select-sport.com/cdn/shop/collections/Generisk_hero_9eb082ef-e320-4111-9628-9037085d201a.jpg?v=1736193846&width=1200"
                    ],
                    'price' => [800, 10000],
                    'descriptions' => ['Football shoes', 'Training ball', 'Goalkeeper gloves'],
                    'specifications' => ['Brand', 'Material', 'Size', 'Weight', 'Type']
                ]
            ],
            6 => [ // Beauty
                601 => [
                    'name' => 'Skincare',
                    'brands' => ['Lakme', 'L’Oreal', 'Neutrogena', 'Olay'],
                    'images' => [
                        "https://www.rasluxuryoils.com/cdn/shop/files/1_4_51846531-fcb2-4367-9b03-33f6d11318c6.jpg?v=1753946388",
                        "https://m.media-amazon.com/images/I/71pA0HXmBUL.jpg"
                    ],
                    'price' => [200, 5000],
                    'descriptions' => ['Moisturizer', 'Face wash', 'Sunscreen lotion'],
                    'specifications' => ['Brand', 'Skin Type', 'Quantity', 'Ingredients']
                ],
                602 => [
                    'name' => 'Makeup',
                    'brands' => ['Maybelline', 'Mac', 'Lakme', 'L’Oreal'],
                    'images' => [
                        "https://m.media-amazon.com/images/I/71Eu54Xl1HL._UF1000,1000_QL80_.jpg"
                    ],
                    'price' => [300, 10000],
                    'descriptions' => ['Lipstick', 'Foundation', 'Eyeliner'],
                    'specifications' => ['Brand', 'Color', 'Quantity', 'Skin Type']
                ]
            ],
            7 => [ // Groceries
                701 => [
                    'name' => 'Fruits & Vegetables',
                    'brands' => ['Fresh Farms', 'Organic India'],
                    'images' => [
                        "https://www.news-medical.net/image-handler/picture/2020/1/shutterstock_321864554.jpg",
                        "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT_rKRsqm4PHfWi-Lki6OsloqAZ0ewmeiDJBA&s"
                    ],
                    'price' => [50, 500],
                    'descriptions' => ['Fresh apples', 'Organic carrots', 'Seasonal fruits'],
                    'specifications' => ['Type', 'Weight', 'Origin', 'Organic']
                ],
                702 => [
                    'name' => 'Beverages',
                    'brands' => ['Coca-Cola', 'Pepsi', 'Tropicana', 'Red Bull'],
                    'images' => [
                        "https://www.technavio.com/image/catalog/IRTNTR71561_cover_180105.jpg_v4.1.20.webp?v4.1.20",
                        "https://foodtech101.food.blog/wp-content/uploads/2021/07/pexels-photo-96974.jpeg?resize=1253%2C1253"
                    ],
                    'price' => [50, 200],
                    'descriptions' => ['Cold drink', 'Energy drink', 'Fruit juice'],
                    'specifications' => ['Brand', 'Quantity', 'Type']
                ]
            ]
        ];


        // --- GENERATE PRODUCTS ---
        for ($i = 1; $i <= 50; $i++) {
            $categoryId = array_rand($categories);
            $subcategoryId = array_rand($categories[$categoryId]);
            $subcat = $categories[$categoryId][$subcategoryId];

            $brand = $faker->randomElement($subcat['brands']);
            $name = $brand . " " . $subcat['name'];

            $specs = [];
            foreach ($subcat['specifications'] as $spec) {
                switch ($spec) {
                    case 'Brand': $specs[$spec] = $brand; break;
                    case 'RAM': $specs[$spec] = $faker->randomElement(['4GB','6GB','8GB','12GB']); break;
                    case 'Storage': $specs[$spec] = $faker->randomElement(['64GB','128GB','256GB']); break;
                    case 'Camera': $specs[$spec] = $faker->numberBetween(12, 108) . " MP"; break;
                    case 'Processor': $specs[$spec] = $faker->randomElement(['Intel i5','Intel i7','Snapdragon 888','Apple A15']); break;
                    case 'Battery': $specs[$spec] = $faker->numberBetween(3000, 6000) . " mAh"; break;
                    case 'Display Size': $specs[$spec] = $faker->randomElement(['5.5"', '6.1"', '6.7"']); break;
                    case 'Size': $specs[$spec] = $faker->randomElement(['S','M','L','XL']); break;
                    case 'Color': $specs[$spec] = $faker->safeColorName(); break;
                    case 'Material': $specs[$spec] = $faker->randomElement(['Cotton','Leather','Polyester']); break;
                    case 'Water Resistance': $specs[$spec] = $faker->randomElement(['Yes','No']); break;
                    case 'Author': $specs[$spec] = $faker->name(); break;
                    case 'Publisher': $specs[$spec] = $faker->company(); break;
                    case 'Language': $specs[$spec] = $faker->randomElement(['English','French','Spanish']); break;
                    case 'Pages': $specs[$spec] = $faker->numberBetween(100, 800); break;
                    case 'Genre': $specs[$spec] = $faker->randomElement(['Fiction','Romance','Sci-Fi']); break;
                    default: $specs[$spec] = $faker->word();
                }
            }

            $randomSeller = \App\Models\User::where('role', 'seller')->inRandomOrder()->first()->id;


            Product::create([
                'name' => $name,
                'image' => $faker->randomElement($subcat['images']),
                'description' => $faker->randomElement($subcat['descriptions']),
                'price' => $faker->numberBetween($subcat['price'][0], $subcat['price'][1]),
                'stock' => $faker->numberBetween(5, 100),
                //'seller_id' => 1,
                'seller_id' => $randomSeller,     
                'category_id' => $categoryId,
                'subcategory_id' => $subcategoryId,
                'specifications' => json_encode($specs),
                'rating' => $faker->randomFloat(2, 3.5, 5),
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CatalogDemoSeeder extends Seeder
{
    private const CATEGORIES = [
        'science' => ['علوم', 'Science'],
        'novels' => ['روايات', 'Novels'],
        'history' => ['تاريخ', 'History'],
        'philosophy' => ['فلسفة', 'Philosophy'],
        'children' => ['كتب الأطفال', 'Children'],
        'biography' => ['سير ذاتية', 'Biography'],
    ];

    /**
     * Per category: title, title_ar, author, author_ar, price, stock, rating, pages, year, desc_en, desc_ar.
     * Stock is what is left on the shelf (borrowed copies excluded). Pages are approximate; year is the first publication.
     */
    private const BOOKS = [
        'science' => [
            ['Introduction to Light', 'مقدمة في الضوء', 'Library Team', 'فريق المكتبة', 8500, 3, 4.5, 220, 2019,
                'A sample book that explains reflection, colors and lenses with simple examples.',
                'كتاب تجريبي يشرح الانعكاس والألوان والعدسات بأمثلة بسيطة.'],
            ['The Night Sky', 'السماء في الليل', 'Library Team', 'فريق المكتبة', 9000, 2, 4.0, 180, 2021,
                'A sample guide to the stars and planets you can see without a telescope.',
                'دليل تجريبي للنجوم والكواكب التي يمكن رؤيتها دون تلسكوب.'],
            ['A Brief History of Time', 'تاريخ موجز للزمن', 'Stephen Hawking', 'ستيفن هوكينغ', 14000, 4, 4.6, 256, 1988,
                'Hawking walks the general reader through the Big Bang, black holes and the nature of time.',
                'يأخذ هوكينغ القارئ غير المختص في جولة بين الانفجار العظيم والثقوب السوداء وطبيعة الزمن.'],
            ['Cosmos', 'الكون', 'Carl Sagan', 'كارل ساغان', 18000, 2, 4.8, 396, 1980,
                'A tour of the universe that links astronomy with the story of human curiosity.',
                'رحلة في أرجاء الكون تربط علم الفلك بقصة الفضول البشري.'],
            ['Silent Spring', 'الربيع الصامت', 'Rachel Carson', 'راشيل كارسون', 11500, 3, 4.2, 368, 1962,
                'Carson documents what careless use of pesticides does to birds, rivers and people.',
                'توثّق كارسون ما يفعله الاستخدام العشوائي للمبيدات بالطيور والأنهار والبشر.'],
        ],
        'novels' => [
            ['The Old Garden', 'الحديقة القديمة', 'Sample Author', 'مؤلف تجريبي', 7000, 5, 3.5, 310, 2015,
                'A sample novel about a family that returns to its abandoned garden.',
                'رواية تجريبية عن عائلة تعود إلى حديقتها المهجورة.'],
            ['Winter Letters', 'رسائل الشتاء', 'Sample Author', 'مؤلف تجريبي', 6500, 0, 4.8, 275, 2023,
                'A sample novel told through the letters of two friends during one winter.',
                'رواية تجريبية تُروى عبر رسائل صديقين خلال شتاء واحد.'],
            ['Season of Migration to the North', 'موسم الهجرة إلى الشمال', 'Tayeb Salih', 'الطيب صالح', 9500, 4, 4.7, 169, 1966,
                'Back in his Sudanese village, a young man uncovers the troubled London past of a stranger named Mustafa Saeed.',
                'يعود شاب إلى قريته السودانية فيكتشف ماضي الغريب مصطفى سعيد المضطرب في لندن.'],
            ['Men in the Sun', 'رجال في الشمس', 'Ghassan Kanafani', 'غسان كنفاني', 6000, 6, 4.6, 110, 1963,
                'Three Palestinian refugees try to reach Kuwait hidden in a water tanker crossing the desert.',
                'يحاول ثلاثة لاجئين فلسطينيين الوصول إلى الكويت مختبئين في خزان ماء يعبر الصحراء.'],
            ['Palace Walk', 'بين القصرين', 'Naguib Mahfouz', 'نجيب محفوظ', 16000, 2, 4.7, 512, 1956,
                'The first part of the Cairo Trilogy follows a strict father and his family around the 1919 revolution.',
                'الجزء الأول من ثلاثية القاهرة، يتابع أباً صارماً وأسرته في زمن ثورة 1919.'],
            ['One Hundred Years of Solitude', 'مئة عام من العزلة', 'Gabriel García Márquez', 'غابرييل غارسيا ماركيز', 17500, 3, 4.5, 417, 1967,
                'Seven generations of the Buendía family live between the ordinary and the magical in the town of Macondo.',
                'سبعة أجيال من عائلة بوينديا تعيش بين المألوف والعجائبي في بلدة ماكوندو.'],
            ['Crime and Punishment', 'الجريمة والعقاب', 'Fyodor Dostoevsky', 'فيودور دوستويفسكي', 19000, 1, 4.8, 560, 1866,
                'A poor student commits a murder he believes he can justify, then has to live with his conscience.',
                'يرتكب طالب فقير جريمة قتل يظن أنه قادر على تبريرها، ثم يواجه ضميره.'],
        ],
        'history' => [
            ['The Muqaddimah', 'المقدمة', 'Ibn Khaldun', 'ابن خلدون', 22000, 2, 4.7, 512, 1377,
                'Ibn Khaldun studies why states rise and decline, and how economy and social solidarity shape them.',
                'يدرس ابن خلدون أسباب قيام الدول وزوالها وأثر الاقتصاد والعصبية فيها.'],
            ['The Crusades Through Arab Eyes', 'الحروب الصليبية كما رآها العرب', 'Amin Maalouf', 'أمين معلوف', 13500, 4, 4.5, 320, 1983,
                'Maalouf retells two centuries of the Crusades using the accounts of Arab chroniclers.',
                'يعيد معلوف رواية قرنين من الحروب الصليبية اعتماداً على ما كتبه المؤرخون العرب.'],
            ['A History of the Arab Peoples', 'تاريخ الشعوب العربية', 'Albert Hourani', 'ألبرت حوراني', 21000, 3, 4.3, 576, 1991,
                'A broad history of Arab societies from the rise of Islam to the late twentieth century.',
                'تاريخ شامل للمجتمعات العربية من ظهور الإسلام حتى أواخر القرن العشرين.'],
            ['Guns, Germs, and Steel', 'أسلحة، جراثيم، وفولاذ', 'Jared Diamond', 'جارد دايموند', 18500, 5, 4.2, 480, 1997,
                'Diamond argues that geography, crops and animals explain much of the inequality between societies.',
                'يرى دايموند أن الجغرافيا والمحاصيل والحيوانات تفسّر كثيراً من التفاوت بين المجتمعات.'],
            ['Sapiens: A Brief History of Humankind', 'العاقل: تاريخ مختصر للجنس البشري', 'Yuval Noah Harari', 'يوفال نوح هراري', 20000, 0, 4.4, 464, 2011,
                'A fast journey from early humans to modern societies, built around the power of shared stories.',
                'رحلة سريعة من البشر الأوائل إلى المجتمعات الحديثة، محورها قوة القصص المشتركة.'],
        ],
        'philosophy' => [
            ['The Incoherence of the Philosophers', 'تهافت الفلاسفة', 'Al-Ghazali', 'أبو حامد الغزالي', 12000, 3, 4.3, 300, 1095,
                'Al-Ghazali examines twenty claims of the philosophers and questions how well they are proven.',
                'يناقش الغزالي عشرين مسألة من أقوال الفلاسفة ويختبر قوة براهينهم عليها.'],
            ['The Social Contract', 'العقد الاجتماعي', 'Jean-Jacques Rousseau', 'جان جاك روسو', 8000, 4, 4.0, 192, 1762,
                'Rousseau asks what makes political power legitimate and answers with the general will.',
                'يسأل روسو عمّا يجعل السلطة السياسية شرعية، ويجيب بفكرة الإرادة العامة.'],
            ['The Problems of Philosophy', 'مشكلات الفلسفة', 'Bertrand Russell', 'برتراند راسل', 7500, 5, 4.1, 176, 1912,
                'A short, clear introduction to questions about knowledge, truth and what really exists.',
                'مدخل قصير وواضح إلى أسئلة المعرفة والحقيقة وما هو موجود فعلاً.'],
            ["Sophie's World", 'عالم صوفي', 'Jostein Gaarder', 'جوستاين غاردر', 15500, 2, 4.4, 544, 1991,
                'Mysterious letters lead a teenage girl through the history of philosophy.',
                'رسائل غامضة تقود فتاة مراهقة عبر تاريخ الفلسفة.'],
        ],
        'children' => [
            ['The Little Prince', 'الأمير الصغير', 'Antoine de Saint-Exupéry', 'أنطوان دو سانت إكزوبيري', 5500, 0, 4.9, 96, 1943,
                'A pilot stranded in the desert meets a small prince who tells him about his planet and his rose.',
                'يلتقي طيار عالق في الصحراء أميراً صغيراً يحدثه عن كوكبه ووردته.'],
            ["Alice's Adventures in Wonderland", 'أليس في بلاد العجائب', 'Lewis Carroll', 'لويس كارول', 6500, 4, 4.3, 192, 1865,
                'Alice follows a white rabbit down a hole into a world where logic is turned upside down.',
                'تتبع أليس أرنباً أبيض إلى عالم ينقلب فيه المنطق رأساً على عقب.'],
            ['The Adventures of Pinocchio', 'مغامرات بينوكيو', 'Carlo Collodi', 'كارلو كولودي', 6000, 7, 4.1, 224, 1883,
                'A wooden puppet gets into one trouble after another on his way to becoming a real boy.',
                'دمية خشبية تنتقل من ورطة إلى أخرى في طريقها لتصبح طفلاً حقيقياً.'],
            ["Charlotte's Web", 'شبكة شارلوت', 'E. B. White', 'إي. بي. وايت', 5000, 3, 4.6, 192, 1952,
                'A clever spider uses the words in her web to save her friend, a young pig.',
                'عنكبوت ذكية تستخدم كلمات تنسجها في شبكتها لإنقاذ صديقها الخنزير الصغير.'],
            ['Treasure Island', 'جزيرة الكنز', 'Robert Louis Stevenson', 'روبرت لويس ستيفنسون', 7000, 5, 4.2, 240, 1883,
                'Young Jim Hawkins finds a map and sails after pirate gold with Long John Silver on board.',
                'يعثر الفتى جيم هوكنز على خريطة ويبحر خلف ذهب القراصنة برفقة جون سيلفر.'],
        ],
        'biography' => [
            ['The Days', 'الأيام', 'Taha Hussein', 'طه حسين', 7500, 3, 4.6, 160, 1929,
                'Taha Hussein recalls his childhood in an Egyptian village, his blindness and his love of learning.',
                'يستعيد طه حسين طفولته في قرية مصرية وفقدانه البصر وشغفه بالعلم.'],
            ['The Story of My Experiments with Truth', 'قصة تجاربي مع الحقيقة', 'Mahatma Gandhi', 'المهاتما غاندي', 13000, 2, 4.2, 480, 1927,
                'Gandhi describes the personal trials that led him to simple living and nonviolence.',
                'يصف غاندي التجارب الشخصية التي قادته إلى البساطة واللاعنف.'],
            ['The Diary of a Young Girl', 'يوميات آن فرانك', 'Anne Frank', 'آن فرانك', 9000, 4, 4.5, 304, 1947,
                'The diary a teenage girl kept while hiding with her family in occupied Amsterdam.',
                'يوميات كتبتها فتاة مراهقة أثناء اختبائها مع عائلتها في أمستردام المحتلة.'],
            ['Long Walk to Freedom', 'رحلتي الطويلة من أجل الحرية', 'Nelson Mandela', 'نيلسون مانديلا', 23000, 1, 4.7, 656, 1994,
                'Mandela tells his life from a rural childhood through prison to the presidency of South Africa.',
                'يروي مانديلا حياته من طفولته الريفية مروراً بالسجن حتى رئاسة جنوب أفريقيا.'],
        ],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $key => [$ar, $en]) {
            $category = Category::firstOrCreate(['key' => $key], ['ar' => $ar, 'en' => $en]);

            foreach (self::BOOKS[$key] as [$title, $titleAr, $author, $authorAr, $price, $stock, $rating, $pages, $year, $descEn, $descAr]) {
                $sample = in_array($author, ['Library Team', 'Sample Author'], true);
                Book::updateOrCreate(['category_id' => $category->id, 'title' => $title], [
                    'title_ar' => $titleAr, 'author' => $author, 'author_ar' => $authorAr, 'cover' => null,
                    'desc_ar' => $descAr, 'desc_en' => $descEn,
                    'price' => $price, 'stock' => $stock, 'rating' => $rating, 'pages' => $pages, 'year' => $year,
                    'publisher_en' => $sample ? 'Demo Press' : null, 'publisher_ar' => $sample ? 'دار العرض' : null,
                ]);
            }
        }
    }
}

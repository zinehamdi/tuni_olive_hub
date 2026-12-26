<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MarketingService;

class MarketingServicesSeeder extends Seeder
{
    public function run()
    {
        MarketingService::updateOrCreate(['id' => 1], [
            'title_ar' => 'تنمية الصفحات (Growth)',
            'title_en' => 'Page Growth',
            'title_fr' => 'Croissance de la page',
            'price_tnd_weekly' => 215.00,
            'currency' => 'TND',
            'icon_url' => '🌱',
            'results_ar' => 'الهدف: تنمية جمهور الصفحة؛ العدد يتحدد حسب الجمهور والمحتوى والميزانية.',
            'results_en' => 'Goal: grow the page audience. Reach depends on audience, creative, and budget.',
            'results_fr' => 'Objectif : développer l’audience. Les résultats dépendent du public, du contenu et du budget.',
        ]);

        MarketingService::updateOrCreate(['id' => 2], [
            'title_ar' => 'حملة المراسلات (Messaging)',
            'title_en' => 'Messaging Campaign',
            'title_fr' => 'Campagne de messages',
            'price_tnd_weekly' => 260.00,
            'currency' => 'TND',
            'icon_url' => '💬',
            'results_ar' => 'الهدف: جلب استفسارات عبر Messenger أو WhatsApp؛ العدد يتغير حسب العرض والجمهور.',
            'results_en' => 'Goal: generate Messenger or WhatsApp inquiries. Volume depends on the offer and audience.',
            'results_fr' => 'Objectif : obtenir des demandes via Messenger ou WhatsApp. Le volume varie selon l’offre et le public.',
        ]);

        MarketingService::updateOrCreate(['id' => 3], [
            'title_ar' => 'المكالمات الهاتفية (Calls)',
            'title_en' => 'Phone Calls',
            'title_fr' => 'Appels téléphoniques',
            'price_tnd_weekly' => 350.00,
            'currency' => 'TND',
            'icon_url' => '📞',
            'results_ar' => 'الهدف: زيادة الاتصالات المهتمة؛ العدد الفعلي يتأثر بالعرض والاستهداف.',
            'results_en' => 'Goal: attract relevant calls. Actual volume depends on the offer and targeting.',
            'results_fr' => 'Objectif : attirer des appels qualifiés. Le volume varie selon l’offre et le ciblage.',
        ]);

        MarketingService::updateOrCreate(['id' => 4], [
            'title_ar' => 'باقة المواقع والمتاجر الاحترافية (Web/Store Pro)',
            'title_en' => 'Pro Web/Store Package',
            'title_fr' => 'Pack Web/Boutique Pro',
            'price_tnd_weekly' => 550.00,
            'currency' => 'TND',
            'icon_url' => '🛍️',
            'results_ar' => 'الهدف: زيادة الزيارات وتحسين فرص الطلب؛ المبيعات تعتمد على المنتج والسعر وتجربة الشراء.',
            'results_en' => 'Goal: increase visits and improve inquiry opportunities. Sales depend on the product, price, and checkout experience.',
            'results_fr' => 'Objectif : accroître les visites et les demandes. Les ventes dépendent du produit, du prix et du parcours d’achat.',
        ]);

        MarketingService::updateOrCreate(['id' => 5], [
            'title_ar' => 'تصميم علامة تجارية وملصق (Brand & Label)',
            'title_en' => 'Brand & Label Design',
            'title_fr' => 'Design de marque & étiquette',
            'price_tnd_weekly' => 300.00,
            'currency' => 'TND',
            'icon_url' => '🎨',
            'results_ar' => 'هوية بصرية للعلامة وملصق جاهز للطباعة بعد اعتمادك للتصميم.',
            'results_en' => 'Complete visual identity and print-ready label.',
            'results_fr' => 'Identité visuelle complète et étiquette prête à imprimer.',
        ]);
    }
}

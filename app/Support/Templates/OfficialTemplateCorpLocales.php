<?php

namespace App\Support\Templates;

use App\Support\OfficialCatalog;
use App\Support\OfficialCatalogI18n;

/**
 * official-corp 制造型官网的非中文预览与写入内容。
 */
final class OfficialTemplateCorpLocales
{
    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        return [
            'en' => self::locale(
                'en',
                'Company site', 'Chemical manufacturing', 'Manufacturing company site',
                'About, product catalog, sustainability, news and contact for a glycine manufacturer.',
                ['Official', 'Manufacturing', 'Chemicals'],
                'Donghua Jinlong', ['About us', 'Products', 'Sustainability', 'News', 'Contact'],
                'Since 1979 · Glycine R&D and production',
                'Rooted in technological innovation',
                'Committed to environmental protection',
                'Products and capability', 'Glycine, intermediates, chelates, derivatives and companion grades are listed apart.',
                [['Food additives', 'Food-grade glycine for processors; specs follow the intended use.'], ['Fine chemicals', 'Intermediates and derivatives stay in a catalog with detail pages.'], ['Quality and standards', 'Public notes on standards, certificates and batch tracing. Certificates follow the current issued text.']],
                'About Donghua Jinlong', 'A food-additive and fine-chemical manufacturer covering glycine, chelates, pharma intermediates, cosmetic ingredients and feed additives.',
                'News', [['Notice on environmental impact assessment', 'The notice window is in the article.'], ['Workplace safety month plan', 'Hazard checks, drills and training.'], ['Customer visit and technical exchange', 'Public areas and a spec discussion.']],
                'Sustainability', [['Environmental upgrades', 'Emission steps are improved and progress is published.'], ['Smart manufacturing', 'Key steps move onto data capture and batch tracing.'], ['Cleaner energy', 'Cleaner energy use is assessed and advanced.']],
                'Contact us', 'No. 18 Kechuang Road, Demo Park. Phone 400-000-1979. Email donghua@example.com.',
                [['1979', 'Founded'], ['38', 'Patents'], ['700+', 'People'], ['110,000 t', 'Annual output'], ['20,000 t', 'Refined grades']],
                'For specs, samples or a visit, leave a message on the contact page', 'Contact us', 'About us',
            ),
            'es' => self::locale(
                'es',
                'Sitio corporativo', 'Fabricación química', 'Sitio de empresa industrial',
                'Presentación, catálogo, sostenibilidad, noticias y contacto de un fabricante de glicina.',
                ['Corporativo', 'Industria', 'Química'],
                'Donghua Jinlong', ['Sobre nosotros', 'Productos', 'Sostenibilidad', 'Noticias', 'Contacto'],
                'Desde 1979 · I+D y producción de glicina',
                'Un productor de glicina centrado en I+D y fabricación',
                'La portada muestra la propuesta, la empresa, cifras, catálogo por categoría, sostenibilidad, noticias con fecha y contacto.',
                'Productos y capacidad', 'Glicina, intermedios, quelatos, derivados y otros grados se listan por separado.',
                [['Aditivos alimentarios', 'Glicina de grado alimentario; la especificación sigue el uso.'], ['Química fina', 'Intermedios y derivados en catálogo con ficha.'], ['Calidad y normas', 'Notas públicas de normas, certificados y trazabilidad.']],
                'Sobre Donghua Jinlong', 'Fabricante de aditivos alimentarios y química fina: glicina, quelatos, intermedios, cosmética y piensos.',
                'Noticias', [['Aviso de evaluación de impacto ambiental', 'El plazo está en el artículo.'], ['Plan del mes de seguridad', 'Riesgos, simulacros y formación.'], ['Visita de clientes e intercambio técnico', 'Zonas públicas y conversación de especificaciones.']],
                'Sostenibilidad', [['Mejora ambiental', 'Se mejoran las emisiones y se publica el avance.'], ['Fabricación inteligente', 'Los pasos clave pasan a datos y trazabilidad.'], ['Energía limpia', 'Se evalúa y avanza el uso de energía más limpia.']],
                'Contacto', 'N.º 18, calle Kechuang, Parque Demo. Tel. 400-000-1979. Correo donghua@example.com.',
                [['1979', 'Fundación'], ['38', 'Patentes'], ['700+', 'Personas'], ['110.000 t', 'Producción anual'], ['20.000 t', 'Grados refinados']],
                'Para especificaciones, muestras o una visita, escriba en contacto', 'Contactar', 'Sobre nosotros',
            ),
            'fr' => self::locale(
                'fr',
                'Site d’entreprise', 'Fabrication chimique', 'Site d’entreprise industrielle',
                'Présentation, catalogue, développement durable, actualités et contact d’un fabricant de glycine.',
                ['Officiel', 'Industrie', 'Chimie'],
                'Donghua Jinlong', ['À propos', 'Produits', 'Développement durable', 'Actualités', 'Contact'],
                'Depuis 1979 · R&D et production de glycine',
                'Un producteur de glycine axé sur la R&D et la fabrication',
                'L’accueil présente la promesse, l’entreprise, les chiffres, le catalogue par rubrique, le développement durable, les actualités datées et le contact.',
                'Produits et capacité', 'Glycine, intermédiaires, chélates, dérivés et autres grades sont listés à part.',
                [['Additifs alimentaires', 'Glycine de grade alimentaire ; specs selon l’usage.'], ['Chimie fine', 'Intermédiaires et dérivés en catalogue avec fiche.'], ['Qualité et normes', 'Notes publiques sur normes, certificats et traçabilité.']],
                'À propos de Donghua Jinlong', 'Fabricant d’additifs alimentaires et de chimie fine : glycine, chélates, intermédiaires, cosmétique et aliment animal.',
                'Actualités', [['Avis d’évaluation d’impact environnemental', 'Le délai est dans l’article.'], ['Programme du mois de la sécurité', 'Risques, exercices et formation.'], ['Visite clients et échange technique', 'Zones publiques et discussion des specs.']],
                'Développement durable', [['Mise à niveau environnementale', 'Les émissions sont améliorées et l’avancement est publié.'], ['Fabrication intelligente', 'Les étapes clés passent à la collecte et à la traçabilité.'], ['Énergie plus propre', 'L’usage d’énergies plus propres est évalué et avancé.']],
                'Nous contacter', 'N° 18, rue Kechuang, Parc Démo. Tél. 400-000-1979. E-mail donghua@example.com.',
                [['1979', 'Création'], ['38', 'Brevets'], ['700+', 'Personnes'], ['110 000 t', 'Production annuelle'], ['20 000 t', 'Grades raffinés']],
                'Pour specs, échantillons ou visite, écrivez via la page contact', 'Nous contacter', 'À propos',
            ),
            'de' => self::locale(
                'de',
                'Unternehmensseite', 'Chemische Fertigung', 'Website für Fertigungsunternehmen',
                'Profil, Katalog, Nachhaltigkeit, News und Kontakt eines Glycin-Herstellers.',
                ['Offiziell', 'Fertigung', 'Chemie'],
                'Donghua Jinlong', ['Über uns', 'Produkte', 'Nachhaltigkeit', 'News', 'Kontakt'],
                'Seit 1979 · Glycin-Entwicklung und Produktion',
                'Ein Glycin-Hersteller mit Fokus auf Entwicklung und Produktion',
                'Die Startseite zeigt Anspruch, Unternehmen, Kennzahlen, Katalog nach Kategorie, Nachhaltigkeit, datierte News und Kontakt.',
                'Produkte und Leistung', 'Glycin, Zwischenprodukte, Chelate, Derivate und weitere Qualitäten stehen getrennt.',
                [['Lebensmittelzusätze', 'Glycin in Lebensmittelqualität; Spezifikation nach Einsatz.'], ['Feinchemie', 'Zwischenprodukte und Derivate im Katalog mit Detailseite.'], ['Qualität und Normen', 'Öffentliche Hinweise zu Normen, Zertifikaten und Chargen.']],
                'Über Donghua Jinlong', 'Hersteller von Lebensmittelzusatzstoffen und Feinchemikalien: Glycin, Chelate, Zwischenprodukte, Kosmetik und Futtermittel.',
                'News', [['Bekanntmachung zur Umweltverträglichkeit', 'Die Frist steht im Beitrag.'], ['Plan zum Arbeitsschutzmonat', 'Gefahrenprüfung, Übung und Schulung.'], ['Kundenbesuch und fachlicher Austausch', 'Öffentliche Bereiche und Spezifikationsgespräch.']],
                'Nachhaltigkeit', [['Umweltupgrade', 'Emissionsschritte werden verbessert und der Fortschritt veröffentlicht.'], ['Smarte Fertigung', 'Kernschritte gehen auf Datenerfassung und Chargenverfolgung.'], ['Sauberere Energie', 'Sauberere Energie wird geprüft und vorangebracht.']],
                'Kontakt', 'Kechuang-Straße 18, Demo-Park. Tel. 400-000-1979. E-Mail donghua@example.com.',
                [['1979', 'Gegründet'], ['38', 'Patente'], ['700+', 'Mitarbeitende'], ['110.000 t', 'Jahresmenge'], ['20.000 t', 'Raffinierte Qualitäten']],
                'Für Spezifikation, Muster oder Besuch bitte über die Kontaktseite schreiben', 'Kontakt', 'Über uns',
            ),
            'ja' => self::locale(
                'ja',
                '企業サイト', '化学製造', '製造企業の公式サイト',
                'グリシンメーカー向けに、会社紹介、製品、持続可能性、ニュース、問い合わせを置く公式サイト。',
                ['公式', '製造', '化学'],
                '東華金龍', ['私たちについて', '製品情報', '持続可能性', 'ニュース', 'お問い合わせ'],
                '1979年創業 · グリシンの研究開発と生産',
                'グリシンの研究開発と生産に取り組む拠点',
                'トップでは主張、会社紹介、数値、分類ごとの製品、持続可能性、日付付きニュース、連絡先を示します。',
                '製品と能力', 'グリシン、中間体、キレート、誘導体、その他製品を分けて掲載します。',
                [['食品添加物', '食品向けグリシン。仕様は用途に合わせて相談できます。'], ['精密化学品', '中間体と誘導体を目録と詳細ページで管理します。'], ['品質と規格', '規格、認証、ロット追跡の公開説明。証明書は当期文書を正とします。']],
                '東華金龍について', '食品添加物と精密化学品の製造企業。グリシン、キレート、医薬中間体、化粧品原料、飼料添加物を扱います。',
                'ニュース', [['建設項目の環境影響評価公示', '公示期間は本文に記載します。'], ['安全生産月の実施予定', '点検、訓練、研修。'], ['顧客見学と技術交流', '公開エリアの見学と仕様の意見交換。']],
                '持続可能性', [['環境改善', '排出工程を見直し、進捗を公開します。'], ['スマート製造', '重要工程をデータ収集とロット追跡へ移します。'], ['クリーンエネルギー', 'よりクリーンなエネルギーの利用を進めます。']],
                'お問い合わせ', 'デモパーク科創路18号。電話 400-000-1979。メール donghua@example.com。',
                [['1979', '創業年'], ['38', '特許'], ['700+', '人'], ['11万トン', '年産量'], ['2万トン', '精製品']],
                '仕様、サンプル、来訪はお問い合わせページからご連絡ください', 'お問い合わせ', '私たちについて',
            ),
        ];
    }

    /**
     * @param  list<string>  $tags
     * @param  list<string>  $nav
     * @param  list<array{0: string, 1: string}>  $blocks
     * @param  list<array{0: string, 1: string}>  $news
     * @param  list<array{0: string, 1: string}>  $cases
     * @param  list<array{0: string, 1: string}>  $stats
     * @return array<string, mixed>
     */
    private static function locale(
        string $locale,
        string $industry,
        string $style,
        string $title,
        string $summary,
        array $tags,
        string $brand,
        array $nav,
        string $kicker,
        string $headline,
        string $lead,
        string $sectionTitle,
        string $sectionLead,
        array $blocks,
        string $aboutTitle,
        string $aboutText,
        string $newsTitle,
        array $news,
        string $casesTitle,
        array $cases,
        string $contactTitle,
        string $contactText,
        array $stats,
        string $ctaBand,
        string $ctaPrimary,
        string $ctaSecondary,
    ): array {
        $blockRows = [];
        foreach ($blocks as [$t, $x]) {
            $blockRows[] = ['title' => $t, 'text' => $x];
        }
        $newsRows = [];
        foreach ($news as [$t, $x]) {
            $newsRows[] = ['title' => $t, 'text' => $x];
        }
        $caseRows = [];
        foreach ($cases as [$t, $x]) {
            $caseRows[] = ['title' => $t, 'text' => $x];
        }
        $statRows = [];
        foreach ($stats as [$v, $l]) {
            $statRows[] = ['value' => $v, 'label' => $l];
        }

        return [
            'industry' => $industry,
            'style' => $style,
            'title' => $title,
            'summary' => $summary,
            'tags' => $tags,
            'preview' => [
                'brand' => $brand,
                'nav' => $nav,
                'kicker' => $kicker,
                'headline' => $headline,
                'lead' => $lead,
                'section_title' => $sectionTitle,
                'section_lead' => $sectionLead,
                'blocks' => $blockRows,
                'about_title' => $aboutTitle,
                'about_kicker' => match ($locale) {
                    'es' => '—— Fundada en 1979',
                    'fr' => '—— Fondée en 1979',
                    'de' => '—— Gegründet 1979',
                    'ja' => '—— 1979年創業',
                    default => '—— Founded in 1979',
                },
                'about_claim' => match ($locale) {
                    'es' => 'Un productor de glicina centrado en I+D y fabricación',
                    'fr' => 'Un producteur de glycine axé sur la R&D et la fabrication',
                    'de' => 'Ein Glycin-Hersteller mit Fokus auf Forschung und Produktion',
                    'ja' => 'グリシンの研究開発・生産拠点',
                    default => 'A glycine producer focused on R&D and manufacturing',
                },
                'about_text' => $aboutText,
                'explore' => match ($locale) {
                    'es' => 'Saber más',
                    'fr' => 'En savoir plus',
                    'de' => 'Mehr erfahren',
                    'ja' => '詳しく見る',
                    default => 'Explore more',
                },
                'sustain_slogan' => match ($locale) {
                    'es' => 'Trabajamos por una vida más sana y mejor',
                    'fr' => 'Œuvrer pour une vie plus saine et meilleure',
                    'de' => 'Für gesünderes Leben und eine bessere Zukunft',
                    'ja' => 'より健康で、よりよい暮らしのために',
                    default => 'Striving for better human health and a better life',
                },
                'news_title' => $newsTitle,
                'news' => $newsRows,
                'cases_title' => $casesTitle,
                'cases' => $caseRows,
                'contact_title' => $contactTitle,
                'contact_claim' => match ($locale) {
                    'es' => 'Un productor de glicina centrado en I+D y fabricación',
                    'fr' => 'Un producteur de glycine axé sur la R&D et la fabrication',
                    'de' => 'Ein Glycin-Hersteller mit Fokus auf Forschung und Produktion',
                    'ja' => 'グリシンの研究開発・生産拠点',
                    default => 'A glycine producer focused on R&D and manufacturing',
                },
                'contact_text' => $contactText,
                'stats' => $statRows,
                'cta_band' => $ctaBand,
                'cta_primary' => $ctaPrimary,
                'cta_secondary' => $ctaSecondary,
            ],
            'content' => self::content($locale),
        ];
    }

    /** @return array<string, mixed> */
    private static function content(string $locale): array
    {
        $pages = [];
        foreach (OfficialCatalogI18n::pages() as $slug => $byLocale) {
            $row = $byLocale[$locale] ?? [];
            $pages[$slug] = [
                'title' => (string) ($row['title'] ?? ''),
                'excerpt' => (string) ($row['excerpt'] ?? ''),
                'body' => (string) ($row['body'] ?? ''),
                'seo_title' => (string) ($row['seo_title'] ?? ($row['title'] ?? '')),
                'seo_description' => (string) ($row['seo_description'] ?? ($row['excerpt'] ?? '')),
            ];
        }

        $articles = [];
        foreach (OfficialCatalogI18n::articles() as $slug => $byLocale) {
            $row = $byLocale[$locale] ?? [];
            $articles[$slug] = [
                'title' => (string) ($row['title'] ?? ''),
                'category' => (string) ($row['category'] ?? ''),
                'excerpt' => (string) ($row['excerpt'] ?? ''),
                'body' => (string) ($row['body'] ?? ''),
            ];
        }

        $cases = [];
        foreach (OfficialCatalogI18n::cases() as $slug => $byLocale) {
            $row = $byLocale[$locale] ?? [];
            $cases[$slug] = [
                'title' => (string) ($row['title'] ?? ''),
                'client' => (string) ($row['client'] ?? ''),
                'excerpt' => (string) ($row['excerpt'] ?? ''),
                'body' => (string) ($row['body'] ?? ''),
            ];
        }

        $channels = [];
        foreach (OfficialCatalog::channelI18n() as $slug => $byLocale) {
            if ($slug === 'cases') {
                continue;
            }
            $channels[$slug] = (string) ($byLocale[$locale]['title'] ?? '');
        }

        $profile = OfficialCatalogI18n::profile()[$locale] ?? [];

        return [
            'site' => OfficialCatalog::site(),
            'profile' => $profile,
            'channels' => $channels,
            'pages' => $pages,
            'articles' => $articles,
            'cases' => $cases,
        ];
    }
}

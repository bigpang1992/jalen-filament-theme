<?php

namespace App\Support;

/**
 * 官网默认演示内容的多语言稿。zh_CN 以 OfficialCatalog 主字段为准。
 */
final class OfficialCatalogI18n
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function pages(): array
    {
        return [
            'home' => [
                'zh_TW' => [
                    'title' => '專業的甘氨酸研發生產地',
                    'excerpt' => '始於 1979。面向食品、醫藥、飼料與日化客戶，持續把氨基酸原料做穩、做細。',
                    'body' => '<p>我們把研發、生產和質量放在同一條公開說明裡，方便合作方先看清能力，再決定是否來訪或索樣。</p>',
                    'seo_title' => '東華金龍 · 甘氨酸研發生產',
                    'seo_description' => '東華金龍官網演示：產品、質量與聯繫方式可在後台維護。',
                ],
                'en' => [
                    'title' => 'A glycine producer focused on R&D and manufacturing',
                    'excerpt' => 'Since 1979. We supply amino-acid ingredients for food, pharma, feed and personal-care customers.',
                    'body' => '<p>R&D, production and quality notes sit on one public page so partners can judge capability before a visit or sample request.</p>',
                    'seo_title' => 'Donghua Jinlong · Glycine manufacturing',
                    'seo_description' => 'Demo site for Donghua Jinlong. Products, quality notes and contact details stay editable in the admin.',
                ],
                'es' => [
                    'title' => 'Un productor de glicina centrado en I+D y fabricación',
                    'excerpt' => 'Desde 1979. Suministramos aminoácidos para clientes de alimentación, farmacia, piensos y cuidado personal.',
                    'body' => '<p>I+D, producción y calidad se explican en una sola página pública para valorar la capacidad antes de una visita o una muestra.</p>',
                    'seo_title' => 'Donghua Jinlong · Fabricación de glicina',
                    'seo_description' => 'Sitio de demostración de Donghua Jinlong.',
                ],
                'fr' => [
                    'title' => 'Un producteur de glycine axé sur la R&D et la fabrication',
                    'excerpt' => 'Depuis 1979. Nous fournissons des acides aminés aux clients agroalimentaires, pharma, alimentation animale et cosmétique.',
                    'body' => '<p>R&D, production et qualité sont présentées sur une même page publique, pour juger la capacité avant une visite ou un échantillon.</p>',
                    'seo_title' => 'Donghua Jinlong · Fabrication de glycine',
                    'seo_description' => 'Site de démonstration de Donghua Jinlong.',
                ],
                'de' => [
                    'title' => 'Ein Glycin-Hersteller mit Fokus auf Entwicklung und Produktion',
                    'excerpt' => 'Seit 1979. Wir liefern Aminosäure-Rohstoffe für Lebensmittel, Pharma, Futtermittel und Körperpflege.',
                    'body' => '<p>Entwicklung, Produktion und Qualität stehen auf einer öffentlichen Seite, damit Partner die Leistung vor Besuch oder Musteranfrage einschätzen können.</p>',
                    'seo_title' => 'Donghua Jinlong · Glycin-Produktion',
                    'seo_description' => 'Demo-Website von Donghua Jinlong.',
                ],
                'ja' => [
                    'title' => 'グリシンの研究開発と生産に取り組む拠点',
                    'excerpt' => '1979年創業。食品、医薬、飼料、日化のお客様向けにアミノ酸原料を安定して供給します。',
                    'body' => '<p>研究開発、生産、品質を一つの公開説明にまとめ、来訪やサンプル依頼の前に能力を確認できるようにしています。</p>',
                    'seo_title' => '東華金龍 · グリシンの研究開発と生産',
                    'seo_description' => '東華金龍の公式サイトデモ。製品、品質、連絡先は管理画面で更新できます。',
                ],
            ],
            'about' => [
                'zh_TW' => [
                    'title' => '關於我們',
                    'excerpt' => '食品添加劑與精細化工生產企業，公開介紹產能、標準與發展節點。',
                    'body' => self::aboutBodyTw(),
                    'seo_title' => '關於東華金龍',
                    'seo_description' => '公司介紹、標準認證與發展歷程。',
                ],
                'en' => [
                    'title' => 'About us',
                    'excerpt' => 'A food-additive and fine-chemical manufacturer. Capacity, standards and milestones are published here.',
                    'body' => self::aboutBodyEn(),
                    'seo_title' => 'About Donghua Jinlong',
                    'seo_description' => 'Company profile, standards and timeline.',
                ],
                'es' => [
                    'title' => 'Sobre nosotros',
                    'excerpt' => 'Fabricante de aditivos alimentarios y química fina. Capacidad, normas e hitos publicados.',
                    'body' => self::aboutBodyEs(),
                    'seo_title' => 'Sobre Donghua Jinlong',
                    'seo_description' => 'Perfil, normas e historia.',
                ],
                'fr' => [
                    'title' => 'À propos',
                    'excerpt' => 'Fabricant d’additifs alimentaires et de chimie fine. Capacité, normes et jalons publiés.',
                    'body' => self::aboutBodyFr(),
                    'seo_title' => 'À propos de Donghua Jinlong',
                    'seo_description' => 'Présentation, normes et historique.',
                ],
                'de' => [
                    'title' => 'Über uns',
                    'excerpt' => 'Hersteller von Lebensmittelzusatzstoffen und Feinchemikalien. Kapazität, Normen und Meilensteine öffentlich.',
                    'body' => self::aboutBodyDe(),
                    'seo_title' => 'Über Donghua Jinlong',
                    'seo_description' => 'Profil, Normen und Zeitlinie.',
                ],
                'ja' => [
                    'title' => '私たちについて',
                    'excerpt' => '食品添加物と精密化学品の製造企業。能力、規格、沿革を公開します。',
                    'body' => self::aboutBodyJa(),
                    'seo_title' => '東華金龍について',
                    'seo_description' => '会社紹介、規格認証、沿革。',
                ],
            ],
            'sustainability' => [
                'zh_TW' => [
                    'title' => '可持續發展',
                    'excerpt' => '為人類更健康、為生活更美好而不懈努力。',
                    'body' => self::sustainBodyTw(),
                    'seo_title' => '可持續發展',
                    'seo_description' => '環保升級、智能製造與清潔能源的演示說明。',
                ],
                'en' => [
                    'title' => 'Sustainability',
                    'excerpt' => 'Working for healthier people and a better life.',
                    'body' => self::sustainBodyEn(),
                    'seo_title' => 'Sustainability',
                    'seo_description' => 'Demo notes on environmental upgrades, smart manufacturing and cleaner energy.',
                ],
                'es' => [
                    'title' => 'Sostenibilidad',
                    'excerpt' => 'Trabajamos por una vida más sana y mejor.',
                    'body' => self::sustainBodyEs(),
                    'seo_title' => 'Sostenibilidad',
                    'seo_description' => 'Notas de demostración sobre medio ambiente, fabricación inteligente y energía limpia.',
                ],
                'fr' => [
                    'title' => 'Développement durable',
                    'excerpt' => 'Œuvrer pour une vie plus saine et meilleure.',
                    'body' => self::sustainBodyFr(),
                    'seo_title' => 'Développement durable',
                    'seo_description' => 'Notes de démonstration sur l’environnement, l’usine intelligente et l’énergie propre.',
                ],
                'de' => [
                    'title' => 'Nachhaltigkeit',
                    'excerpt' => 'Für gesündere Menschen und ein besseres Leben.',
                    'body' => self::sustainBodyDe(),
                    'seo_title' => 'Nachhaltigkeit',
                    'seo_description' => 'Demo-Hinweise zu Umwelt, smarter Fertigung und sauberer Energie.',
                ],
                'ja' => [
                    'title' => '持続可能性',
                    'excerpt' => 'より健康な暮らしのために努力を続けます。',
                    'body' => self::sustainBodyJa(),
                    'seo_title' => '持続可能性',
                    'seo_description' => '環境改善、スマート製造、クリーンエネルギーに関するデモ説明。',
                ],
            ],
            'services' => [
                'zh_TW' => [
                    'title' => '服務說明',
                    'excerpt' => '索樣、驗廠與日常溝通的合作方式。',
                    'body' => '<p>合作前可先核對產品規格與用途。需要樣品、驗廠或資料時，請通過聯繫頁留言，我們按事項回覆。</p>',
                    'seo_title' => '服務說明',
                    'seo_description' => '索樣、驗廠與溝通方式。',
                ],
                'en' => [
                    'title' => 'How we work',
                    'excerpt' => 'Samples, audits and day-to-day communication.',
                    'body' => '<p>Please check specs and intended use first. For samples, audits or documents, leave a message on the contact page and we will reply by topic.</p>',
                    'seo_title' => 'How we work',
                    'seo_description' => 'Samples, audits and communication.',
                ],
                'es' => [
                    'title' => 'Cómo trabajamos',
                    'excerpt' => 'Muestras, auditorías y comunicación diaria.',
                    'body' => '<p>Revise primero especificaciones y uso. Para muestras, auditorías o documentos, escriba en la página de contacto.</p>',
                    'seo_title' => 'Cómo trabajamos',
                    'seo_description' => 'Muestras, auditorías y comunicación.',
                ],
                'fr' => [
                    'title' => 'Notre façon de travailler',
                    'excerpt' => 'Échantillons, audits et échanges au quotidien.',
                    'body' => '<p>Vérifiez d’abord les specs et l’usage. Pour un échantillon, un audit ou un dossier, écrivez via la page contact.</p>',
                    'seo_title' => 'Notre façon de travailler',
                    'seo_description' => 'Échantillons, audits et communication.',
                ],
                'de' => [
                    'title' => 'Zusammenarbeit',
                    'excerpt' => 'Muster, Audits und laufende Abstimmung.',
                    'body' => '<p>Bitte zuerst Spezifikation und Einsatz prüfen. Für Muster, Audits oder Unterlagen schreiben Sie über die Kontaktseite.</p>',
                    'seo_title' => 'Zusammenarbeit',
                    'seo_description' => 'Muster, Audits und Kommunikation.',
                ],
                'ja' => [
                    'title' => 'サービスの進め方',
                    'excerpt' => 'サンプル、監査、日常の連絡方法。',
                    'body' => '<p>まず仕様と用途をご確認ください。サンプル、工場監査、資料が必要な場合はお問い合わせページからご連絡ください。</p>',
                    'seo_title' => 'サービスの進め方',
                    'seo_description' => 'サンプル、監査、連絡方法。',
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    public static function articles(): array
    {
        return [
            'eia-notice' => self::articleLocales(
                ['建設項目環境影響評價公示', '公示', '就擴建項目環境影響徵求意見，公示期與查閱方式見正文。'],
                ['Notice on environmental impact assessment', 'Notice', 'We invite comments on a proposed expansion. The notice window and how to read the files are in the article.'],
                ['Aviso de evaluación de impacto ambiental', 'Aviso', 'Se solicitan comentarios sobre una ampliación. El plazo y la consulta están en el texto.'],
                ['Avis d’évaluation d’impact environnemental', 'Avis', 'Nous recueillons les avis sur un projet d’extension. Délai et consultation sont dans l’article.'],
                ['Bekanntmachung zur Umweltverträglichkeit', 'Hinweis', 'Wir bitten um Stellungnahmen zu einer Erweiterung. Frist und Einsicht stehen im Beitrag.'],
                ['建設項目の環境影響評価公示', '公示', '拡張計画の環境影響について意見を募ります。期間と閲覧方法は本文に記載します。'],
            ),
            'safety-month' => self::articleLocales(
                ['安全生產月活動安排', '公司動態', '本月圍繞隱患排查、應急演練和崗位培訓展開。'],
                ['Workplace safety month plan', 'Company', 'This month covers hazard checks, emergency drills and role training.'],
                ['Plan del mes de seguridad', 'Empresa', 'Este mes incluye revisión de riesgos, simulacros y formación de puesto.'],
                ['Programme du mois de la sécurité', 'Entreprise', 'Ce mois-ci : contrôle des risques, exercices d’urgence et formation de poste.'],
                ['Plan zum Arbeitsschutzmonat', 'Unternehmen', 'In diesem Monat: Gefahrenprüfung, Notfallübung und Schulung am Arbeitsplatz.'],
                ['安全生産月の実施予定', '会社動向', '今月は危険源の点検、緊急訓練、担当研修を行います。'],
            ),
            'halal-policy' => self::articleLocales(
                ['清真管理政策說明', '公示', '公開清真原料、生產與倉儲的管理要求，便於客戶查閱。'],
                ['Halal management policy', 'Notice', 'We publish how halal materials, production and storage are managed so customers can review them.'],
                ['Política de gestión halal', 'Aviso', 'Publicamos cómo se gestionan materias, producción y almacén halal para consulta de clientes.'],
                ['Politique de gestion halal', 'Avis', 'Nous publions la gestion des matières, de la production et du stockage halal.'],
                ['Halal-Managementrichtlinie', 'Hinweis', 'Wir veröffentlichen, wie Halal-Rohstoffe, Produktion und Lager geführt werden.'],
                ['ハラール管理方針の説明', '公示', '原料、生産、保管の管理要件を公開し、お客様が確認できるようにします。'],
            ),
            'quality-training' => self::articleLocales(
                ['質量與安全專項培訓', '公司動態', '組織質檢、倉儲和班組人員完成當期培訓。'],
                ['Quality and safety training', 'Company', 'QC, warehouse and shift teams completed the current training cycle.'],
                ['Formación de calidad y seguridad', 'Empresa', 'Calidad, almacén y turnos completaron la formación del periodo.'],
                ['Formation qualité et sécurité', 'Entreprise', 'Contrôle, entrepôt et équipes ont suivi la formation du cycle.'],
                ['Schulung zu Qualität und Sicherheit', 'Unternehmen', 'QS, Lager und Schichten haben die aktuelle Schulung abgeschlossen.'],
                ['品質と安全の专项研修', '会社動向', '品質検査、倉庫、班組が当期の研修を修了しました。'],
            ),
            'visit-exchange' => self::articleLocales(
                ['接待客戶參觀與技術交流', '公司動態', '來訪團隊參觀公開區域，並就規格與交付交換意見。'],
                ['Customer visit and technical exchange', 'Company', 'Visiting teams toured public areas and discussed specs and delivery.'],
                ['Visita de clientes e intercambio técnico', 'Empresa', 'Los equipos visitantes recorrieron zonas públicas y hablaron de especificaciones y entrega.'],
                ['Visite clients et échange technique', 'Entreprise', 'Les équipes ont visité les zones publiques et échangé sur les specs et la livraison.'],
                ['Kundenbesuch und fachlicher Austausch', 'Unternehmen', 'Besucher sahen öffentliche Bereiche und sprachen über Spezifikation und Lieferung.'],
                ['顧客見学と技術交流', '会社動向', '来訪チームが公開エリアを見学し、仕様と納入について意見を交わしました。'],
            ),
        ];
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    public static function categories(): array
    {
        return [
            'glycine' => self::pairLocales(
                ['甘氨酸', '工業、食品、醫藥與飼料用途的氨基乙酸系列。'],
                ['Glycine', 'Aminoacetic acid grades for industry, food, pharma and feed.'],
                ['Glicina', 'Ácido aminoacético para industria, alimentación, farmacia y piensos.'],
                ['Glycine', 'Acide aminoacétique pour l’industrie, l’alimentation, la pharma et l’aliment animal.'],
                ['Glycin', 'Aminoessigsäure für Industrie, Lebensmittel, Pharma und Futtermittel.'],
                ['グリシン', '工業、食品、医薬、飼料向けのアミノ酢酸シリーズ。'],
            ),
            'intermediates' => self::pairLocales(
                ['醫藥中間體', '海因及甘氨酸衍生中間體。'],
                ['Pharma intermediates', 'Hydantoin and glycine-derived intermediates.'],
                ['Intermedios farmacéuticos', 'Hidantoína e intermedios derivados de glicina.'],
                ['Intermédiaires pharmaceutiques', 'Hydantoïne et intermédiaires dérivés de la glycine.'],
                ['Pharma-Zwischenprodukte', 'Hydantoin und von Glycin abgeleitete Zwischenprodukte.'],
                ['医薬中間体', 'ヒダントインとグリシン誘導の中間体。'],
            ),
            'chelates' => self::pairLocales(
                ['甘氨酸微量元素螯合物', '鎂、鋅、亞鐵、鈣、銅、錳等螯合與絡合產品。'],
                ['Glycine trace-element chelates', 'Magnesium, zinc, ferrous, calcium, copper, manganese and related complexes.'],
                ['Quelatos de oligoelementos', 'Magnesio, zinc, ferroso, calcio, cobre, manganeso y complejos relacionados.'],
                ['Chélates d’oligo-éléments', 'Magnésium, zinc, ferreux, calcium, cuivre, manganèse et complexes associés.'],
                ['Glycin-Spurenelement-Chelate', 'Magnesium, Zink, Eisen(II), Calcium, Kupfer, Mangan und verwandte Komplexe.'],
                ['グリシン微量元素キレート', 'マグネシウム、亜鉛、第一鉄、カルシウム、銅、マンガンなどのキレートと錯体。'],
            ),
            'derivatives' => self::pairLocales(
                ['甘氨酸衍生物', '甘氨酸鈉、甘氨酸硼等衍生產品。'],
                ['Glycine derivatives', 'Sodium glycinate, boron glycine and related grades.'],
                ['Derivados de glicina', 'Glicinato de sodio, glicina de boro y grados relacionados.'],
                ['Dérivés de glycine', 'Glycinate de sodium, glycine de bore et grades associés.'],
                ['Glycin-Derivate', 'Natriumglycinat, Bor-Glycin und verwandte Qualitäten.'],
                ['グリシン誘導体', 'グリシンナトリウム、ホウ素グリシンなど。'],
            ),
            'others' => self::pairLocales(
                ['其他產品', '配套無機鹽與添加劑品種。'],
                ['Other products', 'Companion inorganic salts and additives.'],
                ['Otros productos', 'Sales inorgánicas y aditivos de apoyo.'],
                ['Autres produits', 'Sels inorganiques et additifs associés.'],
                ['Weitere Produkte', 'Begleitende anorganische Salze und Zusatzstoffe.'],
                ['その他製品', '関連する無機塩と添加剤。'],
            ),
        ];
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    public static function products(): array
    {
        $map = [
            'glycine-industrial' => ['工業用氨基乙酸', '用於工業合成與下游加工的甘氨酸。', 'Industrial aminoacetic acid', 'Glycine for industrial synthesis and downstream processing.', 'Ácido aminoacético industrial', 'Glicina para síntesis industrial y proceso posterior.', 'Acide aminoacétique industriel', 'Glycine pour synthèse industrielle et transformation.', 'Industrielle Aminoessigsäure', 'Glycin für industrielle Synthese und Weiterverarbeitung.', '工業用アミノ酢酸', '工業合成と下流加工向けのグリシン。'],
            'glycine-food' => ['食品添加劑用甘氨酸', '面向食品加工的氨基酸原料，規格可按用途溝通。', 'Food-additive glycine', 'Amino-acid ingredient for food processing; specs can follow the intended use.', 'Glicina para aditivo alimentario', 'Aminoácido para proceso alimentario; la especificación se acuerda según el uso.', 'Glycine pour additif alimentaire', 'Acide aminé pour l’agroalimentaire ; specs selon l’usage.', 'Glycin als Lebensmittelzusatz', 'Aminosäure für die Lebensmittelverarbeitung; Spezifikation nach Einsatz.', '食品添加物用グリシン', '食品加工向けのアミノ酸原料。仕様は用途に合わせて相談できます。'],
            'glycine-pharma' => ['醫藥領域用甘氨酸', '供醫藥相關客戶評估的甘氨酸品種。', 'Pharmaceutical glycine', 'A glycine grade for pharmaceutical evaluation.', 'Glicina de uso farmacéutico', 'Grado de glicina para evaluación farmacéutica.', 'Glycine à usage pharmaceutique', 'Grade de glycine pour évaluation pharmaceutique.', 'Glycin für den Pharmabereich', 'Glycinqualität zur pharmazeutischen Bewertung.', '医薬分野用グリシン', '医薬関連のお客様が評価するためのグリシン。'],
            'glycine-feed' => ['飼料添加劑用甘氨酸', '用於飼料配方的氨基酸原料。', 'Feed-additive glycine', 'Amino-acid ingredient for feed formulas.', 'Glicina para piensos', 'Aminoácido para fórmulas de pienso.', 'Glycine pour aliment animal', 'Acide aminé pour formules d’aliment animal.', 'Glycin als Futtermittelzusatz', 'Aminosäure für Futtermittelrezepturen.', '飼料添加物用グリシン', '飼料配合向けのアミノ酸原料。'],
            'hydantoin' => ['海因（乙內酰脲）', '常用醫藥中間體，可供下游合成評估。', 'Hydantoin', 'A common pharma intermediate for downstream synthesis.', 'Hidantoína', 'Intermedio farmacéutico habitual para síntesis posterior.', 'Hydantoïne', 'Intermédiaire pharmaceutique courant pour synthèse aval.', 'Hydantoin', 'Übliches Pharma-Zwischenprodukt für die Folgesynthese.', 'ヒダントイン', '下流合成の評価に使える一般的な医薬中間体。'],
            'sodium-glycinate-carbonate' => ['一甘氨酸鈉碳酸鹽', '亦稱 N-羧基甘氨酸二鈉，用於相關合成路線。', 'Sodium glycinate carbonate', 'Also called disodium N-carboxyglycinate; used on related synthesis routes.', 'Carbonato de glicinato de sodio', 'También llamado N-carboxiglicinato disódico; para rutas de síntesis relacionadas.', 'Carbonate de glycinate de sodium', 'Aussi appelé N-carboxyglycinate disodique ; pour des voies de synthèse associées.', 'Natriumglycinatcarbonat', 'Auch Dinatrium-N-carboxyglycinat; für verwandte Synthesewege.', 'グリシンナトリウム炭酸塩', 'N-カルボキシグリシン二ナトリウムとも呼び、関連する合成経路に用います。'],
            'disodium-glycinate-carbonate' => ['二甘氨酸鈉碳酸鹽', '甘氨酸衍生中間體，供配方與合成客戶選用。', 'Disodium glycinate carbonate', 'A glycine-derived intermediate for formulation and synthesis.', 'Carbonato de diglicinato de sodio', 'Intermedio derivado de glicina para formulación y síntesis.', 'Carbonate de diglycinate de sodium', 'Intermédiaire dérivé de la glycine pour formulation et synthèse.', 'Dinatriumglycinatcarbonat', 'Von Glycin abgeleitetes Zwischenprodukt für Rezeptur und Synthese.', 'ジグリシンナトリウム炭酸塩', '配合と合成のお客様向けのグリシン誘導中間体。'],
            'benzylidene-hydantoin' => ['5-亞芐基海因', '海因系列下游品種。', '5-Benzylidenehydantoin', 'A downstream grade in the hydantoin series.', '5-bencilidenhidantoína', 'Grado posterior de la serie de hidantoína.', '5-benzylidène hydantoïne', 'Grade aval de la série hydantoïne.', '5-Benzylidenhydantoin', 'Folgequalität der Hydantoin-Reihe.', '5-ベンジリデンヒダントイン', 'ヒダントイン系列の下流品種。'],
            'chelate-magnesium' => ['甘氨酸鎂', '微量元素螯合系列中的鎂品種。', 'Magnesium glycinate', 'The magnesium grade in the chelate series.', 'Glicinato de magnesio', 'Grado de magnesio de la serie de quelatos.', 'Glycinate de magnésium', 'Grade magnésium de la série des chélates.', 'Magnesiumglycinat', 'Magnesiumqualität der Chelatreihe.', 'グリシンマグネシウム', 'キレートシリーズのマグネシウム品種。'],
            'chelate-zinc' => ['甘氨酸鋅', '微量元素螯合系列中的鋅品種。', 'Zinc glycinate', 'The zinc grade in the chelate series.', 'Glicinato de zinc', 'Grado de zinc de la serie de quelatos.', 'Glycinate de zinc', 'Grade zinc de la série des chélates.', 'Zinkglycinat', 'Zinkqualität der Chelatreihe.', 'グリシン亜鉛', 'キレートシリーズの亜鉛品種。'],
            'chelate-ferrous' => ['甘氨酸亞鐵', '亞鐵螯合品種，供配方客戶評估。', 'Ferrous glycinate', 'A ferrous chelate grade for formula evaluation.', 'Glicinato ferroso', 'Quelato ferroso para evaluación de fórmulas.', 'Glycinate ferreux', 'Chélate ferreux pour évaluation de formule.', 'Eisen(II)-glycinat', 'Eisen(II)-Chelat zur Rezepturbewertung.', 'グリシン第一鉄', '配合のお客様が評価する第一鉄キレート。'],
            'chelate-calcium' => ['甘氨酸鈣', '鈣源螯合品種。', 'Calcium glycinate', 'A calcium-source chelate grade.', 'Glicinato de calcio', 'Quelato como fuente de calcio.', 'Glycinate de calcium', 'Chélate source de calcium.', 'Calciumglycinat', 'Chelat als Calciumquelle.', 'グリシンカルシウム', 'カルシウム源のキレート品種。'],
            'chelate-iron-complex' => ['甘氨酸鐵絡合物', '鐵絡合品種，與亞鐵規格分開維護。', 'Iron glycine complex', 'An iron complex grade, kept separate from the ferrous spec.', 'Complejo de hierro y glicina', 'Complejo de hierro, separado de la especificación ferrosa.', 'Complexe fer-glycine', 'Complexe de fer, distinct de la spec ferreuse.', 'Eisen-Glycin-Komplex', 'Eisenkomplex, getrennt von der Eisen(II)-Spezifikation.', 'グリシン鉄錯体', '第一鉄規格とは分けて管理する鉄錯体。'],
            'chelate-copper' => ['甘氨酸銅', '銅螯合品種。', 'Copper glycinate', 'A copper chelate grade.', 'Glicinato de cobre', 'Quelato de cobre.', 'Glycinate de cuivre', 'Chélate de cuivre.', 'Kupferglycinat', 'Kupferchelat.', 'グリシン銅', '銅のキレート品種。'],
            'chelate-manganese' => ['甘氨酸錳', '錳螯合品種。', 'Manganese glycinate', 'A manganese chelate grade.', 'Glicinato de manganeso', 'Quelato de manganeso.', 'Glycinate de manganèse', 'Chélate de manganèse.', 'Manganglycinat', 'Manganchelat.', 'グリシンマンガン', 'マンガンのキレート品種。'],
            'sodium-glycinate' => ['甘氨酸鈉', '甘氨酸衍生產品。', 'Sodium glycinate', 'A glycine derivative.', 'Glicinato de sodio', 'Derivado de glicina.', 'Glycinate de sodium', 'Dérivé de glycine.', 'Natriumglycinat', 'Ein Glycin-Derivat.', 'グリシンナトリウム', 'グリシンの誘導品種。'],
            'boron-glycine' => ['甘氨酸硼', '甘氨酸衍生產品。', 'Boron glycine', 'A glycine derivative.', 'Glicina de boro', 'Derivado de glicina.', 'Glycine de bore', 'Dérivé de glycine.', 'Bor-Glycin', 'Ein Glycin-Derivat.', 'ホウ素グリシン', 'グリシンの誘導品種。'],
            'ammonium-chloride' => ['氯化銨', '配套無機鹽品種。', 'Ammonium chloride', 'A companion inorganic salt.', 'Cloruro de amonio', 'Sal inorgánica de apoyo.', 'Chlorure d’ammonium', 'Sel inorganique associé.', 'Ammoniumchlorid', 'Begleitendes anorganisches Salz.', '塩化アンモニウム', '関連する無機塩。'],
            'betaine-hcl' => ['鹽酸甜菜鹼', '配套添加劑品種。', 'Betaine hydrochloride', 'A companion additive grade.', 'Clorhidrato de betaína', 'Aditivo de apoyo.', 'Chlorhydrate de bétaïne', 'Additif associé.', 'Betainhydrochlorid', 'Begleitender Zusatzstoff.', '塩酸ベタイン', '関連する添加剤。'],
        ];

        $out = [];
        foreach ($map as $slug => $row) {
            $out[$slug] = self::productLocales($row);
        }

        return $out;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function profile(): array
    {
        return [
            'zh_TW' => [
                'address' => '演示園區科創路18號',
                'hours' => '週一至週五 8:30–17:30',
                'about_lead' => '東華金龍從事食品添加劑與精細化工產品的研發生產，產品覆蓋甘氨酸、微量元素螯合物、醫藥中間體、化妝品原料和飼料添加劑。',
                'stats' => [
                    ['value' => '1979', 'label' => '年創立'],
                    ['value' => '38', 'label' => '項專利'],
                    ['value' => '700+', 'label' => '人'],
                    ['value' => '11 萬噸', 'label' => '年產量'],
                    ['value' => '2 萬噸', 'label' => '精製品'],
                ],
            ],
            'en' => [
                'address' => 'No. 18 Kechuang Road, Demo Park',
                'hours' => 'Mon–Fri 8:30–17:30',
                'about_lead' => 'Donghua Jinlong develops and manufactures food additives and fine chemicals, covering glycine, trace-element chelates, pharma intermediates, cosmetic ingredients and feed additives.',
                'stats' => [
                    ['value' => '1979', 'label' => 'Founded'],
                    ['value' => '38', 'label' => 'Patents'],
                    ['value' => '700+', 'label' => 'People'],
                    ['value' => '110,000 t', 'label' => 'Annual output'],
                    ['value' => '20,000 t', 'label' => 'Refined grades'],
                ],
            ],
            'es' => [
                'address' => 'N.º 18, calle Kechuang, Parque Demo',
                'hours' => 'Lun–Vie 8:30–17:30',
                'about_lead' => 'Donghua Jinlong desarrolla y fabrica aditivos alimentarios y química fina: glicina, quelatos, intermedios, ingredientes cosméticos y aditivos para piensos.',
                'stats' => [
                    ['value' => '1979', 'label' => 'Fundación'],
                    ['value' => '38', 'label' => 'Patentes'],
                    ['value' => '700+', 'label' => 'Personas'],
                    ['value' => '110.000 t', 'label' => 'Producción anual'],
                    ['value' => '20.000 t', 'label' => 'Grados refinados'],
                ],
            ],
            'fr' => [
                'address' => 'N° 18, rue Kechuang, Parc Démo',
                'hours' => 'Lun–Ven 8:30–17:30',
                'about_lead' => 'Donghua Jinlong développe et fabrique des additifs alimentaires et de la chimie fine : glycine, chélates, intermédiaires, ingrédients cosmétiques et additifs pour l’aliment animal.',
                'stats' => [
                    ['value' => '1979', 'label' => 'Création'],
                    ['value' => '38', 'label' => 'Brevets'],
                    ['value' => '700+', 'label' => 'Personnes'],
                    ['value' => '110 000 t', 'label' => 'Production annuelle'],
                    ['value' => '20 000 t', 'label' => 'Grades raffinés'],
                ],
            ],
            'de' => [
                'address' => 'Kechuang-Straße 18, Demo-Park',
                'hours' => 'Mo–Fr 8:30–17:30',
                'about_lead' => 'Donghua Jinlong entwickelt und fertigt Lebensmittelzusatzstoffe und Feinchemikalien: Glycin, Chelate, Zwischenprodukte, Kosmetikrohstoffe und Futtermittelzusätze.',
                'stats' => [
                    ['value' => '1979', 'label' => 'Gegründet'],
                    ['value' => '38', 'label' => 'Patente'],
                    ['value' => '700+', 'label' => 'Mitarbeitende'],
                    ['value' => '110.000 t', 'label' => 'Jahresmenge'],
                    ['value' => '20.000 t', 'label' => 'Raffinierte Qualitäten'],
                ],
            ],
            'ja' => [
                'address' => 'デモパーク科創路18号',
                'hours' => '月〜金 8:30–17:30',
                'about_lead' => '東華金龍は食品添加物と精密化学品の研究開発・生産を行い、グリシン、微量元素キレート、医薬中間体、化粧品原料、飼料添加物を扱います。',
                'stats' => [
                    ['value' => '1979', 'label' => '創業年'],
                    ['value' => '38', 'label' => '特許'],
                    ['value' => '700+', 'label' => '人'],
                    ['value' => '11万トン', 'label' => '年産量'],
                    ['value' => '2万トン', 'label' => '精製品'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    public static function cases(): array
    {
        return [
            'cafe-brand' => self::caseLocales(
                ['食品添加劑客戶驗廠接待', '食品客戶', '按約定路線參觀公開區域，並核對規格資料。'],
                ['Food-additive customer audit visit', 'Food customer', 'Visitors follow an agreed route through public areas and check spec files.'],
                ['Visita de auditoría de cliente alimentario', 'Cliente alimentario', 'El recorrido sigue la ruta acordada por zonas públicas y se revisan las especificaciones.'],
                ['Visite d’audit d’un client alimentaire', 'Client alimentaire', 'Le parcours suit l’itinéraire convenu dans les zones publiques et les specs sont vérifiées.'],
                ['Auditbesuch eines Lebensmittelkunden', 'Lebensmittelkunde', 'Besucher folgen der vereinbarten Route durch öffentliche Bereiche und prüfen Spezifikationen.'],
                ['食品添加物顧客の監査見学', '食品顧客', '合意したルートで公開エリアを見学し、仕様資料を確認します。'],
            ),
            'studio-folio' => self::caseLocales(
                ['飼料原料供貨說明', '飼料客戶', '把包裝、批次與索樣流程寫成可更新的說明。'],
                ['Feed ingredient supply notes', 'Feed customer', 'Packing, batches and sample requests are written as notes the team can update.'],
                ['Notas de suministro para piensos', 'Cliente de piensos', 'Envase, lotes y muestras quedan en notas actualizables.'],
                ['Notes de fourniture pour l’aliment animal', 'Client aliment animal', 'Conditionnement, lots et échantillons sont décrits dans des notes actualisables.'],
                ['Lieferhinweise für Futtermittel', 'Futtermittelkunde', 'Verpackung, Chargen und Musteranfragen stehen in pflegbaren Hinweisen.'],
                ['飼料原料の供給説明', '飼料顧客', '包装、ロット、サンプル依頼を更新できる説明にまとめます。'],
            ),
            'edu-site' => self::caseLocales(
                ['醫藥中間體資料對接', '醫藥客戶', '按用途提供目錄與溝通窗口，不做誇大承諾。'],
                ['Pharma intermediate document handover', 'Pharma customer', 'Catalogues and a contact window follow the intended use, without overstated claims.'],
                ['Entrega de documentos de intermedios', 'Cliente farmacéutico', 'Catálogo y ventana de contacto según el uso, sin promesas exageradas.'],
                ['Remise de dossiers d’intermédiaires', 'Client pharma', 'Catalogue et contact selon l’usage, sans promesse excessive.'],
                ['Unterlagenübergabe für Zwischenprodukte', 'Pharmakunde', 'Katalog und Kontaktfenster nach Einsatz, ohne überzogene Zusagen.'],
                ['医薬中間体の資料受け渡し', '医薬顧客', '用途に合わせて目録と連絡窓口を示し、誇大な約束はしません。'],
            ),
        ];
    }

    /**
     * @param  list<string>  $tw
     * @param  list<string>  $en
     * @param  list<string>  $es
     * @param  list<string>  $fr
     * @param  list<string>  $de
     * @param  list<string>  $ja
     * @return array<string, array<string, string>>
     */
    private static function articleLocales(array $tw, array $en, array $es, array $fr, array $de, array $ja): array
    {
        return [
            'zh_TW' => self::articleFields($tw),
            'en' => self::articleFields($en),
            'es' => self::articleFields($es),
            'fr' => self::articleFields($fr),
            'de' => self::articleFields($de),
            'ja' => self::articleFields($ja),
        ];
    }

    /**
     * @param  list<string>  $row
     * @return array<string, string>
     */
    private static function articleFields(array $row): array
    {
        return [
            'title' => $row[0],
            'category' => $row[1],
            'excerpt' => $row[2],
            'body' => '<p>'.$row[2].'</p>',
        ];
    }

    /**
     * @param  list<string>  $tw
     * @param  list<string>  $en
     * @param  list<string>  $es
     * @param  list<string>  $fr
     * @param  list<string>  $de
     * @param  list<string>  $ja
     * @return array<string, array<string, string>>
     */
    private static function pairLocales(array $tw, array $en, array $es, array $fr, array $de, array $ja): array
    {
        return [
            'zh_TW' => ['title' => $tw[0], 'excerpt' => $tw[1]],
            'en' => ['title' => $en[0], 'excerpt' => $en[1]],
            'es' => ['title' => $es[0], 'excerpt' => $es[1]],
            'fr' => ['title' => $fr[0], 'excerpt' => $fr[1]],
            'de' => ['title' => $de[0], 'excerpt' => $de[1]],
            'ja' => ['title' => $ja[0], 'excerpt' => $ja[1]],
        ];
    }

    /**
     * @param  list<string>  $row
     * @return array<string, array<string, string>>
     */
    private static function productLocales(array $row): array
    {
        $locales = ['zh_TW', 'en', 'es', 'fr', 'de', 'ja'];
        $out = [];
        foreach ($locales as $i => $locale) {
            $title = $row[$i * 2];
            $excerpt = $row[$i * 2 + 1];
            $out[$locale] = [
                'title' => $title,
                'excerpt' => $excerpt,
                'body' => '<p>'.$excerpt.'</p>',
                'specs' => $excerpt,
            ];
        }

        return $out;
    }

    /**
     * @param  list<string>  $tw
     * @param  list<string>  $en
     * @param  list<string>  $es
     * @param  list<string>  $fr
     * @param  list<string>  $de
     * @param  list<string>  $ja
     * @return array<string, array<string, string>>
     */
    private static function caseLocales(array $tw, array $en, array $es, array $fr, array $de, array $ja): array
    {
        return [
            'zh_TW' => self::caseFields($tw),
            'en' => self::caseFields($en),
            'es' => self::caseFields($es),
            'fr' => self::caseFields($fr),
            'de' => self::caseFields($de),
            'ja' => self::caseFields($ja),
        ];
    }

    /**
     * @param  list<string>  $row
     * @return array<string, string>
     */
    private static function caseFields(array $row): array
    {
        return [
            'title' => $row[0],
            'client' => $row[1],
            'excerpt' => $row[2],
            'body' => '<p>'.$row[2].'</p>',
        ];
    }

    private static function aboutBodyTw(): string
    {
        return '<p>東華金龍紮根演示園區，主營食品添加劑與精細化工。公開介紹側重研發生產、質量體系和可核驗的經營數據，方便客戶在來訪前建立基本判斷。</p>'
            .'<p>產品線覆蓋甘氨酸及其螯合物、醫藥中間體、化妝品原料和飼料添加劑。質量工作圍繞原料、過程與出廠檢驗展開，批次資料可按約定提供。</p>'
            .'<h2>標準與認證</h2>'
            .'<p>公司參與多項行業與食品安全國家標準的制修訂討論。產品規格可對照 GMP，以及 FCC、USP、BP、EP 等常見標準進行溝通。體系與合規方面，公開說明涵蓋 ISO、BRC、HALAL、KOSHER、REACH 等客戶常查項目，具體證書以當期有效文本為準。</p>'
            .'<h2>發展歷程</h2><ul>'
            .'<li>1979 年：建廠起步，開始氨基酸相關生產。</li>'
            .'<li>2000 年：公司成立，經營主體與對外合作逐步規範。</li>'
            .'<li>2009 年：園區一期投入使用，產能與配套完善。</li>'
            .'<li>2015 年：精製車間建成，提升精製與分級能力。</li>'
            .'<li>2019 年：走過四十週年，繼續擴充質量與研發投入。</li>'
            .'<li>2022 年：推進智慧工廠，把關鍵工序納入可追溯管理。</li>'
            .'</ul>';
    }

    private static function aboutBodyEn(): string
    {
        return '<p>Donghua Jinlong works from a demonstration campus and focuses on food additives and fine chemicals. The public profile covers R&D, manufacturing, quality systems and figures partners can check before a visit.</p>'
            .'<p>The range includes glycine and its chelates, pharma intermediates, cosmetic ingredients and feed additives. Quality work follows incoming, in-process and outgoing checks; batch files can be shared as agreed.</p>'
            .'<h2>Standards and certificates</h2>'
            .'<p>The company has taken part in discussions on industry and food-safety national standards. Specs can be discussed against GMP and common references such as FCC, USP, BP and EP. Public notes also cover ISO, BRC, HALAL, KOSHER and REACH items customers often ask about. Certificates are valid only in their current issued form.</p>'
            .'<h2>Timeline</h2><ul>'
            .'<li>1979: The plant started amino-acid related production.</li>'
            .'<li>2000: The company was established and external cooperation became more formal.</li>'
            .'<li>2009: Phase one of the park went into use.</li>'
            .'<li>2015: The refined-products workshop was completed.</li>'
            .'<li>2019: The fortieth year, with continued quality and R&D investment.</li>'
            .'<li>2022: Work on a smarter plant brought key steps into traceable control.</li>'
            .'</ul>';
    }

    private static function aboutBodyEs(): string
    {
        return '<p>Donghua Jinlong trabaja desde un campus de demostración y se dedica a aditivos alimentarios y química fina. El perfil público cubre I+D, fabricación, calidad y cifras que se pueden contrastar.</p>'
            .'<p>La gama incluye glicina y sus quelatos, intermedios, ingredientes cosméticos y aditivos para piensos. La calidad sigue controles de entrada, proceso y salida.</p>'
            .'<h2>Normas y certificados</h2>'
            .'<p>La empresa ha participado en debates sobre normas sectoriales y de seguridad alimentaria. Las especificaciones pueden contrastarse con GMP y referencias como FCC, USP, BP y EP. También se mencionan ISO, BRC, HALAL, KOSHER y REACH. Los certificados valen solo en su texto vigente.</p>'
            .'<h2>Historia</h2><ul>'
            .'<li>1979: Arranque de la planta y producción relacionada con aminoácidos.</li>'
            .'<li>2000: Constitución de la empresa.</li>'
            .'<li>2009: Puesta en marcha de la primera fase del parque.</li>'
            .'<li>2015: Taller de productos refinados.</li>'
            .'<li>2019: Cuarenta aniversario.</li>'
            .'<li>2022: Avance hacia una planta más inteligente y trazable.</li>'
            .'</ul>';
    }

    private static function aboutBodyFr(): string
    {
        return '<p>Donghua Jinlong opère depuis un campus de démonstration et se consacre aux additifs alimentaires et à la chimie fine. Le profil public présente R&D, fabrication, qualité et chiffres vérifiables.</p>'
            .'<p>La gamme comprend la glycine et ses chélates, des intermédiaires, des ingrédients cosmétiques et des additifs pour l’aliment animal. La qualité suit les contrôles d’entrée, de process et de sortie.</p>'
            .'<h2>Normes et certificats</h2>'
            .'<p>L’entreprise a participé à des échanges sur des normes sectorielles et de sécurité alimentaire. Les specs peuvent être discutées selon les GMP et des références comme FCC, USP, BP et EP. Les notes publiques citent aussi ISO, BRC, HALAL, KOSHER et REACH. Les certificats ne valent que dans leur version en cours.</p>'
            .'<h2>Historique</h2><ul>'
            .'<li>1979 : démarrage de l’usine et production liée aux acides aminés.</li>'
            .'<li>2000 : création de la société.</li>'
            .'<li>2009 : mise en service de la première phase du parc.</li>'
            .'<li>2015 : atelier de produits raffinés.</li>'
            .'<li>2019 : quarantième année.</li>'
            .'<li>2022 : usine plus intelligente et étapes traçables.</li>'
            .'</ul>';
    }

    private static function aboutBodyDe(): string
    {
        return '<p>Donghua Jinlong arbeitet von einem Demo-Campus aus und fertigt Lebensmittelzusatzstoffe und Feinchemikalien. Das öffentliche Profil nennt Entwicklung, Produktion, Qualität und prüfbare Kennzahlen.</p>'
            .'<p>Das Sortiment umfasst Glycin und dessen Chelate, Zwischenprodukte, Kosmetikrohstoffe und Futtermittelzusätze. Die Qualität folgt Eingangs-, Prozess- und Ausgangsprüfung.</p>'
            .'<h2>Normen und Zertifikate</h2>'
            .'<p>Das Unternehmen hat an Diskussionen zu Branchen- und Lebensmittelsicherheitsnormen mitgewirkt. Spezifikationen lassen sich an GMP sowie FCC, USP, BP und EP ausrichten. Öffentliche Hinweise nennen auch ISO, BRC, HALAL, KOSHER und REACH. Zertifikate gelten nur in der jeweils gültigen Fassung.</p>'
            .'<h2>Zeitlinie</h2><ul>'
            .'<li>1979: Werksstart und aminosäurebezogene Produktion.</li>'
            .'<li>2000: Gründung der Gesellschaft.</li>'
            .'<li>2009: Erste Parkphase in Betrieb.</li>'
            .'<li>2015: Werkstatt für raffinierte Qualitäten.</li>'
            .'<li>2019: Vierzig Jahre.</li>'
            .'<li>2022: Smart Factory und nachverfolgbare Kernschritte.</li>'
            .'</ul>';
    }

    private static function aboutBodyJa(): string
    {
        return '<p>東華金龍はデモキャンパスを拠点に、食品添加物と精密化学品を手がけます。公開情報では研究開発、生産、品質体制、確認できる経営数値を示します。</p>'
            .'<p>製品はグリシンとそのキレート、医薬中間体、化粧品原料、飼料添加物を含みます。品質は受入、工程、出荷の検査に沿って進め、ロット資料は合意に応じて提供します。</p>'
            .'<h2>規格と認証</h2>'
            .'<p>業界および食品安全の国家標準に関する議論に参加してきました。仕様は GMP や FCC、USP、BP、EP などの一般的な基準に沿って相談できます。ISO、BRC、HALAL、KOSHER、REACH など顧客がよく確認する項目も公開説明に含めます。証明書は当期の有効文書を正とします。</p>'
            .'<h2>沿革</h2><ul>'
            .'<li>1979年：工場を立ち上げ、アミノ酸関連の生産を開始。</li>'
            .'<li>2000年：会社を設立。</li>'
            .'<li>2009年：園区一期が稼働。</li>'
            .'<li>2015年：精製品工場が完成。</li>'
            .'<li>2019年：創業四十周年。</li>'
            .'<li>2022年：スマート工場を進め、重要工程を追跡可能に。</li>'
            .'</ul>';
    }

    private static function sustainBodyTw(): string
    {
        return '<p>我們把可持續發展寫成可檢查的日常工作：減少排放、穩住質量、節約能源，而不是停留在口號。</p>'
            .'<h2>環保升級</h2><p>持續改造廢水、廢氣與固廢環節，公開項目進展，接受監管與客戶問詢。</p>'
            .'<h2>智能製造</h2><p>關鍵工序逐步接入數據採集與批次追溯，減少口頭交接帶來的偏差。</p>'
            .'<h2>清潔能源</h2><p>評估並推進清潔能源使用，把能耗指標納入工廠運行記錄。</p>';
    }

    private static function sustainBodyEn(): string
    {
        return '<p>We treat sustainability as daily work that can be checked: lower emissions, stable quality and careful energy use.</p>'
            .'<h2>Environmental upgrades</h2><p>Wastewater, air and solid-waste steps are upgraded over time. Progress is published and open to regulators and customers.</p>'
            .'<h2>Smart manufacturing</h2><p>Key steps are moving onto data capture and batch tracing, so fewer details depend on verbal handover.</p>'
            .'<h2>Cleaner energy</h2><p>Cleaner energy use is assessed and advanced, and energy figures stay in plant records.</p>';
    }

    private static function sustainBodyEs(): string
    {
        return '<p>La sostenibilidad es trabajo diario comprobable: menos emisiones, calidad estable y uso cuidadoso de la energía.</p>'
            .'<h2>Mejora ambiental</h2><p>Se actualizan agua, aire y residuos. El avance se publica y queda abierto a autoridades y clientes.</p>'
            .'<h2>Fabricación inteligente</h2><p>Los pasos clave pasan a captura de datos y trazabilidad de lote.</p>'
            .'<h2>Energía limpia</h2><p>Se evalúa y avanza el uso de energía más limpia, con cifras en los registros de planta.</p>';
    }

    private static function sustainBodyFr(): string
    {
        return '<p>Le développement durable est un travail quotidien vérifiable : moins d’émissions, qualité stable et énergie maîtrisée.</p>'
            .'<h2>Mise à niveau environnementale</h2><p>Eau, air et déchets sont améliorés. L’avancement est publié et ouvert aux autorités et aux clients.</p>'
            .'<h2>Fabrication intelligente</h2><p>Les étapes clés passent à la collecte de données et à la traçabilité des lots.</p>'
            .'<h2>Énergie plus propre</h2><p>L’usage d’énergies plus propres est évalué et avancé, avec des chiffres dans les registres d’usine.</p>';
    }

    private static function sustainBodyDe(): string
    {
        return '<p>Nachhaltigkeit ist prüfbare Alltagsarbeit: weniger Emissionen, stabile Qualität und sorgsamer Energieeinsatz.</p>'
            .'<h2>Umweltupgrade</h2><p>Abwasser, Abluft und Feststoffe werden laufend verbessert. Der Fortschritt ist öffentlich und für Behörden und Kunden einsehbar.</p>'
            .'<h2>Smarte Fertigung</h2><p>Kernschritte gehen auf Datenerfassung und Chargenverfolgung über.</p>'
            .'<h2>Sauberere Energie</h2><p>Sauberere Energie wird geprüft und vorangebracht; Kennzahlen bleiben in den Werksunterlagen.</p>';
    }

    private static function sustainBodyJa(): string
    {
        return '<p>持続可能性は確認できる日常業務として扱います。排出を抑え、品質を安定させ、エネルギーを大切に使います。</p>'
            .'<h2>環境改善</h2><p>排水、排ガス、固形廃棄物の工程を継続して見直し、進捗を公開して監督当局と顧客の確認に応じます。</p>'
            .'<h2>スマート製造</h2><p>重要工程をデータ収集とロット追跡へ移し、口頭引き継ぎによるずれを減らします。</p>'
            .'<h2>クリーンエネルギー</h2><p>よりクリーンなエネルギーの利用を評価して進め、エネルギー指標を工場記録に残します。</p>';
    }
}

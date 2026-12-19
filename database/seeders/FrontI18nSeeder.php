<?php

namespace Database\Seeders;

use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsChannel;
use App\Models\Cms\CmsLink;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProfile;
use App\Models\Landing\LandingPage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class FrontI18nSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('cms_pages') || ! Schema::hasColumn('cms_pages', 'i18n')) {
            return;
        }

        $this->seedChannels();
        $this->seedPages();
        $this->seedArticles();
        $this->seedCases();
        $this->seedProfile();
        $this->seedLinks();
        $this->seedLanding();
    }

    private function seedChannels(): void
    {
        if (! Schema::hasTable('cms_channels')) {
            return;
        }

        $map = [
            'home' => $this->titles('首页', '首頁', 'Home', 'Inicio', 'Accueil', 'Startseite', 'ホーム'),
            'about' => $this->titles('关于', '關於', 'About', 'Acerca de', 'À propos', 'Über uns', '概要'),
            'news' => $this->titles('新闻', '新聞', 'News', 'Noticias', 'Actualités', 'News', 'ニュース'),
            'cases' => $this->titles('案例', '案例', 'Cases', 'Casos', 'Réalisations', 'Referenzen', '事例'),
            'contact' => $this->titles('联系', '聯繫', 'Contact', 'Contacto', 'Contact', 'Kontakt', 'お問い合わせ'),
        ];

        foreach ($map as $slug => $i18n) {
            CmsChannel::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedPages(): void
    {
        $pages = [
            'home' => [
                'zh_TW' => [
                    'title' => '把業務講清楚的官網',
                    'excerpt' => '欄目、頁面、新聞、案例和留言都可在後台維護，前台按已發佈內容展示。',
                    'body' => '<p>這是官網演示首頁。你可以在後台「內容」裡改標題、正文和封面，發佈後前台立即可見。</p>',
                    'seo_title' => '官網首頁',
                    'seo_description' => '可後台維護的企業官網演示。',
                ],
                'en' => [
                    'title' => 'A site that explains the business',
                    'excerpt' => 'Channels, pages, news, cases and messages are managed in the admin and shown when published.',
                    'body' => '<p>This is the demo official home. Edit title, body and cover under Content; the front updates after publish.</p>',
                    'seo_title' => 'Official home',
                    'seo_description' => 'A company site demo you can maintain in the admin.',
                ],
                'es' => [
                    'title' => 'Un sitio que explica el negocio',
                    'excerpt' => 'Canales, páginas, noticias, casos y mensajes se gestionan en el admin y se muestran al publicar.',
                    'body' => '<p>Esta es la portada de demostración. Edita título, texto y portada en Contenido; el front se actualiza al publicar.</p>',
                    'seo_title' => 'Inicio oficial',
                    'seo_description' => 'Demo de sitio corporativo mantenible desde el admin.',
                ],
                'fr' => [
                    'title' => 'Un site qui explique l’activité',
                    'excerpt' => 'Rubriques, pages, actualités, réalisations et messages se gèrent dans l’admin et s’affichent une fois publiés.',
                    'body' => '<p>Voici l’accueil de démonstration. Modifiez titre, texte et visuel dans Contenu ; le front se met à jour après publication.</p>',
                    'seo_title' => 'Accueil officiel',
                    'seo_description' => 'Démo de site d’entreprise maintenable dans l’admin.',
                ],
                'de' => [
                    'title' => 'Eine Website, die das Geschäft erklärt',
                    'excerpt' => 'Kanäle, Seiten, News, Referenzen und Nachrichten pflegen Sie im Admin; veröffentlicht erscheint es im Frontend.',
                    'body' => '<p>Dies ist die Demo-Startseite. Titel, Text und Cover unter Inhalt ändern; nach dem Veröffentlichen ist es sofort sichtbar.</p>',
                    'seo_title' => 'Offizielle Startseite',
                    'seo_description' => 'Unternehmensdemo, die im Admin gepflegt wird.',
                ],
                'ja' => [
                    'title' => '事業をはっきり伝える公式サイト',
                    'excerpt' => 'チャンネル、ページ、ニュース、事例、問い合わせは管理画面で更新し、公開したものだけを表示します。',
                    'body' => '<p>公式サイトのデモホームです。管理画面の「コンテンツ」で見出し、本文、カバーを変え、公開するとフロントにすぐ出ます。</p>',
                    'seo_title' => '公式ホーム',
                    'seo_description' => '管理画面で更新できる企業サイトのデモ。',
                ],
            ],
            'about' => [
                'zh_TW' => [
                    'title' => '關於我們',
                    'excerpt' => '一支把內容管理和前台展示放在同一套底座上的團隊。',
                    'body' => '<p>我們提供可開關的官網模組：頁面支援草稿與發佈，新聞和案例可配 SEO，留言進入後台處理。</p>',
                ],
                'en' => [
                    'title' => 'About us',
                    'excerpt' => 'A team that keeps content admin and the public front on the same base.',
                    'body' => '<p>We ship a switchable official module: pages support draft and publish, news and cases take SEO, and messages land in the admin.</p>',
                ],
                'es' => [
                    'title' => 'Sobre nosotros',
                    'excerpt' => 'Un equipo que une la gestión de contenidos y el front en la misma base.',
                    'body' => '<p>Ofrecemos un módulo oficial activable: las páginas admiten borrador y publicación, noticias y casos llevan SEO, y los mensajes llegan al admin.</p>',
                ],
                'fr' => [
                    'title' => 'À propos',
                    'excerpt' => 'Une équipe qui place l’admin de contenu et le front public sur la même base.',
                    'body' => '<p>Nous fournissons un module officiel activable : brouillon et publication, SEO pour actualités et réalisations, messages traités dans l’admin.</p>',
                ],
                'de' => [
                    'title' => 'Über uns',
                    'excerpt' => 'Ein Team, das Inhaltsverwaltung und öffentliches Frontend auf derselben Basis hält.',
                    'body' => '<p>Wir liefern ein schaltbares Website-Modul: Seiten mit Entwurf und Veröffentlichung, SEO für News und Referenzen, Nachrichten im Admin.</p>',
                ],
                'ja' => [
                    'title' => '私たちについて',
                    'excerpt' => 'コンテンツ管理と公開フロントを同じ基盤に載せるチームです。',
                    'body' => '<p>切り替え可能な公式モジュールを提供します。ページは下書きと公開、ニュースと事例は SEO、問い合わせは管理画面で処理します。</p>',
                ],
            ],
            'services' => [
                'zh_TW' => [
                    'title' => '服務說明',
                    'excerpt' => '從需求溝通到上線維護的合作方式。',
                    'body' => '<p>先對齊目標與範圍，再按欄目把頁面、新聞和案例填進後台。上線後日常改內容不必改程式碼。</p>',
                ],
                'en' => [
                    'title' => 'How we work',
                    'excerpt' => 'From scoping to launch and ongoing edits.',
                    'body' => '<p>Align goals and scope first, then fill pages, news and cases by channel. After launch, daily edits stay in the admin.</p>',
                ],
                'es' => [
                    'title' => 'Cómo trabajamos',
                    'excerpt' => 'De la definición al lanzamiento y el mantenimiento.',
                    'body' => '<p>Primero alineamos objetivos y alcance; luego cargamos páginas, noticias y casos por canal. Tras el lanzamiento, el día a día se edita sin código.</p>',
                ],
                'fr' => [
                    'title' => 'Notre façon de travailler',
                    'excerpt' => 'Du cadrage à la mise en ligne et au suivi.',
                    'body' => '<p>On aligne d’abord objectifs et périmètre, puis on remplit pages, actualités et réalisations par rubrique. Après lancement, le quotidien se fait sans code.</p>',
                ],
                'de' => [
                    'title' => 'Zusammenarbeit',
                    'excerpt' => 'Von der Abstimmung bis Launch und Pflege.',
                    'body' => '<p>Zuerst Ziele und Umfang klären, dann Seiten, News und Referenzen je Kanal füllen. Nach dem Launch bleibt die Pflege im Admin.</p>',
                ],
                'ja' => [
                    'title' => 'サービスの進め方',
                    'excerpt' => '要件のすり合わせから公開後の更新まで。',
                    'body' => '<p>まず目標と範囲を揃え、チャンネルごとにページ、ニュース、事例を管理画面へ入れます。公開後の日常更新にコード変更は不要です。</p>',
                ],
            ],
        ];

        foreach ($pages as $slug => $i18n) {
            CmsPage::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedArticles(): void
    {
        $rows = [
            'open-day' => [
                'zh_TW' => ['title' => '春季開放日回顧', 'category' => '公司動態', 'excerpt' => '開放日當天演示了內容發佈與前台同步。', 'body' => '<p>開放日當天演示了內容發佈與前台同步。</p><p>本文為官網演示新聞，可在後台繼續編輯或下架。</p>'],
                'en' => ['title' => 'Spring open day recap', 'category' => 'Company', 'excerpt' => 'The open day showed publishing and the live front updating together.', 'body' => '<p>The open day showed publishing and the live front updating together.</p><p>This is a demo article; edit or unpublish it in the admin.</p>'],
                'es' => ['title' => 'Resumen de la jornada de puertas abiertas', 'category' => 'Empresa', 'excerpt' => 'Ese día se mostró la publicación y la sincronización del front.', 'body' => '<p>Ese día se mostró la publicación y la sincronización del front.</p><p>Es una noticia de demostración; puedes editarla o retirarla.</p>'],
                'fr' => ['title' => 'Retour sur la journée portes ouvertes', 'category' => 'Entreprise', 'excerpt' => 'La journée a montré la publication et la synchro du front.', 'body' => '<p>La journée a montré la publication et la synchro du front.</p><p>Article de démonstration, modifiable ou dépubliable dans l’admin.</p>'],
                'de' => ['title' => 'Rückblick auf den Frühjahrs-Open-Day', 'category' => 'Unternehmen', 'excerpt' => 'Am Open Day zeigten wir Veröffentlichung und die Live-Aktualisierung.', 'body' => '<p>Am Open Day zeigten wir Veröffentlichung und die Live-Aktualisierung.</p><p>Demo-Artikel; im Admin bearbeiten oder zurückziehen.</p>'],
                'ja' => ['title' => '春のオープンデー振り返り', 'category' => '会社動向', 'excerpt' => '当日はコンテンツ公開とフロント同期を実演しました。', 'body' => '<p>当日はコンテンツ公開とフロント同期を実演しました。</p><p>公式サイトのデモ記事です。管理画面で編集や非公開にできます。</p>'],
            ],
            'channels-live' => [
                'zh_TW' => ['title' => '新站點欄目上線', 'category' => '產品更新', 'excerpt' => '導航欄目支援排序與顯隱，前台按配置輸出。', 'body' => '<p>導航欄目支援排序與顯隱，前台按配置輸出。</p><p>本文為官網演示新聞，可在後台繼續編輯或下架。</p>'],
                'en' => ['title' => 'Site channels are live', 'category' => 'Product', 'excerpt' => 'Nav channels support sort and visibility; the front follows that config.', 'body' => '<p>Nav channels support sort and visibility; the front follows that config.</p><p>This is a demo article; edit or unpublish it in the admin.</p>'],
                'es' => ['title' => 'Canales del sitio en marcha', 'category' => 'Producto', 'excerpt' => 'Los canales admiten orden y visibilidad; el front sigue esa configuración.', 'body' => '<p>Los canales admiten orden y visibilidad; el front sigue esa configuración.</p><p>Noticia de demostración.</p>'],
                'fr' => ['title' => 'Les rubriques du site sont en ligne', 'category' => 'Produit', 'excerpt' => 'Les rubriques gèrent ordre et visibilité ; le front suit cette config.', 'body' => '<p>Les rubriques gèrent ordre et visibilité ; le front suit cette config.</p><p>Actualité de démonstration.</p>'],
                'de' => ['title' => 'Website-Kanäle sind live', 'category' => 'Produkt', 'excerpt' => 'Kanäle unterstützen Sortierung und Sichtbarkeit; das Frontend folgt der Konfiguration.', 'body' => '<p>Kanäle unterstützen Sortierung und Sichtbarkeit; das Frontend folgt der Konfiguration.</p><p>Demo-Artikel.</p>'],
                'ja' => ['title' => 'サイトのチャンネルを公開', 'category' => '製品更新', 'excerpt' => 'ナビのチャンネルは並びと表示を切り替えられ、フロントはその設定に従います。', 'body' => '<p>ナビのチャンネルは並びと表示を切り替えられ、フロントはその設定に従います。</p><p>デモ記事です。</p>'],
            ],
            'cases-open' => [
                'zh_TW' => ['title' => '案例庫開始接受投稿', 'category' => '案例', 'excerpt' => '歡迎把已交付專案整理進案例欄目。', 'body' => '<p>歡迎把已交付專案整理進案例欄目。</p><p>本文為官網演示新聞，可在後台繼續編輯或下架。</p>'],
                'en' => ['title' => 'Case library now accepts submissions', 'category' => 'Cases', 'excerpt' => 'Please add delivered projects to the cases channel.', 'body' => '<p>Please add delivered projects to the cases channel.</p><p>This is a demo article.</p>'],
                'es' => ['title' => 'La biblioteca de casos acepta envíos', 'category' => 'Casos', 'excerpt' => 'Puedes añadir proyectos entregados al canal de casos.', 'body' => '<p>Puedes añadir proyectos entregados al canal de casos.</p><p>Noticia de demostración.</p>'],
                'fr' => ['title' => 'La bibliothèque de réalisations accepte les contributions', 'category' => 'Réalisations', 'excerpt' => 'Ajoutez les projets livrés dans la rubrique réalisations.', 'body' => '<p>Ajoutez les projets livrés dans la rubrique réalisations.</p><p>Actualité de démonstration.</p>'],
                'de' => ['title' => 'Referenzbibliothek nimmt Beiträge an', 'category' => 'Referenzen', 'excerpt' => 'Bitte gelieferte Projekte in den Referenzkanal übernehmen.', 'body' => '<p>Bitte gelieferte Projekte in den Referenzkanal übernehmen.</p><p>Demo-Artikel.</p>'],
                'ja' => ['title' => '事例庫が投稿を受け付け開始', 'category' => '事例', 'excerpt' => '納品済み案件を事例チャンネルへまとめてください。', 'body' => '<p>納品済み案件を事例チャンネルへまとめてください。</p><p>デモ記事です。</p>'],
            ],
        ];

        foreach ($rows as $slug => $i18n) {
            CmsArticle::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedCases(): void
    {
        $rows = [
            'cafe-brand' => [
                'zh_TW' => ['title' => '社區咖啡品牌站', 'client' => '鄰里咖啡', 'excerpt' => '把門店故事、菜單亮點和到店指引做成可更新的官網。', 'body' => '<p>把門店故事、菜單亮點和到店指引做成可更新的官網。</p><p>這是演示案例，封面可在後台上傳。</p>'],
                'en' => ['title' => 'Neighborhood coffee brand site', 'client' => 'Neighborhood Coffee', 'excerpt' => 'Store story, menu highlights and visit notes on a site the team can update.', 'body' => '<p>Store story, menu highlights and visit notes on a site the team can update.</p><p>Demo case; cover can be uploaded in the admin.</p>'],
                'es' => ['title' => 'Sitio de marca de café de barrio', 'client' => 'Café del barrio', 'excerpt' => 'Historia del local, menú y cómo llegar en un sitio actualizable.', 'body' => '<p>Historia del local, menú y cómo llegar en un sitio actualizable.</p><p>Caso de demostración.</p>'],
                'fr' => ['title' => 'Site de marque café de quartier', 'client' => 'Café du quartier', 'excerpt' => 'Récit du lieu, temps forts de la carte et accès, sur un site actualisable.', 'body' => '<p>Récit du lieu, temps forts de la carte et accès, sur un site actualisable.</p><p>Réalisation de démonstration.</p>'],
                'de' => ['title' => 'Markensite eines Nachbarschaftscafés', 'client' => 'Nachbarschaftscafé', 'excerpt' => 'Ladengeschichte, Menühöhepunkte und Anfahrt auf einer pflegbaren Site.', 'body' => '<p>Ladengeschichte, Menühöhepunkte und Anfahrt auf einer pflegbaren Site.</p><p>Demo-Referenz.</p>'],
                'ja' => ['title' => '地域カフェのブランドサイト', 'client' => 'ご近所コーヒー', 'excerpt' => '店舗の物語、メニューの見どころ、来店案内を更新できる公式サイトに。', 'body' => '<p>店舗の物語、メニューの見どころ、来店案内を更新できる公式サイトに。</p><p>デモ事例です。カバーは管理画面から上げられます。</p>'],
            ],
            'studio-folio' => [
                'zh_TW' => ['title' => '工作室作品集', 'client' => '北岸工作室', 'excerpt' => '用案例欄目展示專案過程與交付結果。', 'body' => '<p>用案例欄目展示專案過程與交付結果。</p><p>這是演示案例，封面可在後台上傳。</p>'],
                'en' => ['title' => 'Studio portfolio', 'client' => 'North Shore Studio', 'excerpt' => 'The cases channel shows process and delivery.', 'body' => '<p>The cases channel shows process and delivery.</p><p>Demo case.</p>'],
                'es' => ['title' => 'Portafolio de estudio', 'client' => 'Estudio Costa Norte', 'excerpt' => 'El canal de casos muestra proceso y entrega.', 'body' => '<p>El canal de casos muestra proceso y entrega.</p><p>Caso de demostración.</p>'],
                'fr' => ['title' => 'Portfolio de studio', 'client' => 'Studio Rive Nord', 'excerpt' => 'La rubrique réalisations montre le processus et la livraison.', 'body' => '<p>La rubrique réalisations montre le processus et la livraison.</p><p>Réalisation de démonstration.</p>'],
                'de' => ['title' => 'Studio-Portfolio', 'client' => 'Studio Nordufer', 'excerpt' => 'Der Referenzkanal zeigt Prozess und Ergebnis.', 'body' => '<p>Der Referenzkanal zeigt Prozess und Ergebnis.</p><p>Demo-Referenz.</p>'],
                'ja' => ['title' => 'スタジオのポートフォリオ', 'client' => '北岸スタジオ', 'excerpt' => '事例チャンネルで案件の過程と納品結果を見せます。', 'body' => '<p>事例チャンネルで案件の過程と納品結果を見せます。</p><p>デモ事例です。</p>'],
            ],
            'edu-site' => [
                'zh_TW' => ['title' => '培訓機構招生頁', 'client' => '明徑學堂', 'excerpt' => '課程介紹與報名入口分欄維護，減少靜態頁反覆改稿。', 'body' => '<p>課程介紹與報名入口分欄維護，減少靜態頁反覆改稿。</p><p>這是演示案例，封面可在後台上傳。</p>'],
                'en' => ['title' => 'Training enrollment site', 'client' => 'Clear Path Academy', 'excerpt' => 'Course intros and enrollment stay in separate channels, fewer static rewrites.', 'body' => '<p>Course intros and enrollment stay in separate channels, fewer static rewrites.</p><p>Demo case.</p>'],
                'es' => ['title' => 'Sitio de matrícula formativa', 'client' => 'Academia Camino Claro', 'excerpt' => 'Cursos e inscripción se mantienen por canal, menos reescrituras estáticas.', 'body' => '<p>Cursos e inscripción se mantienen por canal, menos reescrituras estáticas.</p><p>Caso de demostración.</p>'],
                'fr' => ['title' => 'Site d’inscription formation', 'client' => 'Académie Voie Claire', 'excerpt' => 'Cours et inscriptions restent dans des rubriques séparées, moins de pages figées.', 'body' => '<p>Cours et inscriptions restent dans des rubriques séparées, moins de pages figées.</p><p>Réalisation de démonstration.</p>'],
                'de' => ['title' => 'Anmeldeseite einer Weiterbildung', 'client' => 'Akademie Klarer Weg', 'excerpt' => 'Kurse und Anmeldung bleiben in eigenen Kanälen, weniger statische Umschriebe.', 'body' => '<p>Kurse und Anmeldung bleiben in eigenen Kanälen, weniger statische Umschriebe.</p><p>Demo-Referenz.</p>'],
                'ja' => ['title' => '研修機関の募集サイト', 'client' => 'クリアパス学院', 'excerpt' => '講座紹介と申込導線をチャンネルで分け、静的ページの書き換えを減らします。', 'body' => '<p>講座紹介と申込導線をチャンネルで分け、静的ページの書き換えを減らします。</p><p>デモ事例です。</p>'],
            ],
        ];

        foreach ($rows as $slug => $i18n) {
            CmsCase::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedProfile(): void
    {
        $profile = CmsProfile::query()->first();
        if (! $profile) {
            return;
        }

        $profile->i18n = [
            'zh_TW' => ['address' => '上海市徐匯區示例路 88 號', 'hours' => '週一至週五 9:00–18:00', 'about_lead' => '我們幫團隊把介紹、案例和線索收進同一套可管理的官網。'],
            'en' => ['address' => '88 Demo Road, Xuhui, Shanghai', 'hours' => 'Mon–Fri 9:00–18:00', 'about_lead' => 'We help teams keep intros, cases and leads on one manageable site.'],
            'es' => ['address' => 'Calle Demo 88, Xuhui, Shanghái', 'hours' => 'Lun–Vie 9:00–18:00', 'about_lead' => 'Ayudamos a reunir presentación, casos y contactos en un sitio gestionable.'],
            'fr' => ['address' => '88 rue Démo, Xuhui, Shanghai', 'hours' => 'Lun–Ven 9:00–18:00', 'about_lead' => 'Nous aidons à réunir présentation, réalisations et contacts sur un site gérable.'],
            'de' => ['address' => 'Demoweg 88, Xuhui, Shanghai', 'hours' => 'Mo–Fr 9:00–18:00', 'about_lead' => 'Wir bündeln Vorstellung, Referenzen und Anfragen auf einer pflegbaren Website.'],
            'ja' => ['address' => '上海市徐匯区デモ路 88 号', 'hours' => '月〜金 9:00–18:00', 'about_lead' => '紹介、事例、リードを一つの管理できる公式サイトにまとめます。'],
        ];
        $profile->save();
    }

    private function seedLinks(): void
    {
        $map = [
            '合作伙伴示例' => $this->titles('合作伙伴示例', '合作夥伴示例', 'Partner example', 'Ejemplo de socio', 'Exemple de partenaire', 'Partnerbeispiel', 'パートナー見本'),
            '行业资讯示例' => $this->titles('行业资讯示例', '行業資訊示例', 'Industry news example', 'Ejemplo de noticias', 'Exemple d’actus secteur', 'Branchennews-Beispiel', '業界ニュース見本'),
        ];

        foreach ($map as $title => $i18n) {
            CmsLink::query()->where('title', $title)->update(['i18n' => $i18n]);
        }
    }

    private function seedLanding(): void
    {
        if (! Schema::hasTable('landing_pages') || ! Schema::hasColumn('landing_pages', 'i18n')) {
            return;
        }

        $pages = [
            'trial' => $this->landingI18n(
                ['产品试用落地页', '產品試用到達頁', 'Product trial landing', 'Landing de prueba', 'Landing d’essai produit', 'Produkt-Test-Landing', '製品トライアル到達ページ'],
                [
                    'zh_TW' => $this->landingBlocks('產品試用', '留下需求，我們安排一次演示', '填寫表單後線索進入後台，銷售可標記已處理。', '申請試用', '了解方案', '為什麼現在試用', [
                        ['開通快', '提交後一個工作日內聯繫。'],
                        ['場景清', '按你的業務流程演示，而不是念功能清單。'],
                        ['可退出', '試用結束前隨時停止，不捆綁年框。'],
                    ], '留下聯繫方式', '申請試用'),
                    'en' => $this->landingBlocks('Product trial', 'Leave a request and we will schedule a demo', 'The form stores a lead in the admin; sales can mark it done.', 'Request trial', 'See the offer', 'Why try now', [
                        ['Fast setup', 'We reply within one business day.'],
                        ['Clear scenario', 'We demo your workflow, not a feature list.'],
                        ['Easy exit', 'Stop before the trial ends; no annual lock-in.'],
                    ], 'Leave your details', 'Request trial'),
                    'es' => $this->landingBlocks('Prueba de producto', 'Deja tu necesidad y agendamos una demo', 'El formulario guarda el contacto en el admin; ventas puede marcarlo.', 'Pedir prueba', 'Ver la oferta', 'Por qué probar ahora', [
                        ['Alta rápida', 'Respondemos en un día hábil.'],
                        ['Escenario claro', 'Demostramos tu flujo, no una lista de funciones.'],
                        ['Salida fácil', 'Puedes parar antes de acabar; sin contrato anual.'],
                    ], 'Deja tus datos', 'Pedir prueba'),
                    'fr' => $this->landingBlocks('Essai produit', 'Laissez votre besoin, nous planifions une démo', 'Le formulaire enregistre le contact dans l’admin ; les ventes peuvent le marquer.', 'Demander un essai', 'Voir l’offre', 'Pourquoi essayer maintenant', [
                        ['Mise en route rapide', 'Réponse sous un jour ouvré.'],
                        ['Scénario clair', 'Nous montrons votre flux, pas une liste de fonctions.'],
                        ['Sortie simple', 'Arrêt possible avant la fin ; pas d’engagement annuel.'],
                    ], 'Laissez vos coordonnées', 'Demander un essai'),
                    'de' => $this->landingBlocks('Produkttest', 'Anliegen hinterlassen, wir planen eine Demo', 'Das Formular speichert den Lead im Admin; der Vertrieb kann ihn erledigen.', 'Test anfragen', 'Angebot ansehen', 'Warum jetzt testen', [
                        ['Schneller Start', 'Antwort innerhalb eines Werktags.'],
                        ['Klares Szenario', 'Wir zeigen Ihren Ablauf, keine Funktionsliste.'],
                        ['Einfacher Ausstieg', 'Vor Testende stoppen; keine Jahresbindung.'],
                    ], 'Kontaktdaten hinterlassen', 'Test anfragen'),
                    'ja' => $this->landingBlocks('製品トライアル', '要件を残してください。デモを手配します', 'フォーム送信後、リードは管理画面へ入り、営業が処理済みにできます。', 'トライアル申請', 'プランを見る', '今試す理由', [
                        ['すぐ開始', '提出後、1 営業日以内に連絡します。'],
                        ['場面が明確', '機能一覧ではなく、あなたの業務の流れで実演します。'],
                        ['途中終了可', '試用終了前にいつでも止められ、年契約は不要です。'],
                    ], '連絡先を残す', 'トライアル申請'),
                ]
            ),
            'event' => $this->landingI18n(
                ['活动报名落地页', '活動報名到達頁', 'Event signup landing', 'Landing de inscripción', 'Landing d’inscription', 'Event-Anmeldung', 'イベント申込ページ'],
                [
                    'zh_TW' => $this->landingBlocks('線下分享', '預留下一場的席位', '名額有限，提交報名後我們簡訊確認。', '立即報名', '查看議程', '你將聽到', [
                        ['實踐復盤', '從選題到上線的真實節奏。'],
                        ['現場問答', '把卡點攤開講。'],
                        ['資料包', '會後發送講義與清單。'],
                    ], '留下聯繫方式', '立即報名'),
                    'en' => $this->landingBlocks('In-person talk', 'Hold a seat for the next session', 'Seats are limited; we confirm by SMS after you register.', 'Register now', 'See agenda', 'What you will hear', [
                        ['Practice recap', 'The real pace from topic to launch.'],
                        ['Live Q&A', 'We unpack the sticking points.'],
                        ['Handout pack', 'Slides and a checklist after the session.'],
                    ], 'Leave your details', 'Register now'),
                    'es' => $this->landingBlocks('Charla presencial', 'Reserva plaza para la próxima sesión', 'Plazas limitadas; confirmamos por SMS tras inscribirte.', 'Inscribirme', 'Ver agenda', 'Qué vas a escuchar', [
                        ['Repaso práctico', 'El ritmo real del tema al lanzamiento.'],
                        ['Preguntas en vivo', 'Abrimos los puntos que atascan.'],
                        ['Material', 'Notas y lista después de la sesión.'],
                    ], 'Deja tus datos', 'Inscribirme'),
                    'fr' => $this->landingBlocks('Rencontre en présentiel', 'Réservez une place pour la prochaine session', 'Places limitées ; confirmation par SMS après inscription.', 'S’inscrire', 'Voir l’agenda', 'Ce que vous entendrez', [
                        ['Retour d’expérience', 'Le rythme réel, du sujet à la mise en ligne.'],
                        ['Questions en salle', 'On ouvre les points bloquants.'],
                        ['Dossier', 'Supports et liste après la session.'],
                    ], 'Laissez vos coordonnées', 'S’inscrire'),
                    'de' => $this->landingBlocks('Präsenztermin', 'Platz für die nächste Runde sichern', 'Begrenzte Plätze; nach der Anmeldung bestätigen wir per SMS.', 'Jetzt anmelden', 'Agenda ansehen', 'Das hören Sie', [
                        ['Praxisrückblick', 'Das echte Tempo vom Thema bis zum Launch.'],
                        ['Fragen vor Ort', 'Wir legen die Stolpersteine offen.'],
                        ['Unterlagen', 'Folien und Checkliste nach dem Termin.'],
                    ], 'Kontaktdaten hinterlassen', 'Jetzt anmelden'),
                    'ja' => $this->landingBlocks('対面シェア', '次回の席を押さえる', '定員があります。申込後に SMS で確認します。', '今すぐ申し込む', '日程を見る', '聞けること', [
                        ['実践の振り返り', '題材選定から公開までの実際のペース。'],
                        ['会場 Q&A', 'つまずきをその場で開きます。'],
                        ['資料パック', '終了後に講義資料とチェックリストを送ります。'],
                    ], '連絡先を残す', '今すぐ申し込む'),
                ]
            ),
            'visit' => $this->landingI18n(
                ['到店预约落地页', '到店預約到達頁', 'Visit booking landing', 'Landing de reserva', 'Landing de réservation', 'Besuchsreservierung', '来店予約ページ'],
                [
                    'zh_TW' => $this->landingBlocks('到店預約', '先留位，到店少排隊', '告訴我們人數與時段，店員會回電確認。', '提交預約', '看地址', '預約須知', [
                        ['午市', '工作日 11:30–13:30。'],
                        ['晚市', '建議提前一天。'],
                        ['包間', '週末請盡早提交。'],
                    ], '留下聯繫方式', '提交預約'),
                    'en' => $this->landingBlocks('Visit booking', 'Hold a table, skip the wait', 'Tell us party size and time; staff will call to confirm.', 'Send booking', 'See address', 'Booking notes', [
                        ['Lunch', 'Weekdays 11:30–13:30.'],
                        ['Dinner', 'Book a day ahead if you can.'],
                        ['Private room', 'Weekends fill early.'],
                    ], 'Leave your details', 'Send booking'),
                    'es' => $this->landingBlocks('Reserva de visita', 'Reserva mesa y evita la cola', 'Indica personas y horario; el local llamará para confirmar.', 'Enviar reserva', 'Ver dirección', 'Notas de reserva', [
                        ['Comida', 'Laborables 11:30–13:30.'],
                        ['Cena', 'Mejor con un día de antelación.'],
                        ['Sala privada', 'Los fines de semana, cuanto antes.'],
                    ], 'Deja tus datos', 'Enviar reserva'),
                    'fr' => $this->landingBlocks('Réservation', 'Gardez une table, moins d’attente', 'Indiquez le nombre et le créneau ; l’équipe rappelle pour confirmer.', 'Envoyer la réservation', 'Voir l’adresse', 'À savoir', [
                        ['Déjeuner', 'En semaine 11:30–13:30.'],
                        ['Dîner', 'Idéalement la veille.'],
                        ['Salon privé', 'Le week-end, réservez tôt.'],
                    ], 'Laissez vos coordonnées', 'Envoyer la réservation'),
                    'de' => $this->landingBlocks('Besuchsreservierung', 'Tisch sichern, weniger warten', 'Personenzahl und Zeit nennen; das Team ruft zur Bestätigung an.', 'Reservierung senden', 'Adresse ansehen', 'Hinweise', [
                        ['Mittag', 'Werktags 11:30–13:30.'],
                        ['Abend', 'Bitte einen Tag vorher.'],
                        ['Separee', 'Am Wochenende früh anfragen.'],
                    ], 'Kontaktdaten hinterlassen', 'Reservierung senden'),
                    'ja' => $this->landingBlocks('来店予約', '先に席を取り、待ち時間を減らす', '人数と時間帯を教えてください。スタッフが電話で確認します。', '予約を送る', '住所を見る', '予約の注意', [
                        ['ランチ', '平日 11:30–13:30。'],
                        ['ディナー', 'できれば前日までに。'],
                        ['個室', '週末は早めに。'],
                    ], '連絡先を残す', '予約を送る'),
                ]
            ),
        ];

        foreach ($pages as $slug => $i18n) {
            LandingPage::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    /**
     * @param  list<string>  $titles
     * @return array<string, array{title: string}>
     */
    private function titles(string $zh, string $tw, string $en, string $es, string $fr, string $de, string $ja): array
    {
        return [
            'zh_CN' => ['title' => $zh],
            'zh_TW' => ['title' => $tw],
            'en' => ['title' => $en],
            'es' => ['title' => $es],
            'fr' => ['title' => $fr],
            'de' => ['title' => $de],
            'ja' => ['title' => $ja],
        ];
    }

    /**
     * @param  list<string>  $titles
     * @param  array<string, array<string, mixed>>  $locales
     * @return array<string, array<string, mixed>>
     */
    private function landingI18n(array $titles, array $locales): array
    {
        $codes = ['zh_CN', 'zh_TW', 'en', 'es', 'fr', 'de', 'ja'];
        $out = [];
        foreach ($codes as $i => $code) {
            $row = $locales[$code] ?? [];
            $row['title'] = $titles[$i];
            $row['seo_title'] = $titles[$i];
            $hero = is_array($row['blocks']['hero'] ?? null) ? $row['blocks']['hero'] : [];
            $row['seo_description'] = (string) ($hero['lead'] ?? '');
            $out[$code] = $row;
        }

        return $out;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $features
     * @return array<string, mixed>
     */
    private function landingBlocks(
        string $kicker,
        string $headline,
        string $lead,
        string $ctaPrimary,
        string $ctaSecondary,
        string $featuresTitle,
        array $features,
        string $formTitle,
        string $button,
    ): array {
        $items = [];
        foreach ($features as [$title, $text]) {
            $items[] = ['title' => $title, 'text' => $text];
        }

        return [
            'blocks' => [
                'hero' => [
                    'kicker' => $kicker,
                    'headline' => $headline,
                    'lead' => $lead,
                    'cta_primary' => $ctaPrimary,
                    'cta_secondary' => $ctaSecondary,
                ],
                'features_title' => $featuresTitle,
                'features' => $items,
                'form' => ['enabled' => true, 'title' => $formTitle],
                'cta' => ['band' => $headline, 'button' => $button],
            ],
        ];
    }
}

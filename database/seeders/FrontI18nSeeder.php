<?php

namespace Database\Seeders;

use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsChannel;
use App\Models\Cms\CmsLink;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsProductCategory;
use App\Models\Cms\CmsProfile;
use App\Models\Landing\LandingPage;
use App\Support\OfficialCatalog;
use App\Support\OfficialCatalogI18n;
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
        $this->seedProductCategories();
        $this->seedProducts();
        $this->seedProfile();
        $this->seedLinks();
        $this->seedLanding();
    }

    private function seedChannels(): void
    {
        if (! Schema::hasTable('cms_channels')) {
            return;
        }

        foreach (OfficialCatalog::channelI18n() as $slug => $i18n) {
            CmsChannel::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedPages(): void
    {
        foreach (OfficialCatalogI18n::pages() as $slug => $i18n) {
            CmsPage::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedArticles(): void
    {
        foreach (OfficialCatalogI18n::articles() as $slug => $i18n) {
            CmsArticle::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedCases(): void
    {
        foreach (OfficialCatalogI18n::cases() as $slug => $i18n) {
            CmsCase::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedProductCategories(): void
    {
        if (! Schema::hasTable('cms_product_categories') || ! Schema::hasColumn('cms_product_categories', 'i18n')) {
            return;
        }

        foreach (OfficialCatalogI18n::categories() as $slug => $i18n) {
            CmsProductCategory::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedProducts(): void
    {
        if (! Schema::hasTable('cms_products') || ! Schema::hasColumn('cms_products', 'i18n')) {
            return;
        }

        foreach (OfficialCatalogI18n::products() as $slug => $i18n) {
            CmsProduct::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedProfile(): void
    {
        $profile = CmsProfile::query()->first();
        if (! $profile) {
            return;
        }

        $profile->i18n = OfficialCatalogI18n::profile();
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

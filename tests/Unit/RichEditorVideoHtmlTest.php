<?php

namespace Tests\Unit;

use Filament\Forms\Components\RichEditor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Jalen\FilamentTheme\Forms\Components\JalenRichEditor;
use Jalen\FilamentTheme\RichContent\VideoBlock;
use Jalen\FilamentTheme\Support\HtmlSanitizer;
use Jalen\FilamentTheme\Support\Image\FileLogic;
use Jalen\FilamentTheme\Support\RichEditorVideos;
use RuntimeException;
use Tests\TestCase;

class RichEditorVideoHtmlTest extends TestCase
{
    public function test_rich_editor_resolves_to_jalen_rich_editor(): void
    {
        $editor = RichEditor::make('body');

        $this->assertInstanceOf(JalenRichEditor::class, $editor);
    }

    public function test_custom_block_expands_to_video_and_survives_sanitizer(): void
    {
        $config = htmlspecialchars((string) json_encode([
            'src' => 'editor-video/20261229/demo.mp4',
            'caption' => 'QC clip',
        ], JSON_UNESCAPED_SLASHES), ENT_QUOTES);
        $html = '<p>Intro</p><div data-type="customBlock" data-id="video" data-config="'.$config.'"></div>';

        $clean = HtmlSanitizer::clean($html);

        $this->assertStringContainsString('<video', $clean);
        $this->assertStringContainsString('src="/storage/editor-video/20261229/demo.mp4"', $clean);
        $this->assertStringContainsString('controls="controls"', $clean);
        $this->assertStringContainsString('playsinline="playsinline"', $clean);
        $this->assertStringContainsString('preload="metadata"', $clean);
        $this->assertStringContainsString('QC clip', $clean);
        $this->assertStringNotContainsString('customBlock', $clean);
        $this->assertStringNotContainsString('<script', $clean);
    }

    public function test_other_custom_blocks_are_preserved_during_video_expansion(): void
    {
        $otherConfig = htmlspecialchars((string) json_encode(['title' => 'Hero'], JSON_UNESCAPED_SLASHES), ENT_QUOTES);
        $html = '<p>Before</p><div data-type="customBlock" data-id="hero" data-config="'.$otherConfig.'"></div>';

        $expanded = RichEditorVideos::expandCustomBlocks($html);

        $this->assertSame($html, $expanded);
    }

    public function test_invalid_video_custom_block_config_is_removed_safely(): void
    {
        $html = '<p>Keep</p><div data-type="customBlock" data-id="video" data-config="{broken"></div>';

        $expanded = RichEditorVideos::expandCustomBlocks($html);

        $this->assertStringContainsString('<p>Keep</p>', $expanded);
        $this->assertStringNotContainsString('customBlock', $expanded);
        $this->assertStringNotContainsString('<video', $expanded);
    }

    public function test_dangerous_external_and_traversal_video_src_are_removed(): void
    {
        config(['app.url' => 'https://example.test']);

        $html = implode('', [
            '<p>x</p>',
            '<video src="javascript:alert(1)"></video>',
            '<video src="vbscript:msgbox(1)"></video>',
            '<video src="data:video/mp4;base64,AAAA"></video>',
            '<video src="//evil.example/storage/a.mp4"></video>',
            '<video src="https://evil.example/uploads/a.mp4"></video>',
            '<video src="/uploads/../secret/a.mp4"></video>',
            '<video src="/storage/..%2fsecret/a.mp4"></video>',
            '<video src="/storage/editor-video/shell.php"></video>',
        ]);

        $clean = HtmlSanitizer::clean($html);

        $this->assertStringNotContainsString('<video', $clean);
        $this->assertStringContainsString('<p>x</p>', $clean);
    }

    public function test_same_origin_absolute_video_url_is_normalized_to_relative_path(): void
    {
        config(['app.url' => 'https://example.test']);

        $normalized = RichEditorVideos::normalizePublicSrc('https://example.test/storage/editor-video/20261229/demo.mp4?v=1');

        $this->assertSame('/storage/editor-video/20261229/demo.mp4', $normalized);
        $this->assertNull(RichEditorVideos::normalizePublicSrc('https://evil.example/storage/editor-video/20261229/demo.mp4'));
    }

    public function test_poster_attribute_allows_local_path_and_strips_external_or_script(): void
    {
        config(['app.url' => 'https://example.test']);

        $safe = HtmlSanitizer::clean(
            '<video src="/storage/editor-video/demo.mp4" poster="/storage/editor-video/poster.jpg"></video>'
        );
        $this->assertStringContainsString('poster="/storage/editor-video/poster.jpg"', $safe);

        $unsafeExternal = HtmlSanitizer::clean(
            '<video src="/storage/editor-video/demo.mp4" poster="https://evil.example/p.jpg"></video>'
        );
        $this->assertStringNotContainsString('poster=', $unsafeExternal);

        $unsafeScript = HtmlSanitizer::clean(
            '<video src="/storage/editor-video/demo.mp4" poster="javascript:alert(1)"></video>'
        );
        $this->assertStringNotContainsString('poster=', $unsafeScript);
    }

    public function test_stored_video_html_restores_editor_block_for_both_figure_classes(): void
    {
        foreach (['jalen-rich-video', 'ft-rich-video'] as $class) {
            $prefix = $class === 'ft-rich-video' ? '/uploads/' : '/storage/';
            $stored = HtmlSanitizer::clean(
                '<figure class="'.$class.'"><video src="'.$prefix.'editor-video/20261229/demo.mp4" controls></video><figcaption>QC clip</figcaption></figure>'
            );

            $editor = RichEditorVideos::toEditorHtml($stored);

            $this->assertStringContainsString('data-type="customBlock"', $editor);
            $this->assertStringContainsString('data-id="video"', $editor);
            $this->assertStringContainsString('editor-video/20261229/demo.mp4', $editor);
            $this->assertStringContainsString('QC clip', $editor);
        }
    }

    public function test_round_trip_between_video_block_and_editor_html_on_public_disk(): void
    {
        config([
            'security.rich_video.disk' => 'public',
            'security.rich_video.directory' => 'editor-video',
        ]);

        $stored = 'editor-video/20261229/sample.mp4';
        $html = VideoBlock::toHtml(['src' => $stored, 'caption' => 'Demo clip'], []);
        $this->assertNotNull($html);

        $clean = HtmlSanitizer::clean($html);
        $this->assertStringContainsString('src="/storage/editor-video/20261229/sample.mp4"', $clean);

        $editorHtml = RichEditorVideos::toEditorHtml($clean);
        $this->assertStringContainsString('"src":"editor-video/20261229/sample.mp4"', $editorHtml);
        $this->assertStringContainsString('"caption":"Demo clip"', $editorHtml);
    }

    public function test_figure_with_extra_content_only_replaces_video_node(): void
    {
        $html = '<figure class="jalen-rich-video"><p>Keep me</p><video src="/storage/editor-video/demo.mp4"></video></figure>';

        $editor = RichEditorVideos::toEditorHtml($html);

        $this->assertStringContainsString('<p>Keep me</p>', $editor);
        $this->assertStringContainsString('data-type="customBlock"', $editor);
        $this->assertStringNotContainsString('<video', $editor);
    }

    public function test_to_editor_html_ignores_external_video(): void
    {
        $html = '<p>Text</p><video src="https://evil.example/storage/a.mp4"></video>';

        $this->assertSame($html, RichEditorVideos::toEditorHtml($html));
    }

    public function test_file_logic_rejects_traversal_and_fake_video_and_stores_valid_mp4(): void
    {
        Storage::fake('public');
        $logic = app(FileLogic::class);

        $fake = UploadedFile::fake()->createWithContent('evil.mp4', '<?php echo "hi";');

        try {
            $logic->storeAdminVideoAt($fake, '../outside/evil.mp4', 'public');
            $this->fail('Expected RuntimeException for traversal path.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Invalid video upload path', $e->getMessage());
        }

        try {
            $logic->storeAdminVideoAt($fake, 'editor-video/evil.mp4', 'public');
            $this->fail('Expected RuntimeException for spoofed video.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Unsupported video type', $e->getMessage());
        }

        // Minimal MP4 ftyp header so finfo detects video/mp4
        $mp4Header = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";
        $valid = UploadedFile::fake()->createWithContent('clip.unknown', $mp4Header);
        $saved = $logic->storeAdminVideoAt($valid, 'editor-video/20261229/clip.unknown', 'public');

        $this->assertSame('editor-video/20261229/clip.mp4', $saved);
        Storage::disk('public')->assertExists($saved);
    }
}

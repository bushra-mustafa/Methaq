<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domains\Events\DTOs\CreateEventData;
use App\Domains\Events\Enums\EventCategory;
use App\Domains\Events\Services\EventSubdomainGenerator;
use App\Domains\Events\Services\SubdomainSlug;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventSubdomainGeneratorTest extends TestCase
{
    private const LABEL_PATTERN = '/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/';

    /**
     * Titles and the transliteration produced by Str::slug before the map was frozen.
     *
     * @return array<string, array{string, string}>
     */
    public static function frozenTitles(): array
    {
        return [
            'arabic wedding' => ['حفل زفاف سارة وعلي 2027', 'hfl-zfaf-sar-oaaly-2027'],
            'arabic with latin names' => ['عقد قران Ali & Sara — 2027!', 'aakd-kran-ali-sara-2027'],
            'non-breaking space' => ["Ali\u{00A0}Sara", 'ali-sara'],
            'underscore and at sign' => ['Sara_Ali@home', 'sara-ali-at-home'],
            'latin accents' => ['Café Crème Ünïcödé', 'cafe-creme-unicode'],
            'turkish letters' => ['ÇĞİÖŞÜ çğıöşü', 'cgiosu-cgiosu'],
            'arabic-indic digits' => ['شاي الصباح ٢٠٢٧', 'shay-alsbah-2027'],
            'arabic with tatweel and diacritics' => ['جَلسة ٱلمساء ـ ختام', 'gls-lmsaaa-khtam'],
            'teh marbuta is dropped' => ['مدرسة النور الخاصة', 'mdrs-alnor-alkhas'],
            'apostrophe is dropped' => ["Ahmed's Party 2027", 'ahmeds-party-2027'],
            'punctuation separates words' => ['تخرج كلية الطب، دفعة 2027', 'tkhrg-kly-altb-dfaa-2027'],
            'ain and kha' => ['خطوبة ياسمين وأحمد', 'khtob-yasmyn-oahmd'],
            'dotted latin letters are dropped as before' => ['Ḥ ḥ Ṣ', 's'],
        ];
    }

    #[DataProvider('frozenTitles')]
    public function test_the_frozen_transliteration_matches_the_previous_output(string $title, string $expected): void
    {
        $this->assertSame($expected, SubdomainSlug::fromTitle($title));
    }

    public function test_every_label_has_a_random_four_character_suffix_and_a_valid_shape(): void
    {
        $generator = new EventSubdomainGenerator;
        $label = $generator->generate($this->data('Ahmed Party'), EventCategory::Wedding, 0);

        $this->assertMatchesRegularExpression('/^ahmed-party-2027-[a-z0-9]{4}$/', $label);
        $this->assertMatchesRegularExpression(self::LABEL_PATTERN, $label);
    }

    public function test_reserved_and_long_names_produce_safe_subdomains(): void
    {
        $generator = new EventSubdomainGenerator;
        $reserved = $this->data('www');
        $long = $this->data(str_repeat('Very Long Wedding Title ', 20));

        $this->assertMatchesRegularExpression('/^event-www-2027-[a-z0-9]{4}$/', $generator->generate($reserved, EventCategory::Wedding, 0));

        $longSlug = $generator->generate($long, EventCategory::Wedding, 1);
        $this->assertLessThanOrEqual(63, strlen($longSlug));
        $this->assertMatchesRegularExpression('/^very-long-wedding-title-very-long-[a-z0-9-]*-2027-[a-z0-9]{4}$/', $longSlug);
        $this->assertMatchesRegularExpression(self::LABEL_PATTERN, $longSlug);
    }

    public function test_a_two_hundred_character_arabic_title_stays_within_the_label_limit_on_every_attempt(): void
    {
        $generator = new EventSubdomainGenerator;
        $title = str_repeat('حفل زفاف سارة وعلي ', 20);

        foreach ([0, 1, 2, 3] as $attempt) {
            $label = $generator->generate($this->data($title), EventCategory::Wedding, $attempt);

            $this->assertLessThanOrEqual(63, strlen($label));
            $this->assertMatchesRegularExpression(self::LABEL_PATTERN, $label);
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+-2027-[a-z0-9]{4}$/', $label);
        }
    }

    public function test_the_brand_word_is_kept_for_administrators_and_removed_from_customer_addresses(): void
    {
        $generator = new EventSubdomainGenerator;
        $brandTitle = $this->data('Methaq Wedding');

        $this->assertMatchesRegularExpression('/^wedding-2027-[a-z0-9]{4}$/', $generator->generate($brandTitle, EventCategory::Wedding, 0));
        $this->assertMatchesRegularExpression('/^methaq-wedding-2027-[a-z0-9]{4}$/', $generator->generate($brandTitle, EventCategory::Wedding, 0, administrator: true));
        $this->assertMatchesRegularExpression('/^wedding-2027-[a-z0-9]{4}$/', $generator->generate($this->data('Methaq'), EventCategory::Wedding, 0));
        $this->assertMatchesRegularExpression('/^methaq-2027-[a-z0-9]{4}$/', $generator->generate($this->data('Methaq'), EventCategory::Wedding, 0, administrator: true));
    }

    private function data(string $title): CreateEventData
    {
        return new CreateEventData(
            title: $title,
            category: EventCategory::Wedding,
            templateId: null,
            eventDate: CarbonImmutable::parse('2027-08-20 18:00:00', 'Africa/Tripoli'),
            timezone: 'Africa/Tripoli',
        );
    }
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/../local/php_interface/classes/Support/ArrayPaginator.php';
require_once __DIR__ . '/../local/php_interface/classes/Support/CharsetConverter.php';
require_once __DIR__ . '/../local/php_interface/classes/Support/EmailValidator.php';
require_once __DIR__ . '/../local/php_interface/classes/Support/FlashMessageBag.php';
require_once __DIR__ . '/../local/php_interface/classes/Support/HtmlEscaper.php';
require_once __DIR__ . '/../local/php_interface/classes/Support/JsonEncoder.php';
require_once __DIR__ . '/../local/php_interface/classes/Support/PasswordGenerator.php';
require_once __DIR__ . '/../local/php_interface/classes/Support/RussianPluralizer.php';
require_once __DIR__ . '/../local/php_interface/classes/Support/TextPreview.php';
require_once __DIR__ . '/../local/php_interface/classes/Support/UrlGenerator.php';

use Project\Support\ArrayPaginator;
use Project\Support\CharsetConverter;
use Project\Support\EmailValidator;
use Project\Support\FlashMessageBag;
use Project\Support\HtmlEscaper;
use Project\Support\JsonEncoder;
use Project\Support\PasswordGenerator;
use Project\Support\RussianPluralizer;
use Project\Support\TextPreview;
use Project\Support\UrlGenerator;

function supportUtilitiesExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function supportUtilitiesExpectException(callable $callback, string $message): void
{
    try {
        $callback();
    } catch (InvalidArgumentException) {
        return;
    }

    throw new RuntimeException($message);
}

// Email validation: trim accepted input, reject empty and malformed addresses.
$emailValidator = new EmailValidator();
supportUtilitiesExpect($emailValidator->isValid(' user@example.com '), 'A valid email with surrounding whitespace should be accepted.');
supportUtilitiesExpect(!$emailValidator->isValid(''), 'An empty email should be rejected.');
supportUtilitiesExpect(!$emailValidator->isValid('not-an-email'), 'A malformed email should be rejected.');

// HTML output encoding must neutralize markup and quoted attribute values.
$escaper = new HtmlEscaper();
supportUtilitiesExpect(
    $escaper->escape('<script>alert("x")</script>') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
    'HTML markup and quotes must be escaped.'
);

// JSON encoding preserves Unicode and reports invalid UTF-8 using PHP's native false result.
$json = JsonEncoder::encode(['текст' => 'Привет'], JSON_UNESCAPED_UNICODE);
supportUtilitiesExpect($json === '{"текст":"Привет"}', 'JSON encoding should preserve Unicode when requested.');
supportUtilitiesExpect(JsonEncoder::encode("\xB1\x31") === false, 'Invalid UTF-8 should fail JSON encoding without being silently changed.');

// Russian plural forms cover singular, paucal, plural and the 11–14 exception.
$forms = ['товар', 'товара', 'товаров'];
supportUtilitiesExpect(RussianPluralizer::word(1, $forms) === 'товар', '1 should use the singular form.');
supportUtilitiesExpect(RussianPluralizer::word(2, $forms) === 'товара', '2 should use the paucal form.');
supportUtilitiesExpect(RussianPluralizer::word(5, $forms) === 'товаров', '5 should use the plural form.');
supportUtilitiesExpect(RussianPluralizer::word(11, $forms) === 'товаров', '11 should use the plural form.');
supportUtilitiesExpect(RussianPluralizer::word(21, $forms) === 'товар', '21 should use the singular form.');
supportUtilitiesExpect(RussianPluralizer::word(24, $forms) === 'товара', '24 should use the paucal form.');
supportUtilitiesExpect(RussianPluralizer::word(0, $forms) === 'товаров', '0 should use the plural form.');
supportUtilitiesExpect(RussianPluralizer::word('invalid', $forms) === false, 'A non-numeric value should be rejected.');

// Text preview removes non-content blocks, decodes entities and truncates by word boundary.
$preview = new TextPreview();
supportUtilitiesExpect(
    $preview->create('<p>Первое &amp; второе</p><script>alert(1)</script><p>третье</p>') === 'Первое & второе третье',
    'Text preview should remove script content, decode entities and preserve block separation.'
);
supportUtilitiesExpect(
    $preview->create('Первое слово второе слово третье', 15) === 'Первое слово…',
    'Long previews should stop at a word boundary and append an ellipsis.'
);
supportUtilitiesExpect($preview->create('<style>.hidden{display:none}</style>') === '', 'Style-only input should produce an empty preview.');
supportUtilitiesExpectException(
    static fn () => $preview->create('text', 0),
    'A zero preview length should be rejected.'
);

// Password generation must honor length and the supplied alphabet.
$password = PasswordGenerator::generate(64, 'abc123');
supportUtilitiesExpect(strlen($password) === 64, 'Generated password should have the requested length.');
supportUtilitiesExpect(strspn($password, 'abc123') === 64, 'Generated password should contain only characters from the supplied alphabet.');
supportUtilitiesExpect(PasswordGenerator::generate(0, 'abc') === '', 'A non-positive password length should return an empty string.');
supportUtilitiesExpectException(
    static fn () => PasswordGenerator::generate(8, ''),
    'An empty password alphabet should be rejected.'
);

// Absolute URLs must be based on explicit trusted configuration, not external request input.
$urlGenerator = new UrlGenerator('https://example.com/base/');
supportUtilitiesExpect($urlGenerator->getBaseUrl() === 'https://example.com/base', 'Base URL should be normalized.');
supportUtilitiesExpect($urlGenerator->absolute('/catalog/item') === 'https://example.com/base/catalog/item', 'Relative paths should be joined to the configured base URL.');
supportUtilitiesExpectException(
    static fn () => $urlGenerator->absolute('https://evil.example/path'),
    'Absolute external URLs should be rejected.'
);
supportUtilitiesExpectException(
    static fn () => $urlGenerator->absolute('//evil.example/path'),
    'Protocol-relative external URLs should be rejected.'
);
supportUtilitiesExpectException(
    static fn () => new UrlGenerator('javascript:alert(1)'),
    'Non-HTTP schemes should be rejected as a base URL.'
);

// Flash messages are stored by reference and pulled exactly once.
$session = [];
$messages = new FlashMessageBag($session, 'notices');
$messages->add('Сохранено');
$messages->add('Обновлено');
supportUtilitiesExpect($messages->all() === ['Сохранено', 'Обновлено'], 'Flash messages should be returned in insertion order.');
supportUtilitiesExpect($session['notices'] === ['Сохранено', 'Обновлено'], 'Flash messages should be written to the referenced storage.');
supportUtilitiesExpect($messages->pull() === ['Сохранено', 'Обновлено'], 'Pull should return all pending messages.');
supportUtilitiesExpect($messages->all() === [], 'Pull should clear messages from storage.');
supportUtilitiesExpectException(
    static fn () => new FlashMessageBag($session, ''),
    'An empty flash storage key should be rejected.'
);

// Array pagination clamps page numbers and rejects invalid page sizes.
$originalGet = $_GET;
$_GET['page'] = '2';
$paginator = new ArrayPaginator([1, 2, 3, 4, 5, 6, 7], 3);
$paginator->start();
supportUtilitiesExpect($paginator->getElements() === [4, 5, 6], 'The requested page should return the expected slice.');
supportUtilitiesExpect($paginator->getElements(99) === [7], 'A page beyond the end should be clamped to the last page.');
$_GET['page'] = '-5';
$paginator->start();
supportUtilitiesExpect($paginator->getElements() === [1, 2, 3], 'A page below one should be clamped to the first page.');
$_GET = $originalGet;
supportUtilitiesExpectException(
    static fn () => $paginator->setPerPage(0),
    'A zero page size should be rejected.'
);

// Charset conversion should round-trip common Cyrillic text when iconv is available.
$source = 'Проверка кодировки';
$encoded = CharsetConverter::toWindows1251($source);
supportUtilitiesExpect(is_string($encoded), 'UTF-8 text should convert to Windows-1251.');
supportUtilitiesExpect(
    CharsetConverter::fromWindows1251($encoded) === $source,
    'Windows-1251 conversion should round-trip Cyrillic text.'
);

echo "Проверки Support utilities пройдены.\\n";
